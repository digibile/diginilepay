<?php
declare(strict_types=1);

namespace App\Modules\Voice;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Paginator;

/** صف پیگیری تماس: ایجاد دستی یا از روی یک تماس، واگذاری به همکار، ثبت نتیجه. همه‌ی کوئری‌ها محدود به شرکت جاری. */
final class CallbackController extends Controller
{
    public const STATUS = ['open' => 'باز', 'done' => 'انجام‌شده', 'cancelled' => 'لغو'];
    /** موعد پیشنهادی: ساعت از اکنون */
    public const DUE = ['2' => 'دو ساعت دیگر', '24' => 'فردا', '72' => 'سه روز دیگر', '168' => 'یک هفته دیگر'];

    public function index(): void
    {
        $cid = $this->cid();
        $status = $this->input('status', 'open');
        $status = isset(self::STATUS[$status]) ? $status : 'open';
        $mine = $this->input('mine') === '1';
        $where = 'b.company_id = ? AND b.status = ?';
        $params = [$cid, $status];
        if ($mine) {
            $where .= ' AND b.assignee_id = ?';
            $params[] = Auth::id();
        }
        $pg = Paginator::make((int) DB::scalar("SELECT COUNT(*) FROM callbacks b WHERE $where", $params), (int) $this->input('page', '1'));
        $rows = DB::all("SELECT b.*, c.full_name AS customer_name, u.full_name AS assignee_name FROM callbacks b LEFT JOIN customers c ON c.id = b.customer_id AND c.company_id = b.company_id LEFT JOIN users u ON u.id = b.assignee_id AND u.company_id = b.company_id WHERE $where ORDER BY b.due_at ASC, b.id ASC LIMIT ? OFFSET ?", [...$params, $pg['per'], $pg['offset']]);
        $this->view('callbacks/index', [
            'title' => 'صف پیگیری تماس', 'rows' => $rows, 'pg' => $pg, 'status' => $status, 'mine' => $mine, 'now' => date('Y-m-d H:i:s'),
            'users' => $this->users($cid), 'dial' => \App\Services\Voice\NavatelService::enabled($cid), 'overdue' => (int) DB::scalar("SELECT COUNT(*) FROM callbacks WHERE company_id = ? AND status = 'open' AND due_at < ?", [$cid, date('Y-m-d H:i:s')]),
        ], 'callbacks');
    }

    public function store(): void
    {
        $cid = $this->cid();
        $callId = (int) $this->input('call_id', '0');
        $call = $callId > 0 ? DB::one('SELECT id, caller_number, customer_id FROM voice_calls WHERE id = ? AND company_id = ?', [$callId, $cid]) : null;
        if ($callId > 0 && !$call) {
            $this->notFound();
        }
        $phone = preg_replace('/\D/', '', $this->input('phone', (string) ($call['caller_number'] ?? ''))) ?? '';
        $reason = mb_substr($this->input('reason'), 0, 500);
        $hours = $this->input('due', '24');
        $assignee = (int) $this->input('assignee_id', '0');
        $err = [];
        if ($reason === '') {
            $err[] = 'دلیل پیگیری را بنویسید.';
        }
        if ($phone === '' || strlen($phone) > 15) {
            $err[] = 'شماره‌ی تماس معتبر نیست.';
        }
        if (!isset(self::DUE[$hours])) {
            $err[] = 'موعد نامعتبر است.';
        }
        if ($assignee > 0 && !DB::scalar("SELECT 1 FROM users WHERE id = ? AND company_id = ? AND status = 'active'", [$assignee, $cid])) {
            $err[] = 'همکار انتخاب‌شده یافت نشد.';
        }
        $back = $call ? '/voice-calls/' . (int) $call['id'] : '/callbacks';
        if ($err) {
            $this->fail($back, $err);
        }
        $customer = $call['customer_id'] ?? null;
        if (!$customer) {
            $m = DB::all('SELECT id FROM customers WHERE company_id = ? AND mobile = ? LIMIT 2', [$cid, $phone]);
            $customer = count($m) === 1 ? (int) $m[0]['id'] : null;
        }
        $id = DB::insert('INSERT INTO callbacks (company_id, call_id, customer_id, phone, reason, assignee_id, due_at, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$cid, $call['id'] ?? null, $customer, $phone, $reason, $assignee ?: null, date('Y-m-d H:i:s', time() + (int) $hours * 3600), 'open', Auth::id(), date('Y-m-d H:i:s')]);
        Audit::log('callback.create', 'callback', (int) $id, ['call' => $call['id'] ?? null]);
        $this->flash('success', 'پیگیری ثبت شد.');
        $this->redirect($back === '/callbacks' ? '/callbacks' : $back);
    }

    public function close(array $p): void
    {
        $this->finish((int) $p['id'], 'done');
    }

    public function cancel(array $p): void
    {
        $this->finish((int) $p['id'], 'cancelled');
    }

    private function finish(int $id, string $to): void
    {
        $cid = $this->cid();
        $cb = DB::one("SELECT id FROM callbacks WHERE id = ? AND company_id = ? AND status = 'open'", [$id, $cid]) ?? $this->notFound();
        $result = mb_substr($this->input('result'), 0, 500);
        if ($to === 'done' && $result === '') {
            $this->fail('/callbacks', ['نتیجه‌ی پیگیری را بنویسید.']);
        }
        DB::exec('UPDATE callbacks SET status = ?, result = ?, done_at = ? WHERE id = ? AND company_id = ?', [$to, $result !== '' ? $result : null, date('Y-m-d H:i:s'), $cb['id'], $cid]);
        Audit::log('callback.' . $to, 'callback', $id);
        $this->flash('success', $to === 'done' ? 'پیگیری بسته شد.' : 'پیگیری لغو شد.');
        $this->redirect('/callbacks');
    }

    private function users(int $cid): array
    {
        return DB::all("SELECT id, full_name FROM users WHERE company_id = ? AND status = 'active' ORDER BY full_name", [$cid]);
    }
}
