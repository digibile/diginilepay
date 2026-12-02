<?php
declare(strict_types=1);

namespace App\Modules\Finance;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Fields;
use App\Core\Jalali;
use App\Core\UserError;
use App\Core\Validator;
use App\Services\Accounting;

/** مالیات بر ارزش افزوده: فاکتور فروش (مالیات فروش=بستانکار 2301) و خرید (مالیات خرید=بدهکار 1301)، گزارش فصلی */
final class VatController extends Controller
{
    public const KINDS = ['sale' => 'فروش', 'purchase' => 'خرید'];

    public function index(): void
    {
        [$cy] = Jalali::yearMonth(date('Y-m-d'));
        $jy = (int) $this->input('jy', (string) $cy);
        $season = (int) $this->input('season', '0');
        if ($season < 0 || $season > 4) {
            $season = 0;
        }
        [$from, $to] = $this->range($jy, $season);
        $rows = DB::all('SELECT * FROM vat_invoices WHERE company_id = ? AND inv_date BETWEEN ? AND ? ORDER BY inv_date DESC, id DESC', [$this->cid(), $from, $to]);
        $sum = ['sale' => [0, 0, 0], 'purchase' => [0, 0, 0]];
        foreach ($rows as $r) {
            if ($r['status'] === 'posted') {
                $sum[$r['kind']][0] += (int) $r['base_amount'];
                $sum[$r['kind']][1] += (int) $r['vat_amount'];
                $sum[$r['kind']][2] += (int) $r['total_amount'];
            }
        }
        $this->view('vat/index', ['title' => 'مالیات بر ارزش افزوده', 'rows' => $rows, 'sum' => $sum, 'jy' => $jy, 'season' => $season, 'from' => $from, 'to' => $to], 'accounting');
    }

    public function create(): void
    {
        $kind = isset(self::KINDS[$this->input('kind')]) ? $this->input('kind') : 'sale';
        $this->view('vat/form', ['title' => 'فاکتور ' . self::KINDS[$kind], 'kind' => $kind, 'accounts' => $this->accounts()], 'accounting');
    }

