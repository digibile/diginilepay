<?php
declare(strict_types=1);

namespace App\Services\Voice;

use App\Core\Database as DB;
use App\Core\Env;
use App\Services\Integrations;
use App\Services\NotificationService;

/**
 * اتصال به API مرکز تلفن ابری نواتل (متاما): دریافت رویداد تماس (وب‌هوک) و Click-to-dial.
 * شکل پیام‌ها از «راهنمای API مرکز تلفن ابری متاما (نسخه ۱، مرداد ۱۴۰۵)» گرفته شده و با سرویس واقعی آزمون نشده است (untested with real service).
 */
final class NavatelService
{
    public const BASE = 'https://matama-net.ir';
    public const STATES = ['answered' => 'پاسخ داده‌شده', 'missed' => 'از دست رفته', 'unanswered' => 'بی‌پاسخ'];

    /** آدرس پایه‌ی API (قابل تنظیم؛ فقط https مگر در حالت local با MSG_TEST_BASE). */
    public static function base(int $cid): string
    {
        $test = Env::get('APP_ENV') === 'local' ? (string) Env::get('MSG_TEST_BASE', '') : '';
        if ($test !== '') {
            return rtrim($test, '/');
        }
        $b = rtrim(Integrations::get('navatel_base', $cid), '/');
        return preg_match('#^https://[A-Za-z0-9.\-]+(:\\d{2,5})?$#', $b) && self::publicHost((string) parse_url($b, PHP_URL_HOST)) ? $b : self::BASE;
    }

    /** جلوگیری از SSRF: میزبان باید روی آی‌پی عمومی حل شود (نه localhost/شبکه‌ی داخلی). */
    private static function publicHost(string $host): bool
    {
        if ($host === '' || strcasecmp($host, 'localhost') === 0) {
            return false;
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
        if (!$ips) {
            return true; // حل نام اکنون ممکن نیست (شبکه‌ی بدون DNS)؛ اتصال خودش شکست می‌خورد
        }
        foreach ($ips as $ip) {
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }
        return true;
    }

    public static function enabled(int $cid): bool
    {
        return Integrations::get('navatel_enabled', $cid) === '1';
    }

    /** 989121234567 → 09121234567 ؛ 982173076996 → 02173076996 ؛ مقدار نامعتبر → رشته‌ی خالی */
    public static function normalize(string $n): string
    {
        $n = preg_replace('/\D/', '', $n) ?? '';
        if (str_starts_with($n, '0098')) {
            $n = substr($n, 4);
        } elseif (str_starts_with($n, '98') && strlen($n) >= 11) {
            $n = substr($n, 2);
        }
        if ($n !== '' && $n[0] !== '0') {
            $n = '0' . $n;
        }
        return strlen($n) >= 8 && strlen($n) <= 12 ? $n : '';
    }

    /** احراز کلید وب‌هوک (مقایسه‌ی زمان‌ثابت). */
    public static function authorize(int $cid, string $given): bool
    {
        if ($cid <= 0 || !self::enabled($cid)) {
            return false;
        }
        $key = Integrations::get('navatel_webhook_key', $cid);
        return $key !== '' && $given !== '' && hash_equals($key, $given);
    }

    /** @return array{0:int,1:array} کد HTTP و بدنه */
    public static function handleEvent(int $cid, array $e): array
    {
        $callId = substr(trim((string) ($e['callID'] ?? $e['linkedId'] ?? '')), 0, 80);
        if ($callId === '' || !preg_match('/^[A-Za-z0-9._:-]+$/', $callId)) {
            return [422, ['error' => 'callID نامعتبر']];
        }
        $dir = in_array($e['direction'] ?? '', ['in', 'out'], true) ? $e['direction'] : '';
        $type = in_array($e['eventType'] ?? '', ['ringing', 'answer', 'hangup'], true) ? (string) $e['eventType'] : '';
        $state = in_array($e['state'] ?? '', ['answered', 'missed', 'unanswered'], true) ? (string) $e['state'] : '';
        if ($type === '') {
            return [422, ['error' => 'eventType نامعتبر']];
        }
        $src = self::normalize((string) ($e['source'] ?? ''));
        $dst = self::normalize((string) ($e['destination'] ?? ''));
        $dur = max(0, min(86400, (int) ($e['duration'] ?? 0)));
        $rec = (string) ($e['rec_file'] ?? '');
        $rec = preg_match('/^[A-Za-z0-9._\/-]{1,200}$/', $rec) && !str_contains($rec, '..') ? $rec : null;
        $t = strtotime((string) ($e['eventTime'] ?? ''));
        $when = date('Y-m-d H:i:s', $t !== false ? $t : time());
        $now = date('Y-m-d H:i:s');

        $row = DB::one('SELECT * FROM pbx_calls WHERE company_id = ? AND call_id = ?', [$cid, $callId]);
        if (!$row) {
            try {
                DB::insert('INSERT INTO pbx_calls (company_id, call_id, direction, source, destination, state, last_event, duration, rec_file, event_time, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$cid, $callId, $dir, $src, $dst, $state, $type, $dur, $rec, $when, $now, $now]);
            } catch (\Throwable) {
                // رقابت هم‌زمان رویدادها: دوباره می‌خوانیم و به‌روز می‌کنیم
            }
            $row = DB::one('SELECT * FROM pbx_calls WHERE company_id = ? AND call_id = ?', [$cid, $callId]);
        } else {
            DB::exec('UPDATE pbx_calls SET direction = ?, source = ?, destination = ?, state = ?, last_event = ?, duration = ?, rec_file = COALESCE(?, rec_file), event_time = ?, updated_at = ? WHERE id = ?', [$dir ?: $row['direction'], $src ?: $row['source'], $dst ?: $row['destination'], $state ?: $row['state'], $type, max((int) $row['duration'], $dur), $rec, $when, $now, $row['id']]);
            $row = DB::one('SELECT * FROM pbx_calls WHERE id = ?', [$row['id']]);
        }
        if ($row && Integrations::get('navatel_cb_enabled', $cid) === '1' && $type === 'hangup' && in_array($row['state'], ['missed', 'unanswered'], true) && $row['direction'] === 'in' && !$row['callback_id']) {
            self::queueMissed($cid, $row);
        }
        return [200, ['ok' => true]];
    }

    private static function queueMissed(int $cid, array $row): void
    {
        // «قفل» منطقی: فقط یک رویداد می‌تواند callback_id را از NULL به مقدار اولیه ببرد
        if (DB::exec('UPDATE pbx_calls SET callback_id = 0 WHERE id = ? AND callback_id IS NULL', [$row['id']]) !== 1) {
            return;
        }
        $phone = $row['source'] !== '' ? $row['source'] : 'نامشخص';
        $cust = $row['source'] !== '' ? DB::all('SELECT id FROM customers WHERE company_id = ? AND mobile = ? LIMIT 2', [$cid, $row['source']]) : [];
        $custId = count($cust) === 1 ? (int) $cust[0]['id'] : null;
        $cb = DB::insert('INSERT INTO callbacks (company_id, call_id, customer_id, phone, reason, assignee_id, due_at, status, created_by, created_at) VALUES (?, NULL, ?, ?, ?, NULL, ?, ?, NULL, ?)', [$cid, $custId, preg_replace('/\D/', '', $phone) ?: '0', 'تماس ورودی بی‌پاسخ ماند (مرکز تلفن)', date('Y-m-d H:i:s', time() + max(1, (int) Integrations::get('navatel_cb_hours', $cid)) * 3600), 'open', date('Y-m-d H:i:s')]);
        DB::exec('UPDATE pbx_calls SET callback_id = ? WHERE id = ?', [$cb, $row['id']]);
        if (Integrations::get('navatel_sms_missed', $cid) === '1' && preg_match('/^09\d{9}$/', $row['source'])) {
            $text = str_replace('{company}', (string) DB::scalar('SELECT name FROM companies WHERE id = ?', [$cid]), Integrations::get('navatel_missed_text', $cid));
            if (NotificationService::enqueue($cid, $custId, $row['source'], 'manual', ['body' => $text], 'missed:' . $row['call_id'])) {
                NotificationService::dispatch($cid, 20);
            }
        }
    }

    /** آزمون توکن با خواندن فهرست صندوق‌های صوتی (GET، بدون اثر جانبی). @return array{0:bool,1:string} */
    public static function testToken(int $cid): array
    {
        $token = Integrations::get('navatel_token', $cid);
        if ($token === '') {
            return [false, 'توکن API نواتل ثبت نشده است.'];
        }
        $test = Env::get('APP_ENV') === 'local' ? (string) Env::get('MSG_TEST_BASE', '') : '';
        $ch = curl_init(self::base($cid) . '/ipbx/api/v1/voice-mail');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => $test !== '' ? (CURLPROTO_HTTP | CURLPROTO_HTTPS) : CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => ['Authorization: ' . $token, 'Content-Type: application/json']]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 300) {
            return [true, 'اتصال به نواتل برقرار است و توکن پذیرفته شد.'];
        }
        return [false, $code === 401 || $code === 403 ? 'توکن نواتل پذیرفته نشد.' : ($code === 0 ? 'به سرور نواتل وصل نشد (آدرس پایه یا شبکه را بررسی کنید).' : 'پاسخ نامنتظر از نواتل (کد ' . $code . ').')];
    }

