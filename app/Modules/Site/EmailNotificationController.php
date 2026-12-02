<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Paginator;
use App\Services\EmailService;

/** تب «ایمیل» در /notifications: صف و گزارش ارسال، ارسال دستی، تلاش مجدد ناموفق‌ها. متن/آدرس گیرنده در Audit ثبت نمی‌شود. */
final class EmailNotificationController extends Controller
{
    private const BACK = '/notifications/email';

    public function index(): void
    {
        $cid = $this->cid();
        $status = $this->input('status');
        $status = isset(EmailService::STATUS_LABELS[$status]) ? $status : '';
        $where = 'company_id = ?';
        $params = [$cid];
        if ($status !== '') {
            $where .= ' AND status = ?';
            $params[] = $status;
        }
        $pg = Paginator::make((int) DB::scalar("SELECT COUNT(*) FROM email_outbox WHERE $where", $params), (int) $this->input('page', '1'));
        $rows = DB::all("SELECT id, to_addr, subject, status, attempts, error, created_at, sent_at FROM email_outbox WHERE $where ORDER BY id DESC LIMIT ? OFFSET ?", [...$params, $pg['per'], $pg['offset']]);
        $counts = array_fill_keys(array_keys(EmailService::STATUS_LABELS), 0);
        foreach (DB::all('SELECT status, COUNT(*) AS c FROM email_outbox WHERE company_id = ? GROUP BY status', [$cid]) as $r) {
            $counts[$r['status']] = (int) $r['c'];
        }
        $this->view('notifications/email', ['title' => 'ایمیل‌ها', 'rows' => $rows, 'pg' => $pg, 'counts' => $counts, 'status' => $status, 'emailOn' => EmailService::enabled($cid)], 'notifications');
    }

    public function send(): void
    {
        $r = EmailService::send($this->cid(), $this->input('to'), $this->input('subject'), $this->input('body'), ['related_type' => 'manual']);
        Audit::log('email.send_manual', 'email', $r['id'] ?: null, ['ok' => $r['ok']]);
        if (!$r['ok'] && $r['id'] === 0) {
            $this->fail(self::BACK, [$r['error']]);
        }
        $r['ok'] ? $this->flash('success', 'ایمیل ارسال شد.') : $this->flash('error', 'ارسال ناموفق بود و برای تلاش مجدد در صف ماند: ' . $r['error']);
        $this->redirect(self::BACK);
    }

    public function flush(): void
    {
        $r = EmailService::flush($this->cid(), 100);
        Audit::log('email.flush', 'company', $this->cid(), $r);
        $this->flash('success', 'صف ایمیل پردازش شد: ' . $r['sent'] . ' ارسال، ' . $r['failed'] . ' ناموفق.');
        $this->redirect(self::BACK);
    }

    public function retry(array $p): void
    {
        $id = (int) ($p['id'] ?? 0);
        if (!EmailService::requeue($this->cid(), $id)) {
            $this->fail(self::BACK, ['فقط ایمیل ناموفق قابل ارسال مجدد است.']);
        }
        Audit::log('email.retry', 'email', $id);
        EmailService::flush($this->cid(), 20);
        $this->flash('success', 'ایمیل دوباره در صف قرار گرفت و ارسال شد/می‌شود.');
        $this->redirect(self::BACK);
    }
}
