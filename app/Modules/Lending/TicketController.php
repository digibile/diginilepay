<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Paginator;

/** تیکت‌های پشتیبانی مشتریان (ثبت و پاسخ توسط کارکنان). */
final class TicketController extends Controller
{
    public const CATEGORIES = ['general' => 'عمومی', 'loan' => 'تسهیلات', 'payment' => 'پرداخت', 'order' => 'سفارش', 'complaint' => 'شکایت'];
    public const PRIORITIES = ['low' => 'کم', 'normal' => 'عادی', 'high' => 'بالا', 'urgent' => 'فوری'];
    public const STATUSES = ['open' => 'باز', 'pending' => 'در انتظار مشتری', 'closed' => 'بسته'];

    private function find(int $id): array
    {
        return DB::one('SELECT t.*, cu.full_name AS customer_name, u.full_name AS assignee FROM tickets t LEFT JOIN customers cu ON cu.id = t.customer_id LEFT JOIN users u ON u.id = t.assigned_to WHERE t.id = ? AND t.company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }

    public function index(): void
    {
        $status = array_key_exists($this->input('status'), self::STATUSES) ? $this->input('status') : 'open';
        $where = 't.company_id = ? AND t.status = ?';
        $par = [$this->cid(), $status];
        if ($this->input('mine') === '1') {
            $where .= ' AND t.assigned_to = ?';
            $par[] = Auth::id();
        }
        $total = (int) DB::scalar("SELECT COUNT(*) FROM tickets t WHERE $where", $par);
        $pg = Paginator::make($total, (int) $this->input('page', '1'), 20);
        $rows = DB::all(
            "SELECT t.*, cu.full_name AS customer_name, u.full_name AS assignee FROM tickets t LEFT JOIN customers cu ON cu.id = t.customer_id LEFT JOIN users u ON u.id = t.assigned_to
             WHERE $where ORDER BY CASE t.priority WHEN 'urgent' THEN 0 WHEN 'high' THEN 1 WHEN 'normal' THEN 2 ELSE 3 END, t.updated_at DESC LIMIT " . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'], $par
        );
        $counts = [];
        foreach (DB::all('SELECT status, COUNT(*) AS n FROM tickets WHERE company_id = ? GROUP BY status', [$this->cid()]) as $r) {
            $counts[$r['status']] = (int) $r['n'];
        }
        $this->view('tickets/index', ['title' => 'تیکت‌های پشتیبانی', 'rows' => $rows, 'pg' => $pg, 'status' => $status, 'counts' => $counts, 'mine' => $this->input('mine') === '1'], 'tickets');
    }

    public function create(): void
    {
        $customers = DB::all("SELECT id, full_name, national_code FROM customers WHERE company_id = ? ORDER BY full_name LIMIT 500", [$this->cid()]);
        $this->view('tickets/create', ['title' => 'تیکت جدید', 'customers' => $customers, 'pre' => (int) $this->input('customer_id', '0')], 'tickets');
    }

    public function store(): void
    {
        $subject = mb_substr($this->input('subject'), 0, 160);
        $body = mb_substr($this->input('body'), 0, 4000);
        $cat = array_key_exists($this->input('category'), self::CATEGORIES) ? $this->input('category') : 'general';
        $pri = array_key_exists($this->input('priority'), self::PRIORITIES) ? $this->input('priority') : 'normal';
        $cid = (int) $this->input('customer_id', '0');
        $errors = [];
        if (mb_strlen($subject) < 3) {
            $errors[] = 'موضوع تیکت را وارد کنید.';
        }
        if (mb_strlen($body) < 3) {
            $errors[] = 'متن تیکت را وارد کنید.';
        }
        if ($cid > 0 && !DB::scalar('SELECT 1 FROM customers WHERE id = ? AND company_id = ?', [$cid, $this->cid()])) {
            $errors[] = 'مشتری انتخاب‌شده معتبر نیست.';
        }
        $files = [];
        try {
            $files = \App\Services\TicketFileService::validate($_FILES['files'] ?? null);
        } catch (\App\Core\UserError $e) {
            $errors[] = $e->getMessage();
        }
        if ($errors) {
            $this->fail('/tickets/create', $errors);
        }
        $now = date('Y-m-d H:i:s');
        $id = DB::insert(
            'INSERT INTO tickets (company_id, customer_id, subject, category, priority, status, assigned_to, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$this->cid(), $cid ?: null, $subject, $cat, $pri, 'open', Auth::id(), Auth::id(), $now, $now]
        );
        $mid = DB::insert('INSERT INTO ticket_messages (company_id, ticket_id, user_id, body, is_internal, created_at) VALUES (?, ?, ?, ?, 0, ?)', [$this->cid(), $id, Auth::id(), $body, $now]);
        $this->saveFiles($id, $mid, $files);
        Audit::log('ticket.create', 'ticket', $id, ['priority' => $pri]);
        \App\Services\WebhookService::emit($this->cid(), 'ticket.created', ['ticket_id' => $id, 'customer_id' => $cid ?: null, 'category' => $cat, 'source' => 'staff']);
        $this->flash('success', 'تیکت ثبت شد.');
        $this->redirect('/tickets/' . $id);
    }

    public function show(array $p): void
    {
        $t = $this->find((int) $p['id']);
        $msgs = DB::all('SELECT m.*, u.full_name AS author_name FROM ticket_messages m LEFT JOIN users u ON u.id = m.user_id WHERE m.ticket_id = ? AND m.company_id = ? ORDER BY m.id', [$t['id'], $this->cid()]);
        $users = DB::all("SELECT DISTINCT u.id, u.full_name FROM users u JOIN role_permissions rp ON rp.role_id = u.role_id AND rp.permission = 'tickets.manage' WHERE u.company_id = ? AND u.status = 'active' ORDER BY u.full_name", [$this->cid()]);
        $files = \App\Services\TicketFileService::forMessages($this->cid(), array_map(static fn ($m) => (int) $m['id'], $msgs));
        $this->view('tickets/show', ['title' => 'تیکت #' . $t['id'], 't' => $t, 'msgs' => $msgs, 'users' => $users, 'files' => $files], 'tickets');
    }

    private function saveFiles(int $ticketId, int $messageId, array $files): void
    {
        try {
            $n = \App\Services\TicketFileService::save($this->cid(), $ticketId, $messageId, $files);
            if ($n > 0) {
                Audit::log('ticket.attach', 'ticket', $ticketId, ['files' => $n]);
            }
        } catch (\App\Core\UserError $e) {
            $this->flash('error', $e->getMessage());
        }
    }

    public function file(): void
    {
        $a = DB::one('SELECT * FROM ticket_attachments WHERE id = ? AND company_id = ?', [(int) $this->input('id', '0'), $this->cid()]) ?? $this->notFound();
        \App\Services\TicketFileService::send($a);
    }

    public function reply(array $p): void
    {
        $t = $this->find((int) $p['id']);
        $body = mb_substr($this->input('body'), 0, 4000);
        if (mb_strlen($body) < 2) {
            $this->fail('/tickets/' . $t['id'], ['متن پاسخ را وارد کنید.']);
        }
        try {
            $files = \App\Services\TicketFileService::validate($_FILES['files'] ?? null);
        } catch (\App\Core\UserError $e) {
            $this->fail('/tickets/' . $t['id'], [$e->getMessage()]);
        }
        $now = date('Y-m-d H:i:s');
        $internal = $this->input('internal') === '1' ? 1 : 0;
        $mid = DB::insert('INSERT INTO ticket_messages (company_id, ticket_id, user_id, body, is_internal, author, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)', [$this->cid(), $t['id'], Auth::id(), $body, $internal, 'staff', $now]);
        $this->saveFiles((int) $t['id'], $mid, $files);
        // پاسخ به مشتری وضعیت را «در انتظار مشتری» می‌کند؛ پاسخ روی تیکت بسته آن را دوباره باز می‌کند.
        $new = $internal ? ($t['status'] === 'closed' ? 'closed' : $t['status']) : 'pending';
        DB::exec('UPDATE tickets SET status = ?, updated_at = ?, closed_at = ? WHERE id = ? AND company_id = ?', [$new, $now, $new === 'closed' ? $t['closed_at'] : null, $t['id'], $this->cid()]);
        Audit::log('ticket.reply', 'ticket', (int) $t['id'], ['internal' => $internal]);
        if (!$internal && !empty($t['customer_id'])) {
            $cu = DB::one('SELECT full_name, mobile FROM customers WHERE id = ? AND company_id = ?', [$t['customer_id'], $this->cid()]);
            if ($cu) {
                $qid = \App\Services\NotificationService::enqueue($this->cid(), (int) $t['customer_id'], (string) $cu['mobile'], 'ticket_reply',
                    ['name' => $cu['full_name'], 'ticket' => fa((string) $t['id'])], 'ticket:' . $t['id'] . ':' . substr(md5($now . $body), 0, 8), Auth::id());
                if ($qid) {
                    $cid = $this->cid();
                    register_shutdown_function(static function () use ($cid) {
                        if (function_exists('fastcgi_finish_request')) {
                            @fastcgi_finish_request();
                        }
                        try {
                            \App\Services\NotificationService::dispatch($cid, 5);
                        } catch (\Throwable) {
                        }
                    });
                }
            }
        }
        $this->flash('success', $internal ? 'یادداشت داخلی ثبت شد.' : 'پاسخ ثبت شد.');
        $this->redirect('/tickets/' . $t['id']);
    }

    public function status(array $p): void
    {
        $t = $this->find((int) $p['id']);
        $to = $this->input('status');
        if (!array_key_exists($to, self::STATUSES)) {
            $this->fail('/tickets/' . $t['id'], ['وضعیت نامعتبر است.']);
        }
        $now = date('Y-m-d H:i:s');
        DB::exec('UPDATE tickets SET status = ?, updated_at = ?, closed_at = ? WHERE id = ? AND company_id = ?', [$to, $now, $to === 'closed' ? $now : null, $t['id'], $this->cid()]);
        Audit::log('ticket.status', 'ticket', (int) $t['id'], ['from' => $t['status'], 'to' => $to]);
        if ($to === 'closed' && $t['status'] !== 'closed') {
            \App\Services\CsatService::offerForTicket($this->cid(), (int) $t['id']);
        }
        $this->flash('success', 'وضعیت تیکت تغییر کرد.');
        $this->redirect('/tickets/' . $t['id']);
    }

    public function assign(array $p): void
    {
        $t = $this->find((int) $p['id']);
        $uid = (int) $this->input('user_id', '0');
        if ($uid > 0 && !DB::scalar("SELECT 1 FROM users u JOIN role_permissions rp ON rp.role_id = u.role_id AND rp.permission = 'tickets.manage' WHERE u.id = ? AND u.company_id = ? AND u.status = 'active'", [$uid, $this->cid()])) {
            $this->fail('/tickets/' . $t['id'], ['کاربر انتخاب‌شده مجاز به مدیریت تیکت نیست.']);
        }
        DB::exec('UPDATE tickets SET assigned_to = ?, updated_at = ? WHERE id = ? AND company_id = ?', [$uid ?: null, date('Y-m-d H:i:s'), $t['id'], $this->cid()]);
        Audit::log('ticket.assign', 'ticket', (int) $t['id'], ['to' => $uid]);
        $this->flash('success', 'مسئول تیکت تغییر کرد.');
        $this->redirect('/tickets/' . $t['id']);
    }
}
