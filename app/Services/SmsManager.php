<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Services\Sms\PatternSmsDriver;
use App\Services\Sms\SmsProviderRegistry;

/**
 * نقطه‌ی مرکزی ارسال پیامک: هیچ ماژولی مستقیم با درایور کار نمی‌کند.
 * هر ارسال یک ردیف sms_messages + یک ردیف تلاش دارد. اصول:
 *  - «پذیرفته‌شده» (accepted) با «تحویل‌شده» (delivered) یکی نیست؛ تحویل فقط با گزارش واقعی سرویس‌دهنده (وب‌هوک؛ فاز بعد).
 *  - Timeout/خطای نامشخص = unknown (نه failed) و هرگز تلاش مجدد خودکار ندارد تا پیام تکراری نرود.
 *  - request_id یکتا (idempotency): همان شناسه دوباره ارسال نمی‌شود.
 *  - متن OTP هرگز خام ذخیره نمی‌شود.
 */
final class SmsManager
{
    public const STATUS = ['queued' => 'در صف', 'submitted' => 'ارسال به سرویس‌دهنده', 'accepted' => 'پذیرفته‌شده', 'delivered' => 'تحویل‌شده', 'failed' => 'ناموفق', 'rejected' => 'ردشده', 'unknown' => 'نامشخص'];
    public const TYPES = ['otp' => 'کد یک‌بارمصرف', 'notify' => 'اطلاع‌رسانی', 'transactional' => 'تراکنشی', 'test' => 'آزمایشی', 'bulk' => 'گروهی'];

