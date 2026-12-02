<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\Env;
use App\Core\Jalali;
use App\Services\Sms\KavenegarDriver;
use App\Services\Sms\LogSmsDriver;
use App\Services\Sms\PatternSmsDriver;
use App\Services\Sms\SmsDriver;

/** صف پیامک: ثبت پیام، تولید یادآوری اقساط (بدون تکرار) و ارسال با درایور قابل تعویض. */
final class NotificationService
{
    public const MAX_ATTEMPTS = 3;
    public const STATUS_LABELS = ['queued' => 'در صف', 'sent' => 'ارسال‌شده', 'failed' => 'ناموفق'];
    public const TEMPLATES = [
        'inst_due' => '{name} عزیز؛ قسط {seq} شما به مبلغ {amount} ریال در تاریخ {due} سررسید می‌شود. {company}',
        'inst_overdue' => '{name} عزیز؛ قسط {seq} شما به مبلغ {amount} ریال از تاریخ {due} معوق است. لطفاً هرچه زودتر پرداخت کنید. {company}',
        'payment_ok' => '{name} عزیز؛ پرداخت {amount} ریال شما ثبت شد. کد پیگیری: {ref}. {company}',
        'loan_active' => '{name} عزیز؛ تسهیلات شما به مبلغ {amount} ریال فعال شد. {company}',
        'ticket_reply' => '{name} عزیز؛ به درخواست شماره {ticket} شما پاسخ داده شد. برای مشاهده وارد پرتال مشتری شوید. {company}',
        'manual' => '{body}',
    ];

    public static function driver(?int $cid = null): ?SmsDriver
    {
        $cid ??= Integrations::companyId();
        return self::driverByCode(Integrations::get('sms_driver', $cid), $cid);
    }

    /** درایور یک سرویس‌دهنده با کد آن (برای حساب‌های اضافه‌ی پیامک) */
    public static function driverByCode(string $code, int $cid): ?SmsDriver
    {
        return match ($code) {
            'log' => Env::get('APP_ENV') === 'local' ? new LogSmsDriver() : null, // OTP در لاگ فقط در توسعه
            'kavenegar' => new KavenegarDriver($cid),
            'ippanel' => self::make('IppanelDriver', $cid),
            'melipayamak' => self::make('MelipayamakDriver', $cid),
            'smsir' => self::make('SmsirDriver', $cid),
            'ghasedak' => self::make('GhasedakDriver', $cid),
            'payamito' => self::make('PayamitoDriver', $cid),
            'magfa' => self::make('MagfaDriver', $cid),
            'twilio' => self::make('TwilioDriver', $cid),
            'vonage' => self::make('VonageDriver', $cid),
            'infobip' => self::make('InfobipDriver', $cid),
            'plivo' => self::make('PlivoDriver', $cid),
            'custom' => self::make('CustomWebhookDriver', $cid),
            default => null,
        };
    }

    /**
     * کد یک‌بارمصرف (OTP) از مسیر مرکزی SmsManager: با پترن اگر تنظیم و پشتیبانی شود، وگرنه متن؛ متن ذخیره‌شده پوشانده است.
     * @return bool پذیرفته‌شدن توسط سرویس‌دهنده
     */
    public static function sendOtp(SmsDriver $driver, int $companyId, string $mobile, string $label, string $code, string $suffix = '', string $purpose = ''): bool
    {
        $o = ['type' => 'otp', 'template' => 'otp', 'otp_code' => $code, 'otp_purpose' => $purpose, 'stored_body' => trim($label . ' ارسال شد: ****** (5 دقیقه معتبر است) ' . $suffix)];
        return SmsManager::send($companyId, $mobile, trim($label . ' شما: ' . $code . ' (5 دقیقه معتبر است) ' . $suffix), $o)['ok'];
    }

    /** آیا الان در «ساعت سکوت» پیامک تبلیغاتی هستیم؟ (از/تا HH:MM؛ بازه‌ی شب‌گذر مثل 21:00 تا 08:00 پشتیبانی می‌شود) */
    public static function inQuietHours(int $companyId, ?int $now = null): bool
    {
        $from = trim(Integrations::get('sms_quiet_from', $companyId));
        $to = trim(Integrations::get('sms_quiet_to', $companyId));
        if (!preg_match('/^\d{2}:\d{2}$/', $from) || !preg_match('/^\d{2}:\d{2}$/', $to) || $from === $to) {
            return false;
        }
        $t = date('H:i', $now ?? time());
        return $from < $to ? ($t >= $from && $t < $to) : ($t >= $from || $t < $to);
    }

