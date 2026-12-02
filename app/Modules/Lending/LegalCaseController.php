<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Paginator;

/** پرونده‌ی حقوقی برای تسهیلات معوق: مراحل خطی، خط زمانی، بستن با نتیجه. همه‌ی کوئری‌ها محدود به شرکت جاری. */
final class LegalCaseController extends Controller
{
    public const STAGES = ['notice' => 'اخطار', 'complaint' => 'طرح دعوا/شکایت', 'hearing' => 'دادرسی', 'judgment' => 'حکم', 'execution' => 'اجرای حکم'];
    public const CLOSE = ['settled' => 'تسویه/مصالحه', 'collected' => 'وصول از طریق اجرا', 'written_off' => 'مطالبه‌ی سوخت‌شده'];

    public function index(): void
    {
        $cid = $this->cid();
        $status = $this->input('status', 'open') === 'closed' ? 'closed' : 'open';
        $stage = isset(self::STAGES[$this->input('stage')]) ? $this->input('stage') : '';
        $where = 'l.company_id = ? AND l.status = ?';
        $params = [$cid, $status];
        if ($stage !== '') {
            $where .= ' AND l.stage = ?';
            $params[] = $stage;
        }
        $pg = Paginator::make((int) DB::scalar("SELECT COUNT(*) FROM legal_cases l WHERE $where", $params), (int) $this->input('page', '1'));
        $rows = DB::all("SELECT l.*, c.full_name FROM legal_cases l LEFT JOIN customers c ON c.id = l.customer_id AND c.company_id = l.company_id WHERE $where ORDER BY l.id DESC LIMIT ? OFFSET ?", [...$params, $pg['per'], $pg['offset']]);
        $sum = (int) DB::scalar("SELECT COALESCE(SUM(claimed_amount), 0) FROM legal_cases WHERE company_id = ? AND status = 'open'", [$cid]);
        $this->view('legal/index', ['title' => 'پیگیری حقوقی', 'rows' => $rows, 'pg' => $pg, 'status' => $status, 'stage' => $stage, 'sum' => $sum], 'legal');
    }

    /** مبلغ معوق وام: مانده‌ی اقساط سررسیدگذشته. */
    private function overdue(int $cid, int $loanId): int
    {
        return (int) DB::scalar("SELECT COALESCE(SUM(amount - paid_amount), 0) FROM installments WHERE company_id = ? AND loan_id = ? AND status <> 'paid' AND due_date < ?", [$cid, $loanId, date('Y-m-d')]);
    }