    public function store(): void
    {
        $kind = isset(self::KINDS[$this->input('kind')]) ? $this->input('kind') : '';
        $back = '/vat/create?kind=' . ($kind ?: 'sale');
        $errors = [];
        if ($kind === '') {
            $errors[] = 'نوع فاکتور معتبر نیست.';
        }
        $date = Jalali::parse($this->input('inv_date'));
        if ($date === null) {
            $errors[] = 'تاریخ باید شمسی باشد.';
        }
        $party = mb_substr($this->input('party'), 0, 150);
        if (mb_strlen($party) < 2) {
            $errors[] = 'نام طرف حساب را بنویسید.';
        }
        $eco = preg_replace('/\D/', '', Fields::digits($this->input('economic_code'))) ?? '';
        if ($eco !== '' && !preg_match('/^\d{10,14}$/', $eco)) {
            $errors[] = 'کد اقتصادی/شناسه ملی باید 10 تا 14 رقم باشد.';
        }
        $base = Validator::amount($this->input('base_amount'));
        if ($base === null || $base <= 0) {
            $errors[] = 'مبلغ قبل از مالیات معتبر نیست.';
        }
        $rate = (int) Fields::digits($this->input('rate_percent', '10'));
        if ($rate < 0 || $rate > 30) {
            $errors[] = 'نرخ مالیات باید بین 0 و 30 درصد باشد.';
        }
        $acc = $this->accounts();
        $baseAcc = (int) $this->input('base_account_id', '0');
        $counter = (int) $this->input('counter_account_id', '0');
        $okBase = false;
        $okCounter = false;
        foreach ($acc as $a) {
            $okBase = $okBase || ((int) $a['id'] === $baseAcc && $a['type'] === ($kind === 'sale' ? 'revenue' : 'expense'));
            $okCounter = $okCounter || ((int) $a['id'] === $counter && in_array($a['type'], ['asset', 'liability'], true));
        }
        if (!$okBase || !$okCounter) {
            $errors[] = 'حساب‌ها معتبر نیستند (فروش: حساب درآمد؛ خرید: حساب هزینه؛ حساب مقابل از نوع دارایی/بدهی).';
        }
        if ($errors) {
            $this->fail($back, $errors);
        }
        $vat = (int) round($base * $rate / 100);
        $total = $base + $vat;
        $desc = mb_substr($this->input('description'), 0, 250);
        $vatAcc = $this->vatAccount($kind);
        try {
            $id = DB::tx(function () use ($kind, $date, $party, $eco, $base, $rate, $vat, $total, $baseAcc, $counter, $vatAcc, $desc) {
                $no = (int) DB::scalar('SELECT COALESCE(MAX(inv_no), 0) + 1 FROM vat_invoices WHERE company_id = ? AND kind = ?', [$this->cid(), $kind]);
                $id = DB::insert('INSERT INTO vat_invoices (company_id, kind, inv_no, inv_date, party, economic_code, base_amount, rate_percent, vat_amount, total_amount, base_account_id, counter_account_id, vat_account_id, description, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    [$this->cid(), $kind, $no, $date, $party, $eco !== '' ? $eco : null, $base, $rate, $vat, $total, $baseAcc, $counter, $vatAcc, $desc !== '' ? $desc : null, 'posted', Auth::id(), date('Y-m-d H:i:s')]);
                if ($kind === 'sale') {
                    $lines = [[$counter, $total, 0, null], [$baseAcc, 0, $base, null]];
                    if ($vat > 0) {
                        $lines[] = [$vatAcc, 0, $vat, 'مالیات فروش'];
                    }
                } else {
                    $lines = [[$baseAcc, $base, 0, null]];
                    if ($vat > 0) {
                        $lines[] = [$vatAcc, $vat, 0, 'مالیات خرید'];
                    }
                    $lines[] = [$counter, 0, $total, null];
                }
                $entry = Accounting::postById($this->cid(), 'فاکتور ' . self::KINDS[$kind] . ' شماره ' . $no . ' — ' . $party, $lines, 'vat', $id, Auth::id(), $date, 'فاکتور ' . self::KINDS[$kind] . ' ' . $no);
                DB::exec('UPDATE vat_invoices SET entry_id = ? WHERE id = ?', [$entry, $id]);
                Audit::log('vat.create', 'vat_invoice', $id, ['kind' => $kind, 'vat' => $vat, 'entry' => $entry]);
                return $id;
            });
        } catch (UserError $x) {
            $this->fail($back, [$x->getMessage()]);
        }
        $this->flash('success', 'فاکتور ثبت و سند حسابداری صادر شد.');
        $this->redirect('/vat/' . $id);
    }

    public function show(array $p): void
    {
        $v = $this->find($p['id']);
        $acc = static fn (int $id) => DB::one('SELECT id, code, name FROM accounts WHERE id = ?', [$id]);
        $this->view('vat/show', ['title' => 'فاکتور ' . self::KINDS[$v['kind']] . ' ' . $v['inv_no'], 'v' => $v,
            'base' => $acc((int) $v['base_account_id']), 'counter' => $acc((int) $v['counter_account_id']), 'vatAcc' => $acc((int) $v['vat_account_id']),
            'entry' => $v['entry_id'] ? DB::one('SELECT id, entry_no FROM journal_entries WHERE id = ?', [$v['entry_id']]) : null,
            'cancelEntry' => $v['cancel_entry_id'] ? DB::one('SELECT id, entry_no FROM journal_entries WHERE id = ?', [$v['cancel_entry_id']]) : null], 'accounting');
    }

    public function cancel(array $p): void
    {
        $v = $this->find($p['id']);
        if ($v['status'] !== 'posted') {
            $this->fail('/vat/' . $v['id'], ['این فاکتور قبلاً باطل شده است.']);
        }
        try {
            DB::tx(function () use ($v) {
                if (DB::exec("UPDATE vat_invoices SET status = 'cancelled' WHERE id = ? AND company_id = ? AND status = 'posted'", [$v['id'], $this->cid()]) !== 1) {
                    throw new UserError('وضعیت فاکتور هم‌زمان تغییر کرد.');
                }
                $lines = [];
                foreach (DB::all('SELECT account_id, debit, credit FROM journal_lines WHERE entry_id = ? ORDER BY id', [$v['entry_id']]) as $l) {
                    $lines[] = [(int) $l['account_id'], (int) $l['credit'], (int) $l['debit'], null];
                }
                $entry = Accounting::postById($this->cid(), 'ابطال فاکتور ' . self::KINDS[$v['kind']] . ' شماره ' . $v['inv_no'], $lines, 'vat_rev', (int) $v['id'], Auth::id(), date('Y-m-d'), 'ابطال فاکتور ' . $v['inv_no']);
                DB::exec('UPDATE vat_invoices SET cancel_entry_id = ? WHERE id = ?', [$entry, $v['id']]);
                Audit::log('vat.cancel', 'vat_invoice', (int) $v['id'], ['entry' => $entry]);
            });
        } catch (UserError $x) {
            $this->fail('/vat/' . $v['id'], [$x->getMessage()]);
        }
        $this->flash('success', 'فاکتور باطل و سند معکوس صادر شد.');
        $this->redirect('/vat/' . $v['id']);
    }

    /** بازه‌ی میلادی سال شمسی یا یک فصل آن (0 = کل سال) */
    private function range(int $jy, int $season): array
    {
        $m1 = $season === 0 ? 1 : ($season - 1) * 3 + 1;
        $m2 = $season === 0 ? 12 : $season * 3;
        [$a, $b, $c] = Jalali::toGregorian($jy, $m1, 1);
        [$d, $e, $f] = Jalali::toGregorian($jy, $m2, Jalali::daysInMonth($jy, $m2));
        return [sprintf('%04d-%02d-%02d', $a, $b, $c), sprintf('%04d-%02d-%02d', $d, $e, $f)];
    }

    private function vatAccount(string $kind): int
    {
        [$code, $name, $type] = $kind === 'sale' ? ['2301', 'مالیات بر ارزش افزوده فروش (پرداختنی)', 'liability'] : ['1301', 'مالیات بر ارزش افزوده خرید (دریافتنی)', 'asset'];
        $id = DB::scalar('SELECT id FROM accounts WHERE company_id = ? AND code = ?', [$this->cid(), $code]);
        if (!$id) {
            $parent = DB::scalar('SELECT id FROM accounts WHERE company_id = ? AND parent_id IS NULL AND type = ? ORDER BY code LIMIT 1', [$this->cid(), $type]);
            $id = DB::insert('INSERT INTO accounts (company_id, code, name, type, is_system, parent_id) VALUES (?, ?, ?, ?, 0, ?)', [$this->cid(), $code, $name, $type, $parent ?: null]);
        }
        return (int) $id;
    }

    private function accounts(): array
    {
        $this->vatAccount('sale');
        $this->vatAccount('purchase');
        return DB::all('SELECT a.id, a.code, a.name, a.type FROM accounts a WHERE a.company_id = ? AND a.is_active = 1 AND a.code NOT IN (\'2301\', \'1301\') AND NOT EXISTS (SELECT 1 FROM accounts c WHERE c.parent_id = a.id) ORDER BY a.code', [$this->cid()]);
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM vat_invoices WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }
}