    /** درایور پیامک App\Services\Sms\<Class> با سازنده‌ی (int $cid)؛ اگر کلاس هنوز نصب نشده null. */
    private static function make(string $class, int $cid): ?SmsDriver
    {
        $fq = 'App\\Services\\Sms\\' . $class;
        return class_exists($fq) ? new $fq($cid) : null;
    }

    /** @return list<string> نام جاینگهدارهای مجاز یک قالب (از متن پیش‌فرض) */
    public static function placeholders(string $template): array
    {
        preg_match_all('/\{(\w+)\}/', self::TEMPLATES[$template] ?? '', $m);
        return array_values(array_unique($m[1]));
    }

    public static function render(string $template, array $vars, ?int $companyId = null): string
    {
        $out = self::TEMPLATES[$template] ?? '{body}';
        if ($companyId && $template !== 'manual') {
            $custom = DB::scalar('SELECT body FROM sms_templates WHERE company_id = ? AND code = ?', [$companyId, $template]);
            if (is_string($custom) && $custom !== '') {
                $out = $custom;
            }
        }
        foreach ($vars as $k => $v) {
            $out = str_replace('{' . $k . '}', (string) $v, $out);
        }
        return trim(mb_substr(preg_replace('/\s+/u', ' ', $out) ?? $out, 0, 480));
    }

    /** پیام را در صف می‌گذارد. null یعنی شماره نامعتبر یا پیام تکراری بوده است. */
    public static function enqueue(int $companyId, ?int $customerId, string $mobile, string $template, array $vars, ?string $dedupe = null, ?int $userId = null, ?string $scheduledAt = null): ?int
    {
        $mobile = \App\Core\Fields::mobile($mobile);
        if ($mobile === '') {
            return null;
        }
        if ($dedupe !== null && DB::scalar('SELECT id FROM notifications WHERE company_id = ? AND dedupe_key = ?', [$companyId, $dedupe])) {
            return null;
        }
        $vars += ['company' => (string) DB::scalar('SELECT name FROM companies WHERE id = ?', [$companyId])];
        return DB::insert(
            "INSERT INTO notifications (company_id, customer_id, channel, recipient, template, body, status, dedupe_key, created_by, created_at, scheduled_at) VALUES (?, ?, 'sms', ?, ?, ?, 'queued', ?, ?, ?, ?)",
            [$companyId, $customerId, $mobile, $template, self::render($template, $vars, $companyId), $dedupe, $userId, date('Y-m-d H:i:s'), $scheduledAt]
        );
    }

    /** @return array{sent: int, failed: int, pending: int} پیام‌های صف را با درایور می‌فرستد. */
    public static function dispatch(int $companyId, int $limit = 50): array
    {
        $res = ['sent' => 0, 'failed' => 0, 'pending' => 0];
        $driver = self::driver($companyId);
        if ($driver === null) {
            $res['pending'] = (int) DB::scalar("SELECT COUNT(*) FROM notifications WHERE company_id = ? AND status = 'queued'", [$companyId]);
            return $res;
        }
        $quiet = self::inQuietHours($companyId);
        $rows = DB::all("SELECT id, recipient, body, attempts, template, dedupe_key FROM notifications WHERE company_id = ? AND status = 'queued' AND attempts < ? AND (scheduled_at IS NULL OR scheduled_at <= ?) ORDER BY id LIMIT " . (int) $limit, [$companyId, self::MAX_ATTEMPTS, date('Y-m-d H:i:s')]);
        foreach ($rows as $r) {
            $isCampaign = str_starts_with((string) $r['dedupe_key'], 'camp');
            if ($isCampaign && $quiet) {
                $res['pending']++; // ساعت سکوت: بعد از پایان بازه فرستاده می‌شود
                continue;
            }
            if ($isCampaign && DB::scalar('SELECT 1 FROM sms_optouts WHERE company_id = ? AND mobile = ?', [$companyId, $r['recipient']])) {
                DB::exec("UPDATE notifications SET status = 'failed', last_error = 'مشتری از دریافت پیامک انصراف داده' WHERE id = ?", [$r['id']]);
                continue;
            }
            $attempts = (int) $r['attempts'] + 1;
            $opts = ['type' => 'notify', 'template' => (string) $r['template'], 'notification_id' => (int) $r['id'], 'request_id' => 'notif:' . $r['id'] . ':' . $attempts];
            if ($isCampaign && ($pt = self::campaignPattern($companyId, (string) $r['dedupe_key'], (int) $r['id'])) !== null) {
                $opts += $pt;
            }
            $o = SmsManager::send($companyId, (string) $r['recipient'], (string) $r['body'], $opts);
            if ($o['ok']) {
                $ref = (string) DB::scalar('SELECT provider_msg_id FROM sms_messages WHERE id = ?', [$o['id']]);
                DB::exec("UPDATE notifications SET status = 'sent', attempts = ?, provider_ref = ?, sent_at = ?, last_error = NULL WHERE id = ?", [$attempts, $ref, date('Y-m-d H:i:s'), $r['id']]);
                $res['sent']++;
            } elseif ($o['status'] === 'unknown') {
                // پذیرش نامشخص: تلاش مجدد خودکار نمی‌شود تا پیام تکراری نرود
                DB::exec("UPDATE notifications SET status = 'failed', attempts = ?, last_error = ? WHERE id = ?", [self::MAX_ATTEMPTS, 'وضعیت نامشخص — پیش از ارسال مجدد در گزارش پیامک بررسی کنید: ' . mb_substr($o['error'], 0, 150), $r['id']]);
                $res['failed']++;
            } else {
                DB::exec('UPDATE notifications SET status = ?, attempts = ?, last_error = ? WHERE id = ?', [$attempts >= self::MAX_ATTEMPTS ? 'failed' : 'queued', $attempts, mb_substr($o['error'], 0, 240), $r['id']]);
                $res['failed']++;
            }
        }
        return $res;
    }