    /**
     * @param array{type?:string,template?:string,request_id?:string,notification_id?:int,user_id?:int,pattern?:array{0:string,1:array<string,string>},stored_body?:string} $o
     * @return array{ok:bool,status:string,id:int,error:string,duplicate:bool}
     */
    /** شماره ایرانی را محلی و مقصد خارجی را فقط با پیش‌شماره صریح + یا 00 به E.164 تبدیل می‌کند. */
    public static function normalizeRecipient(string $mobile): string
    {
        $iran = \App\Core\Fields::mobile($mobile);
        if ($iran !== '') {
            return $iran;
        }
        $raw = trim($mobile);
        if (!str_starts_with($raw, '+') && !str_starts_with($raw, '00')) {
            return '';
        }
        $digits = preg_replace('/\D/', '', \App\Core\Fields::digits($raw)) ?? '';
        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        }
        return preg_match('/^[1-9]\d{7,14}$/', $digits) ? '+' . $digits : '';
    }

    public static function send(int $companyId, string $mobile, string $body, array $o = []): array
    {
        $type = $o['type'] ?? 'notify';
        $mobile = self::normalizeRecipient($mobile);
        $rid = $o['request_id'] ?? ($type . ':' . bin2hex(random_bytes(10)));
        $stored = mb_substr($o['stored_body'] ?? $body, 0, 590);
        $dup = DB::one('SELECT id, status, error_text FROM sms_messages WHERE company_id = ? AND request_id = ?', [$companyId, $rid]);
        if ($dup) {
            return ['ok' => in_array($dup['status'], ['accepted', 'delivered', 'submitted'], true), 'status' => (string) $dup['status'], 'id' => (int) $dup['id'], 'error' => (string) $dup['error_text'], 'duplicate' => true];
        }
        $now = date('Y-m-d H:i:s');
        $id = DB::insert('INSERT INTO sms_messages (company_id, request_id, msg_type, recipient, body, template, status, notification_id, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$companyId, $rid, $type, $mobile, $stored, $o['template'] ?? null, 'queued', $o['notification_id'] ?? null, $o['user_id'] ?? null, $now]);
        self::event($id, 'queued', null);
        if (!preg_match('/^09\d{9}$/', $mobile) && !preg_match('/^\+[1-9]\d{7,14}$/', $mobile)) {
            return self::finish($id, 'rejected', 'bad_number', 'شماره‌ی موبایل معتبر نیست.', '', 'text', 0);
        }
        $chain = SmsAccountService::chain($companyId, $type === 'otp');
        if (array_key_exists('only_account', $o)) {
            $chain = array_values(array_filter($chain, static fn ($c) => $c['id'] === $o['only_account']));
        }
        if (!$chain) {
            return self::finish($id, 'failed', 'no_provider', 'سرویس‌دهنده‌ی پیامک فعال نیست.', '', 'text', 0);
        }
        // حداکثر تلاش: OTP دو بار (سیاست ضد ارسال تکراری)، بقیه سه بار
        $max = $type === 'otp' ? 2 : 3;
        $tried = [];
        $last = null;
        foreach ($chain as $i => $acc) {
            if ($i >= $max) {
                break;
            }
            $driver = NotificationService::driverByCode($acc['provider'], $companyId);
            if ($driver === null) {
                continue;
            }
            $code = SmsProviderRegistry::codeOf($driver);
            DB::exec("UPDATE sms_messages SET provider = ?, account_id = ?, sender = ?, status = 'submitted', submitted_at = COALESCE(submitted_at, ?), attempts = attempts + 1, failover_from = ? WHERE id = ?",
                [$code, $acc['id'], self::sender($acc['provider'], $acc['vals'], $companyId), date('Y-m-d H:i:s'), $tried ? implode(' ← ', $tried) : null, $id]);
            self::event($id, 'submitted', $acc['label'] . ' (' . $code . ')');
            [$r, $mode, $ms, $exc] = Integrations::withOverrides($companyId, $acc['vals'], static fn () => self::attempt($driver, $companyId, $mobile, $body, $o));
            if ($exc !== null) {
                // پذیرش نامشخص: هرگز failover/تلاش مجدد خودکار (ممکن است پیام رفته باشد)
                $last = self::attemptDone($id, $acc, $code, $mode, $ms, 'unknown', 'exception', 'پاسخ سرویس‌دهنده نامشخص بود: ' . mb_substr($exc, 0, 120), '');
                break;
            }
            if ($r['ok']) {
                $last = self::attemptDone($id, $acc, $code, $mode, $ms, 'accepted', null, null, (string) ($r['ref'] ?? ''));
                break;
            }
            $err = (string) ($r['error'] ?? 'ارسال ناموفق');
            $unknown = str_contains($err, 'ارتباط با سرویس') || str_contains($err, 'خطای ارتباط') || str_contains($err, 'timed out');
            $last = self::attemptDone($id, $acc, $code, $mode, $ms, $unknown ? 'unknown' : 'failed', $unknown ? 'no_response' : 'provider_error', $err, '');
            if ($unknown) {
                break;
            }
            $tried[] = $acc['label'];
        }
        return $last ?? self::finish($id, 'failed', 'no_provider', 'سرویس‌دهنده‌ی پیامک در دسترس نیست.', '', 'text', 0);
    }

    /** @return array{0:?array,1:string,2:int,3:?string} [نتیجه‌ی درایور، روش، میلی‌ثانیه، پیام استثنا] */
    private static function attempt(\App\Services\Sms\SmsDriver $driver, int $cid, string $mobile, string $body, array $o): array
    {
        $mode = 'text';
        $t0 = microtime(true);
        try {
            $tpl = '';
            if (isset($o['otp_code'])) {
                $pk = ['login' => 'sms_otp_template_login', 'reset' => 'sms_otp_template_reset', 'register' => 'sms_otp_template_register'][(string) ($o['otp_purpose'] ?? '')] ?? '';
                $tpl = ($pk !== '' ? trim(Integrations::get($pk, $cid)) : '') ?: trim(Integrations::get('sms_otp_template', $cid));
            }
            if ($tpl !== '' && $driver instanceof PatternSmsDriver) {
                $mode = 'pattern';
                $r = $driver->sendPattern($mobile, $tpl, [(trim(Integrations::get('sms_otp_var', $cid)) ?: 'code') => (string) $o['otp_code']]);
            } elseif (isset($o['pattern']) && $driver instanceof PatternSmsDriver && (!isset($o['pattern_provider']) || $o['pattern_provider'] === SmsProviderRegistry::codeOf($driver))) {
                $mode = 'pattern';
                $r = $driver->sendPattern($mobile, $o['pattern'][0], $o['pattern'][1]);
            } else {
                $r = $driver->send($mobile, $body);
            }
            return [$r, $mode, (int) ((microtime(true) - $t0) * 1000), null];
        } catch (\Throwable $e) {
            return [null, $mode, (int) ((microtime(true) - $t0) * 1000), $e->getMessage()];
        }
    }

    /** نتیجه‌ی یک تلاش را ثبت و پیام را (با آخرین وضعیت) به‌روز می‌کند. */
    private static function attemptDone(int $id, array $acc, string $code, string $mode, int $ms, string $status, ?string $errCode, ?string $err, string $ref): array
    {
        $now = date('Y-m-d H:i:s');
        if ($acc['id'] !== null) {
            if ($status === 'accepted') {
                DB::exec('UPDATE sms_provider_accounts SET last_ok_at = ? WHERE id = ?', [$now, $acc['id']]);
            } else {
                DB::exec('UPDATE sms_provider_accounts SET last_error = ?, last_error_at = ? WHERE id = ?', [mb_substr((string) $err, 0, 240), $now, $acc['id']]);
            }
        }
        DB::exec('INSERT INTO sms_message_attempts (message_id, provider, mode, ok, outcome, error_text, latency_ms, created_at, account_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$id, $code, $mode, $status === 'accepted' ? 1 : 0, $status, $err !== null ? mb_substr($err, 0, 240) : null, $ms, $now, $acc['id']]);
        $ok = $status === 'accepted';
        DB::exec('UPDATE sms_messages SET status = ?, error_code = ?, error_text = ?, provider_msg_id = ?, accepted_at = ?, failed_at = ? WHERE id = ?',
            [$status, $errCode, $err !== null ? mb_substr($err, 0, 240) : null, $ref !== '' ? mb_substr($ref, 0, 80) : null, $ok ? $now : null, $ok ? null : $now, $id]);
        self::event($id, $status, $err !== null ? $acc['label'] . ': ' . $err : $acc['label']);
        return ['ok' => $ok, 'status' => $status, 'id' => $id, 'error' => (string) $err, 'duplicate' => false];
    }

    private static function sender(string $provider, array $vals, int $cid): ?string
    {
        foreach (array_keys(SmsAccountService::FIELDS[$provider] ?? []) as $k) {
            if (str_contains($k, 'sender')) {
                $v = $vals[$k] ?? Integrations::get($k, $cid);
                return $v !== '' ? $v : null;
            }
        }
        return null;
    }

    /** @return array{ok:bool,status:string,id:int,error:string,duplicate:bool} */
    private static function finish(int $id, string $status, ?string $code, ?string $err, string $provider, string $mode, int $ms, string $ref = ''): array
    {
        $now = date('Y-m-d H:i:s');
        $ok = $status === 'accepted';
        DB::exec('UPDATE sms_messages SET status = ?, error_code = ?, error_text = ?, provider_msg_id = ?, accepted_at = ?, failed_at = ? WHERE id = ?',
            [$status, $code, $err !== null ? mb_substr($err, 0, 240) : null, $ref !== '' ? mb_substr($ref, 0, 80) : null, $ok ? $now : null, $ok ? null : $now, $id]);
        if ($provider !== '') {
            DB::exec('INSERT INTO sms_message_attempts (message_id, provider, mode, ok, outcome, error_text, latency_ms, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$id, $provider, $mode, $ok ? 1 : 0, $status, $err !== null ? mb_substr($err, 0, 240) : null, $ms, $now]);
        }
        self::event($id, $status, $err);
        return ['ok' => $ok, 'status' => $status, 'id' => $id, 'error' => (string) $err, 'duplicate' => false];
    }

    private static function event(int $id, string $status, ?string $detail): void
    {
        DB::exec('INSERT INTO sms_delivery_events (message_id, status, detail, created_at) VALUES (?, ?, ?, ?)', [$id, $status, $detail !== null ? mb_substr($detail, 0, 240) : null, date('Y-m-d H:i:s')]);
    }

    /** خلاصه‌ی سلامت ۲۴ ساعت اخیر برای داشبورد */
    public static function health(int $cid): array
    {
        $since = date('Y-m-d H:i:s', time() - 86400);
        $rows = DB::all('SELECT status, COUNT(*) AS c FROM sms_messages WHERE company_id = ? AND created_at >= ? GROUP BY status', [$cid, $since]);
        $by = array_fill_keys(array_keys(self::STATUS), 0);
        foreach ($rows as $r) {
            $by[$r['status']] = (int) $r['c'];
        }
        $total = array_sum($by);
        $good = $by['accepted'] + $by['delivered'];
        return [
            'by' => $by, 'total' => $total, 'rate' => $total > 0 ? (int) round($good * 100 / $total) : null,
            'last_error' => DB::one("SELECT error_text, created_at, provider FROM sms_messages WHERE company_id = ? AND status IN ('failed','rejected','unknown') ORDER BY id DESC LIMIT 1", [$cid]),
            'avg_ms' => (int) DB::scalar('SELECT COALESCE(AVG(a.latency_ms), 0) FROM sms_message_attempts a JOIN sms_messages m ON m.id = a.message_id WHERE m.company_id = ? AND a.created_at >= ? AND a.ok = 1', [$cid, $since]),
        ];
    }
}
