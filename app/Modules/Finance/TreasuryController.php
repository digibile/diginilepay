<?php
declare(strict_types=1);

namespace App\Modules\Finance;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Jalali;
use App\Core\UserError;
use App\Core\Validator;
use App\Services\Accounting;

/** دریافت و پرداخت: رسید/پرداخت با سند حسابداری قطعی خودکار؛ اصلاح فقط با ابطال (سند معکوس) و ثبت مجدد */
final class TreasuryController extends Controller
{
    public const KINDS = ['receipt' => 'دریافت', 'payment' => 'پرداخت'];
    public const METHODS = ['cash' => 'نقد', 'bank' => 'واریز بانکی', 'card' => 'کارت/POS'];

    public function index(): void
    {
        $kind = $this->input('kind');
        $where = 't.company_id = ?';
        $params = [$this->cid()];
        if (isset(self::KINDS[$kind])) {
            $where .= ' AND t.kind = ?';
            $params[] = $kind;
        }
        $rows = DB::all("SELECT t.*, a.name AS cash_name, c.name AS counter_name FROM treasury_docs t JOIN accounts a ON a.id = t.cash_account_id JOIN accounts c ON c.id = t.counter_account_id WHERE $where ORDER BY t.doc_date DESC, t.id DESC LIMIT 300", $params);
        $sum = static fn (string $k) => (int) DB::scalar("SELECT COALESCE(SUM(amount), 0) FROM treasury_docs WHERE company_id = ? AND kind = ? AND status = 'posted'", [Auth::companyId(), $k]);
        $this->view('treasury/index', ['title' => 'دریافت و پرداخت', 'rows' => $rows, 'kind' => isset(self::KINDS[$kind]) ? $kind : '', 'receipts' => $sum('receipt'), 'payments' => $sum('payment')], 'accounting');
    }

    public function create(): void
    {
        $kind = isset(self::KINDS[$this->input('kind')]) ? $this->input('kind') : 'receipt';
        $this->view('treasury/form', ['title' => 'ثبت ' . self::KINDS[$kind], 'kind' => $kind, 'accounts' => $this->accounts()], 'accounting');
    }

    public function store(): void
    {
        $kind = isset(self::KINDS[$this->input('kind')]) ? $this->input('kind') : '';
        $back = '/treasury/create?kind=' . ($kind ?: 'receipt');
        $errors = [];
        if ($kind === '') {
            $errors[] = 'نوع سند معتبر نیست.';
        }
        $date = Jalali::parse($this->input('doc_date'));
        if ($date === null) {
            $errors[] = 'تاریخ باید شمسی و به‌صورت 1405/08/10 باشد.';
        }
        $party = mb_substr($this->input('party'), 0, 150);
        if (mb_strlen($party) < 2) {
            $errors[] = $kind === 'payment' ? 'نام دریافت‌کننده را بنویسید.' : 'نام پرداخت‌کننده را بنویسید.';
        }
        $method = $this->input('method');
        if (!isset(self::METHODS[$method])) {
            $errors[] = 'روش پرداخت معتبر نیست.';
        }
        $amount = Validator::amount($this->input('amount'));
        if ($amount === null || $amount <= 0) {
            $errors[] = 'مبلغ معتبر نیست.';
        }
        $cash = (int) $this->input('cash_account_id', '0');
        $counter = (int) $this->input('counter_account_id', '0');
        $ids = array_column($this->accounts(), 'id');
        if (!in_array($cash, array_map('intval', $ids), true) || !in_array($counter, array_map('intval', $ids), true)) {
            $errors[] = 'حساب‌ها معتبر نیستند.';
        } elseif ($cash === $counter) {
            $errors[] = 'حساب صندوق/بانک و حساب مقابل نباید یکی باشند.';
        }
        if ($errors) {
            $this->fail($back, $errors);
        }
        $desc = mb_substr($this->input('description'), 0, 250);
        $ref = mb_substr($this->input('reference'), 0, 60);
        try {
            $id = DB::tx(function () use ($kind, $date, $party, $method, $amount, $cash, $counter, $desc, $ref) {
                $no = (int) DB::scalar('SELECT COALESCE(MAX(doc_no), 0) + 1 FROM treasury_docs WHERE company_id = ?', [$this->cid()]);
                $id = DB::insert(
                    'INSERT INTO treasury_docs (company_id, kind, doc_no, doc_date, party, method, amount, cash_account_id, counter_account_id, description, reference, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$this->cid(), $kind, $no, $date, $party, $method, $amount, $cash, $counter, $desc !== '' ? $desc : null, $ref !== '' ? $ref : null, 'posted', Auth::id(), date('Y-m-d H:i:s')]
                );
                $label = ($kind === 'receipt' ? 'دریافت از ' : 'پرداخت به ') . $party . ' (' . self::METHODS[$method] . ')' . ($desc !== '' ? ' — ' . $desc : '');
                $lines = $kind === 'receipt'
                    ? [[$cash, $amount, 0, null], [$counter, 0, $amount, null]]
                    : [[$counter, $amount, 0, null], [$cash, 0, $amount, null]];
                $entry = Accounting::postById($this->cid(), $label, $lines, 'treasury', $id, Auth::id(), $date, $ref !== '' ? $ref : 'سند خزانه ' . $no);
                DB::exec('UPDATE treasury_docs SET entry_id = ? WHERE id = ?', [$entry, $id]);
                Audit::log('treasury.create', 'treasury', $id, ['kind' => $kind, 'amount' => $amount, 'entry' => $entry]);
                return $id;
            });
        } catch (UserError $x) {
            $this->fail($back, [$x->getMessage()]);
        }
        $this->flash('success', 'سند ثبت و سند حسابداری قطعی صادر شد.');
        $this->redirect('/treasury/' . $id);
    }

