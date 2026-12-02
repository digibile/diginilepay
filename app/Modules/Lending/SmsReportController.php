<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\ListFilter;
use App\Core\Paginator;
use App\Services\Integrations;
use App\Services\NotificationService;
use App\Services\Sms\SmsProviderRegistry;
use App\Services\SmsManager;
use App\Services\SmsWebhookService;

/** داشبورد و گزارش ارسال پیامک (هسته‌ی مرکزی SmsManager): وضعیت‌ها، سلامت، تلاش‌ها و ماتریس توانایی سرویس‌دهنده‌ها. */
final class SmsReportController extends Controller
{
    public function index(): void
    {
        $providers = array_keys(array_filter(SmsProviderRegistry::all(), static fn ($p) => $p['class'] !== null));
        $lf = (new ListFilter($_GET, 'm.company_id = ?', [$this->cid()]))
            ->text('q', ['m.recipient', 'm.provider_msg_id', 'm.error_text'])
            ->enum('status', 'm.status', array_keys(SmsManager::STATUS))
            ->enum('type', 'm.msg_type', array_keys(SmsManager::TYPES))
            ->enum('provider', 'm.provider', $providers)
            ->dateRange('from', 'to', 'm.created_at')
            ->sort(['created' => 'm.id', 'status' => 'm.status'], 'created', 'm.id');
        $sel = "SELECT m.id, m.recipient, m.msg_type, m.body, m.provider, m.status, m.attempts, m.error_text, m.provider_msg_id, m.created_at FROM sms_messages m WHERE {$lf->where} ORDER BY {$lf->order}";
        if ($lf->isCsv()) {
            Audit::log('report.export', 'report', null, ['name' => 'sms_messages']);
            Csv::send('sms-messages.csv', ['شناسه', 'شماره', 'نوع', 'متن', 'سرویس‌دهنده', 'وضعیت', 'خطا', 'تاریخ'],
                array_map(static fn ($r) => [$r['id'], $r['recipient'], SmsManager::TYPES[$r['msg_type']] ?? $r['msg_type'], $r['body'], $r['provider'], SmsManager::STATUS[$r['status']] ?? $r['status'], $r['error_text'], $r['created_at']], DB::all($sel, $lf->params)));
        }
        $total = (int) DB::scalar("SELECT COUNT(*) FROM sms_messages m WHERE {$lf->where}", $lf->params);
        $pg = Paginator::make($total, (int) $this->input('page', '1'));
        $rows = DB::all($sel . ' LIMIT ? OFFSET ?', [...$lf->params, $pg['per'], $pg['offset']]);
        $drv = Integrations::get('sms_driver', $this->cid());
        $this->view('sms/index', [
            'title' => 'گزارش ارسال پیامک', 'rows' => $rows, 'pg' => $pg, 'lf' => $lf, 'health' => SmsManager::health($this->cid()),
            'active' => $drv, 'activeOn' => NotificationService::driver($this->cid()) !== null, 'providers' => SmsProviderRegistry::all(),
            'otpPattern' => trim(Integrations::get('sms_otp_template', $this->cid())),
            'hookSet' => Integrations::get('sms_webhook_token_hash', $this->cid()) !== '', 'hookBase' => self::baseUrl(),
            'hooks' => DB::all('SELECT provider, provider_msg_id, raw_status, mapped_status, result, created_at FROM sms_webhook_events WHERE company_id = ? ORDER BY id DESC LIMIT 15', [$this->cid()]),
        ], 'notifications');
    }

    private static function baseUrl(): string
    {
        $u = rtrim((string) \App\Core\Env::get('APP_URL', ''), '/');
        if ($u !== '') {
            return $u;
        }
        return ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://') . ($_SERVER['HTTP_HOST'] ?? 'localhost');
    }

    /** ساخت/تعویض توکن وب‌هوک؛ آدرس کامل فقط همین یک‌بار نمایش داده می‌شود (فقط هش ذخیره می‌شود). */
    public function rotateHook(): void
    {
        $t = SmsWebhookService::rotateToken($this->cid(), (int) Auth::id());
        Audit::log('sms.webhook_token', 'company', $this->cid(), []);
        $this->flash('success', 'توکن تازه ساخته شد؛ آدرس را همین حالا در پنل سرویس‌دهنده ثبت کنید (دوباره نمایش داده نمی‌شود): ' . self::baseUrl() . '/sms/webhook/kavenegar?t=' . $t . ' — برای سرویس‌دهنده‌ی دیگر به‌جای kavenegar بنویسید generic.');
        $this->redirect('/sms');
    }

    public function show(array $p): void
    {
        $m = DB::one('SELECT * FROM sms_messages WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $this->view('sms/show', [
            'title' => 'پیامک #' . $m['id'], 'm' => $m,
            'attempts' => DB::all('SELECT * FROM sms_message_attempts WHERE message_id = ? ORDER BY id', [$m['id']]),
            'events' => DB::all('SELECT * FROM sms_delivery_events WHERE message_id = ? ORDER BY id', [$m['id']]),
        ], 'notifications');
    }
}