    /** اگر کمپین قالب دارای کد الگو داشته باشد: ['pattern' => [کد, متغیرها], 'pattern_provider' => سامانه]؛ وگرنه null (ارسال متن کامل) */
    private static function campaignPattern(int $cid, string $dedupe, int $notifId): ?array
    {
        if (!preg_match('/^camp(\d+)-/', $dedupe, $m)) {
            return null;
        }
        $t = DB::one('SELECT t.provider, t.pattern_code, t.var_map FROM sms_campaigns c JOIN sms_templates t ON t.code = c.template_code AND t.company_id = c.company_id WHERE c.id = ? AND c.company_id = ?', [(int) $m[1], $cid]);
        if ($t === null || (string) $t['pattern_code'] === '' || (string) $t['provider'] === '') {
            return null;
        }
        \App\Services\SmsTemplateService::load($cid);
        $src = \App\Services\SmsTemplateService::customValues() + ['name' => (string) DB::scalar('SELECT cu.full_name FROM notifications n JOIN customers cu ON cu.id = n.customer_id AND cu.company_id = n.company_id WHERE n.id = ?', [$notifId]), 'company' => (string) DB::scalar('SELECT name FROM companies WHERE id = ?', [$cid])];
        $vars = [];
        foreach (\App\Services\SmsTemplateService::decodeMap($t['var_map']) as $var => $from) {
            $vars[$var] = $src[$from] ?? '';
        }
        return ['pattern' => [(string) $t['pattern_code'], $vars], 'pattern_provider' => (string) $t['provider']];
    }

    /** یادآوری قسط‌های نزدیک (3 روز آینده) و معوق (هر 3 روز یک‌بار). @return int تعداد پیام‌های جدید صف‌شده */
    public static function generateReminders(int $companyId, ?string $today = null): int
    {
        $today ??= date('Y-m-d');
        $ahead = (int) Integrations::get('reminder_days', $companyId);
        $n = 0;
        $rows = DB::all(
            "SELECT i.id, i.seq, i.due_date, i.amount - i.paid_amount AS remaining, c.id AS cid, c.full_name, c.mobile
             FROM installments i JOIN loans l ON l.id = i.loan_id JOIN loan_plans p ON p.id = l.plan_id JOIN customers c ON c.id = l.customer_id
             WHERE i.company_id = ? AND l.status = 'active' AND p.remind_sms = 1 AND i.status <> 'paid' AND i.due_date <= ? AND c.status = 'active'",
            [$companyId, date('Y-m-d', strtotime($today . " +$ahead days"))]
        );
        foreach ($rows as $r) {
            $daysOver = (int) floor((strtotime($today) - strtotime($r['due_date'])) / 86400);
            $vars = ['name' => $r['full_name'], 'seq' => fa((string) $r['seq']), 'amount' => fa(number_format((int) $r['remaining'])), 'due' => fa(Jalali::format($r['due_date']))];
            if ($daysOver > 0) {
                $id = self::enqueue($companyId, (int) $r['cid'], (string) $r['mobile'], 'inst_overdue', $vars, 'over:' . $r['id'] . ':' . intdiv($daysOver - 1, 3));
            } else {
                $id = self::enqueue($companyId, (int) $r['cid'], (string) $r['mobile'], 'inst_due', $vars, 'due:' . $r['id']);
            }
            $n += $id ? 1 : 0;
        }
        return $n;
    }

    public static function retry(int $companyId, int $id): bool
    {
        return DB::exec("UPDATE notifications SET status = 'queued', attempts = 0, last_error = NULL WHERE id = ? AND company_id = ? AND status = 'failed'", [$id, $companyId]) === 1;
    }
}