    /** @return array{0:bool,1:string} موفقیت و پیام فارسی */
    public static function clickToDial(int $cid, string $to): array
    {
        $token = Integrations::get('navatel_token', $cid);
        $from = preg_replace('/\D/', '', Integrations::get('navatel_from', $cid)) ?? '';
        $admin = preg_replace('/\D/', '', Integrations::get('navatel_admin', $cid)) ?? '';
        $to = preg_replace('/\D/', '', $to) ?? '';
        if (!self::enabled($cid) || $token === '' || $from === '' || $admin === '') {
            return [false, 'تنظیمات نواتل (توکن، شماره‌ی اپراتور و ادمین) کامل نیست.'];
        }
        if ($to === '' || strlen($to) > 15) {
            return [false, 'شماره‌ی مقصد نامعتبر است.'];
        }
        $url = self::base($cid) . '/ipbx/api/v1/click2dial/dial';
        $test = Env::get('APP_ENV') === 'local' ? (string) Env::get('MSG_TEST_BASE', '') : '';
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 10, CURLOPT_CONNECTTIMEOUT => 5, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => $test !== '' ? (CURLPROTO_HTTP | CURLPROTO_HTTPS) : CURLPROTO_HTTPS,
            CURLOPT_HTTPHEADER => ['Authorization: ' . $token, 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS => json_encode(['from' => $from, 'to' => $to, 'admin' => $admin])]);
        curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        if ($code >= 200 && $code < 300) {
            return [true, 'درخواست تماس به مرکز تلفن ارسال شد؛ ابتدا گوشی اپراتور زنگ می‌خورد.'];
        }
        return [false, $code === 401 || $code === 403 ? 'توکن نواتل پذیرفته نشد.' : 'درخواست تماس به مرکز تلفن ناموفق بود.'];
    }
}