    public function store(): void
    {
        $cid = $this->cid();
        $loanId = (int) $this->input('loan_id', '0');
        $loan = DB::one("SELECT id, customer_id FROM loans WHERE id = ? AND company_id = ? AND status = 'active'", [$loanId, $cid]);
        $back = $loanId > 0 ? '/loans/' . $loanId : '/legal';
        if (!$loan) {
            $this->fail('/legal', ['تسهیلات فعال یافت نشد.']);
        }
        $amount = $this->overdue($cid, $loanId);
        if ($amount <= 0) {
            $this->fail($back, ['این تسهیلات مبلغ معوق ندارد.']);
        }
        if (DB::scalar("SELECT 1 FROM legal_cases WHERE company_id = ? AND loan_id = ? AND status = 'open'", [$cid, $loanId])) {
            $this->fail($back, ['برای این تسهیلات پرونده‌ی حقوقی باز وجود دارد.']);
        }
        $now = date('Y-m-d H:i:s');
        $id = DB::tx(function () use ($cid, $loan, $amount, $now) {
            $id = DB::insert('INSERT INTO legal_cases (company_id, loan_id, customer_id, stage, status, claimed_amount, lawyer, opened_by, opened_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$cid, $loan['id'], $loan['customer_id'], 'notice', 'open', $amount, mb_substr($this->input('lawyer'), 0, 120) ?: null, Auth::id(), $now]);
            DB::insert('INSERT INTO legal_events (company_id, case_id, kind, stage, body, user_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [$cid, $id, 'open', 'notice', 'پرونده با مبلغ مطالبه ' . number_format($amount) . ' ریال باز شد.', Auth::id(), $now]);
            return $id;
        });
        Audit::log('legal.open', 'legal_case', (int) $id, ['loan' => $loan['id'], 'amount' => $amount]);
        $this->flash('success', 'پرونده‌ی حقوقی باز شد.');
        $this->redirect('/legal/' . $id);
    }

    private function find(array $p): array
    {
        return DB::one('SELECT l.*, c.full_name, c.mobile FROM legal_cases l LEFT JOIN customers c ON c.id = l.customer_id AND c.company_id = l.company_id WHERE l.id = ? AND l.company_id = ?', [(int) $p['id'], $this->cid()]) ?? $this->notFound();
    }

    public function show(array $p): void
    {
        $c = $this->find($p);
        $events = DB::all('SELECT e.*, u.full_name FROM legal_events e LEFT JOIN users u ON u.id = e.user_id AND u.company_id = e.company_id WHERE e.company_id = ? AND e.case_id = ? ORDER BY e.id DESC', [$this->cid(), $c['id']]);
        $this->view('legal/show', ['title' => 'پرونده‌ی حقوقی ' . (int) $c['id'], 'c' => $c, 'events' => $events, 'now' => $this->overdue($this->cid(), (int) $c['loan_id'])], 'legal');
    }

    private function event(array $c, string $kind, ?string $stage, string $body): void
    {
        DB::insert('INSERT INTO legal_events (company_id, case_id, kind, stage, body, user_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [$this->cid(), $c['id'], $kind, $stage, mb_substr($body, 0, 1000), Auth::id(), date('Y-m-d H:i:s')]);
    }

    private function open(array $c): void
    {
        if ($c['status'] !== 'open') {
            $this->fail('/legal/' . (int) $c['id'], ['این پرونده بسته شده است.']);
        }
    }

    public function note(array $p): void
    {
        $c = $this->find($p);
        $this->open($c);
        $body = $this->input('body');
        if ($body === '') {
            $this->fail('/legal/' . (int) $c['id'], ['متن یادداشت را بنویسید.']);
        }
        $this->event($c, 'note', null, $body);
        $this->flash('success', 'یادداشت ثبت شد.');
        $this->redirect('/legal/' . (int) $c['id']);
    }

    /** فقط به مرحله‌ی بعدیِ ترتیب خطی (بدون پرش یا برگشت). */
    public function advance(array $p): void
    {
        $c = $this->find($p);
        $this->open($c);
        $keys = array_keys(self::STAGES);
        $to = $this->input('stage');
        $i = array_search($c['stage'], $keys, true);
        if (!isset(self::STAGES[$to]) || $i === false || ($keys[$i + 1] ?? null) !== $to) {
            $this->fail('/legal/' . (int) $c['id'], ['فقط انتقال به مرحله‌ی بعدی مجاز است.']);
        }
        $num = mb_substr($this->input('case_number'), 0, 60);
        DB::exec('UPDATE legal_cases SET stage = ?, case_number = COALESCE(?, case_number) WHERE id = ? AND company_id = ? AND status = ? AND stage = ?', [$to, $num !== '' ? $num : null, $c['id'], $this->cid(), 'open', $c['stage']]);
        $this->event($c, 'stage', $to, 'انتقال به مرحله‌ی «' . self::STAGES[$to] . '»' . ($num !== '' ? ' — شماره‌ی پرونده: ' . $num : '') . ($this->input('body') !== '' ? ' — ' . $this->input('body') : ''));
        Audit::log('legal.stage', 'legal_case', (int) $c['id'], ['to' => $to]);
        $this->flash('success', 'مرحله به‌روز شد.');
        $this->redirect('/legal/' . (int) $c['id']);
    }

    public function close(array $p): void
    {
        $c = $this->find($p);
        $this->open($c);
        $how = $this->input('how');
        $result = mb_substr($this->input('result'), 0, 500);
        if (!isset(self::CLOSE[$how]) || $result === '') {
            $this->fail('/legal/' . (int) $c['id'], ['نوع و شرح نتیجه را وارد کنید.']);
        }
        $n = DB::exec("UPDATE legal_cases SET status = 'closed', result = ?, closed_at = ? WHERE id = ? AND company_id = ? AND status = 'open'", [self::CLOSE[$how] . ': ' . $result, date('Y-m-d H:i:s'), $c['id'], $this->cid()]);
        if ($n === 1) {
            $this->event($c, 'close', null, self::CLOSE[$how] . ': ' . $result);
            Audit::log('legal.close', 'legal_case', (int) $c['id'], ['how' => $how]);
        }
        $this->flash('success', 'پرونده بسته شد.');
        $this->redirect('/legal/' . (int) $c['id']);
    }
}
