<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Jalali;
use App\Core\Paginator;
use App\Services\CollectionCaseService as Cases;
use App\Services\NotificationService;

/** میز وصول: صف پرونده‌ها، تخصیص، پیگیری/قول پرداخت و بستن پرونده. */
final class CollectionsController extends Controller
{
    private function find(int $id): array
    {
        return DB::one('SELECT c.*, cu.full_name, cu.mobile, cu.national_code, cu.wallet_balance FROM collection_cases c JOIN customers cu ON cu.id = c.customer_id WHERE c.id = ? AND c.company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }

    private function collectors(): array
    {
        return DB::all("SELECT DISTINCT u.id, u.full_name FROM users u JOIN role_permissions rp ON rp.role_id = u.role_id AND rp.permission = 'collections.manage' WHERE u.company_id = ? AND u.status = 'active' ORDER BY u.full_name", [$this->cid()]);
    }

    public function index(): void
    {
        Cases::evaluatePromises($this->cid());
        $status = in_array($this->input('status'), ['open', 'closed'], true) ? $this->input('status') : 'open';
        $stage = array_key_exists($this->input('stage'), Cases::STAGES) ? $this->input('stage') : '';
        $mine = $this->input('mine') === '1';
        $where = 'c.company_id = ? AND c.status = ?';
        $par = [$this->cid(), $status];
        if ($stage !== '') {
            $where .= ' AND c.stage = ?';
            $par[] = $stage;
        }
        if ($mine) {
            $where .= ' AND c.assigned_to = ?';
            $par[] = Auth::id();
        }
        $today = date('Y-m-d');
        $total = (int) DB::scalar("SELECT COUNT(*) FROM collection_cases c WHERE $where", $par);
        $pg = Paginator::make($total, (int) $this->input('page', '1'), 20);
        $rows = DB::all(
            "SELECT c.id, c.stage, c.status, c.next_action_date, c.created_at, cu.id AS customer_id, cu.full_name, cu.mobile, u.full_name AS assignee,
                    (SELECT COALESCE(SUM(i.amount - i.paid_amount), 0) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE l.customer_id = c.customer_id AND l.status = 'active' AND i.status <> 'paid' AND i.due_date < ?) AS overdue_amount,
                    (SELECT MIN(i.due_date) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE l.customer_id = c.customer_id AND l.status = 'active' AND i.status <> 'paid' AND i.due_date < ?) AS oldest_due,
                    (SELECT n.promise_status FROM collection_notes n WHERE n.case_id = c.id AND n.promise_date IS NOT NULL ORDER BY n.id DESC LIMIT 1) AS promise_status
             FROM collection_cases c JOIN customers cu ON cu.id = c.customer_id LEFT JOIN users u ON u.id = c.assigned_to
             WHERE $where ORDER BY c.next_action_date IS NULL, c.next_action_date, c.id LIMIT " . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'],
            [$today, $today, ...$par]
        );
        $kpi = [
            'open' => (int) DB::scalar("SELECT COUNT(*) FROM collection_cases WHERE company_id = ? AND status = 'open'", [$this->cid()]),
            'unassigned' => (int) DB::scalar("SELECT COUNT(*) FROM collection_cases WHERE company_id = ? AND status = 'open' AND assigned_to IS NULL", [$this->cid()]),
            'broken' => (int) DB::scalar("SELECT COUNT(DISTINCT n.case_id) FROM collection_notes n JOIN collection_cases c ON c.id = n.case_id WHERE c.company_id = ? AND c.status = 'open' AND n.promise_status = 'broken'", [$this->cid()]),
            'today' => (int) DB::scalar("SELECT COUNT(*) FROM collection_cases WHERE company_id = ? AND status = 'open' AND next_action_date <= ?", [$this->cid(), $today]),
        ];
        $this->view('collections/index', ['title' => 'میز وصول', 'rows' => $rows, 'pg' => $pg, 'status' => $status, 'stage' => $stage, 'mine' => $mine, 'kpi' => $kpi, 'today' => $today], 'collections');
    }

    public function generate(): void
    {
        $n = Cases::generate($this->cid(), Auth::id());
        $this->flash('success', $n > 0 ? fa((string) $n) . ' پرونده‌ی جدید ساخته شد.' : 'مشتری معوقی بدون پرونده‌ی باز وجود ندارد.');
        $this->redirect('/collections');
    }

    public function show(array $p): void
    {
        Cases::evaluatePromises($this->cid());
        $c = $this->find((int) $p['id']);
        $notes = DB::all('SELECT n.*, u.full_name AS author FROM collection_notes n JOIN users u ON u.id = n.user_id WHERE n.case_id = ? AND n.company_id = ? ORDER BY n.id DESC', [$c['id'], $this->cid()]);
        $this->view('collections/show', [
            'title' => 'پرونده‌ی وصول — ' . $c['full_name'], 'c' => $c, 'notes' => $notes, 'overdue' => Cases::overdueFor($this->cid(), (int) $c['customer_id']),
            'collectors' => $this->collectors(), 'canAssign' => Auth::can('collections.assign'), 'today' => date('Y-m-d'),
        ], 'collections');
    }

    public function note(array $p): void
    {
        $c = $this->find((int) $p['id']);
        $back = '/collections/' . $c['id'];
        if ($c['status'] !== 'open') {
            $this->fail($back, ['پرونده بسته است.']);
        }
        $note = mb_substr($this->input('note'), 0, 250);
        if (mb_strlen($note) < 3) {
            $this->fail($back, ['متن پیگیری را بنویسید.']);
        }
        $promise = null;
        $pAmount = null;
        if ($this->input('promise_date') !== '') {
            $promise = Jalali::parse($this->input('promise_date'));
            if ($promise === null || $promise < date('Y-m-d')) {
                $this->fail($back, ['تاریخ قول پرداخت باید شمسی (مثل 1405/08/15) و از امروز به بعد باشد.']);
            }
            $pAmount = \App\Core\Validator::amount($this->input('promise_amount'));
        }
        $over = Cases::overdueFor($this->cid(), (int) $c['customer_id']);
        if (!$over) {
            $this->fail($back, ['قسط معوقی برای ثبت پیگیری باقی نمانده؛ پرونده را ببندید.']);
        }
        $next = $this->input('next_action') !== '' ? Jalali::parse($this->input('next_action')) : ($promise ?: null);
        DB::tx(function () use ($c, $over, $note, $promise, $pAmount, $next) {
            DB::insert(
                'INSERT INTO collection_notes (company_id, installment_id, user_id, note, promise_date, case_id, promise_amount, promise_status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$this->cid(), $over[0]['id'], Auth::id(), $note, $promise, $c['id'], $pAmount, $promise ? 'open' : null, date('Y-m-d H:i:s')]
            );
            DB::exec('UPDATE collection_cases SET next_action_date = ?, updated_at = ? WHERE id = ?', [$next, date('Y-m-d H:i:s'), $c['id']]);
        });
        Audit::log('collection.case_note', 'collection_case', (int) $c['id'], ['promise_date' => $promise, 'promise_amount' => $pAmount]);
        $this->flash('success', 'پیگیری ثبت شد.');
        $this->redirect($back);
    }

    public function assign(array $p): void
    {
        $c = $this->find((int) $p['id']);
        $to = (int) $this->input('assigned_to', '0');
        if ($to > 0 && !in_array($to, array_map('intval', array_column($this->collectors(), 'id')), true)) {
            $this->fail('/collections/' . $c['id'], ['کارشناس انتخاب‌شده نامعتبر است.']);
        }
        DB::exec('UPDATE collection_cases SET assigned_to = ?, updated_at = ? WHERE id = ? AND company_id = ?', [$to ?: null, date('Y-m-d H:i:s'), $c['id'], $this->cid()]);
        Audit::log('collection.assign', 'collection_case', (int) $c['id'], ['to' => $to ?: null]);
        $this->flash('success', 'تخصیص ثبت شد.');
        $this->redirect('/collections/' . $c['id']);
    }

    public function stage(array $p): void
    {
        $c = $this->find((int) $p['id']);
        $to = $this->input('stage');
        if (!array_key_exists($to, Cases::STAGES)) {
            $this->fail('/collections/' . $c['id'], ['مرحله نامعتبر است.']);
        }
        DB::exec("UPDATE collection_cases SET stage = ?, updated_at = ? WHERE id = ? AND company_id = ? AND status = 'open'", [$to, date('Y-m-d H:i:s'), $c['id'], $this->cid()]);
        Audit::log('collection.stage', 'collection_case', (int) $c['id'], ['from' => $c['stage'], 'to' => $to]);
        $this->flash('success', 'مرحله‌ی پرونده تغییر کرد.');
        $this->redirect('/collections/' . $c['id']);
    }

    public function close(array $p): void
    {
        $c = $this->find((int) $p['id']);
        $reason = $this->input('close_reason');
        if (!array_key_exists($reason, Cases::CLOSE_REASONS)) {
            $this->fail('/collections/' . $c['id'], ['علت بستن را انتخاب کنید.']);
        }
        $n = DB::exec("UPDATE collection_cases SET status = 'closed', close_reason = ?, closed_at = ?, updated_at = ? WHERE id = ? AND company_id = ? AND status = 'open'", [$reason, date('Y-m-d H:i:s'), date('Y-m-d H:i:s'), $c['id'], $this->cid()]);
        if ($n === 1) {
            Audit::log('collection.close', 'collection_case', (int) $c['id'], ['reason' => $reason]);
        }
        $this->flash('success', 'پرونده بسته شد.');
        $this->redirect('/collections');
    }

    public function remind(array $p): void
    {
        $c = $this->find((int) $p['id']);
        $over = Cases::overdueFor($this->cid(), (int) $c['customer_id']);
        if (!$over) {
            $this->fail('/collections/' . $c['id'], ['قسط معوقی وجود ندارد.']);
        }
        $i = $over[0];
        $id = NotificationService::enqueue($this->cid(), (int) $c['customer_id'], (string) $c['mobile'], 'inst_overdue', [
            'name' => $c['full_name'], 'seq' => fa((string) $i['seq']), 'amount' => fa(number_format((int) $i['remaining'])), 'due' => jdate($i['due_date']),
        ], 'case-remind:' . $c['id'] . ':' . date('Ymd'), Auth::id());
        $this->flash($id ? 'success' : 'error', $id ? 'پیامک اخطار در صف ارسال قرار گرفت (از «پیامک‌ها» ارسال می‌شود).' : 'برای امروز قبلاً پیامک ثبت شده یا موبایل معتبر نیست.');
        $this->redirect('/collections/' . $c['id']);
    }
}