    public function show(array $p): void
    {
        $t = $this->find($p['id']);
        $this->view('treasury/show', [
            'title' => self::KINDS[$t['kind']] . ' شماره ' . $t['doc_no'], 't' => $t,
            'cash' => DB::one('SELECT id, code, name FROM accounts WHERE id = ?', [$t['cash_account_id']]), 'counter' => DB::one('SELECT id, code, name FROM accounts WHERE id = ?', [$t['counter_account_id']]),
            'entry' => $t['entry_id'] ? DB::one('SELECT id, entry_no FROM journal_entries WHERE id = ?', [$t['entry_id']]) : null,
            'cancelEntry' => $t['cancel_entry_id'] ? DB::one('SELECT id, entry_no FROM journal_entries WHERE id = ?', [$t['cancel_entry_id']]) : null,
        ], 'accounting');
    }

    /** ابطال: سند حسابداریِ معکوس صادر می‌شود و سند خزانه «باطل» می‌شود */
    public function cancel(array $p): void
    {
        $t = $this->find($p['id']);
        if ($t['status'] !== 'posted') {
            $this->fail('/treasury/' . $t['id'], ['این سند قبلاً باطل شده است.']);
        }
        try {
            DB::tx(function () use ($t) {
                $n = DB::exec("UPDATE treasury_docs SET status = 'cancelled', cancelled_at = ? WHERE id = ? AND company_id = ? AND status = 'posted'", [date('Y-m-d H:i:s'), $t['id'], $this->cid()]);
                if ($n !== 1) {
                    throw new UserError('وضعیت سند هم‌زمان تغییر کرد؛ صفحه را تازه کنید.');
                }
                $lines = [];
                foreach (DB::all('SELECT account_id, debit, credit FROM journal_lines WHERE entry_id = ? ORDER BY id', [$t['entry_id']]) as $l) {
                    $lines[] = [(int) $l['account_id'], (int) $l['credit'], (int) $l['debit'], null];
                }
                $entry = Accounting::postById($this->cid(), 'ابطال ' . self::KINDS[$t['kind']] . ' شماره ' . $t['doc_no'] . ' — ' . $t['party'], $lines, 'treasury_rev', (int) $t['id'], Auth::id(), date('Y-m-d'), 'ابطال خزانه ' . $t['doc_no']);
                DB::exec('UPDATE treasury_docs SET cancel_entry_id = ? WHERE id = ?', [$entry, $t['id']]);
                Audit::log('treasury.cancel', 'treasury', (int) $t['id'], ['entry' => $entry]);
            });
        } catch (UserError $x) {
            $this->fail('/treasury/' . $t['id'], [$x->getMessage()]);
        }
        $this->flash('success', 'سند باطل و سند معکوس صادر شد. برای اصلاح، سند جدید ثبت کنید.');
        $this->redirect('/treasury/' . $t['id']);
    }

    /** @return list<array<string,mixed>> حساب‌های سطح آخر و فعال */
    private function accounts(): array
    {
        return DB::all('SELECT a.id, a.code, a.name, a.type FROM accounts a WHERE a.company_id = ? AND a.is_active = 1 AND NOT EXISTS (SELECT 1 FROM accounts c WHERE c.parent_id = a.id) ORDER BY a.code', [$this->cid()]);
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM treasury_docs WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }
}
