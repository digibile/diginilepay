<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Core\Env;

/** نظرسنجی رضایت: پیوند توکن‌دار، یک پاسخ برای هر تیکت، انقضای ۱۴ روزه. پیامک از صف موجود می‌رود. */
final class CsatService
{
    public const DAYS = 14;

    public static function enabled(int $cid): bool
    {
        return Integrations::get('csat_enabled', $cid) === '1';
    }

    /** پس از بسته‌شدن تیکت صدا بزنید. هر تیکت حداکثر یک‌بار؛ بدون APP_URL یا شماره‌ی معتبر کاری نمی‌کند. */
    public static function offerForTicket(int $cid, int $ticketId): bool
    {
        $base = rtrim((string) Env::get('APP_URL', ''), '/');
        if (!self::enabled($cid) || $base === '' || !str_starts_with($base, 'http')) {
            return false;
        }
        $t = DB::one('SELECT t.id, t.customer_id, c.full_name, c.mobile FROM tickets t JOIN customers c ON c.id = t.customer_id AND c.company_id = t.company_id WHERE t.id = ? AND t.company_id = ?', [$ticketId, $cid]);
        if (!$t || !preg_match('/^09\d{9}$/', (string) $t['mobile']) || DB::scalar('SELECT 1 FROM csat_surveys WHERE company_id = ? AND ticket_id = ?', [$cid, $ticketId])) {
            return false;
        }
        $token = bin2hex(random_bytes(20));
        $now = date('Y-m-d H:i:s');
        try {
            DB::insert('INSERT INTO csat_surveys (company_id, ticket_id, customer_id, token, created_at, expires_at) VALUES (?, ?, ?, ?, ?, ?)', [$cid, $ticketId, $t['customer_id'], $token, $now, date('Y-m-d H:i:s', time() + max(1, (int) Integrations::get('csat_days', $cid)) * 86400)]);
        } catch (\Throwable) {
            return false; // رقابت هم‌زمان: ایندکس یکتا
        }
        $body = $t['full_name'] . ' عزیز؛ درخواست شما بسته شد. لطفاً رضایت‌تان را از ۱ تا ۵ ثبت کنید: ' . $base . '/csat?t=' . $token;
        NotificationService::enqueue($cid, (int) $t['customer_id'], (string) $t['mobile'], 'manual', ['body' => $body], 'csat:' . $ticketId);
        return true;
    }

    /** پس از پایان تماس تلفنی. هر تماس حداکثر یک‌بار؛ تماس بسیار کوتاه (زیر ۱۰ ثانیه) یا شماره‌ی نامعتبر نادیده گرفته می‌شود. */
    public static function offerForCall(int $cid, int $callId): bool
    {
        $base = rtrim((string) Env::get('APP_URL', ''), '/');
        if (!self::enabled($cid) || Integrations::get('csat_voice', $cid) !== '1' || !str_starts_with($base, 'http')) {
            return false;
        }
        $v = DB::one('SELECT v.id, v.customer_id, v.caller_number, v.duration_sec, c.full_name, c.mobile FROM voice_calls v LEFT JOIN customers c ON c.id = v.customer_id AND c.company_id = v.company_id WHERE v.id = ? AND v.company_id = ?', [$callId, $cid]);
        if (!$v || (int) $v['duration_sec'] < 10) {
            return false;
        }
        $mobile = preg_match('/^09\d{9}$/', (string) $v['mobile']) ? (string) $v['mobile'] : (preg_match('/^09\d{9}$/', (string) $v['caller_number']) ? (string) $v['caller_number'] : '');
        if ($mobile === '' || DB::scalar('SELECT 1 FROM csat_surveys WHERE company_id = ? AND voice_call_id = ?', [$cid, $callId])) {
            return false;
        }
        $token = bin2hex(random_bytes(20));
        $now = date('Y-m-d H:i:s');
        try {
            DB::insert('INSERT INTO csat_surveys (company_id, ticket_id, voice_call_id, customer_id, token, created_at, expires_at) VALUES (?, 0, ?, ?, ?, ?, ?)', [$cid, $callId, $v['customer_id'] ?: null, $token, $now, date('Y-m-d H:i:s', time() + max(1, (int) Integrations::get('csat_days', $cid)) * 86400)]);
        } catch (\Throwable) {
            return false;
        }
        $name = trim((string) ($v['full_name'] ?? ''));
        $body = ($name !== '' ? $name . ' عزیز؛ ' : '') . 'از تماس شما سپاسگزاریم. لطفاً رضایت‌تان را از ۱ تا ۵ ثبت کنید: ' . $base . '/csat?t=' . $token;
        NotificationService::enqueue($cid, $v['customer_id'] ? (int) $v['customer_id'] : null, $mobile, 'manual', ['body' => $body], 'csatv:' . $callId);
        return true;
    }

    public static function byToken(string $t): ?array
    {
        return preg_match('/^[0-9a-f]{40}$/', $t) ? DB::one('SELECT s.*, COALESCE(k.subject, \'تماس تلفنی\') AS subject, co.name AS company_name FROM csat_surveys s LEFT JOIN tickets k ON k.id = s.ticket_id AND k.company_id = s.company_id JOIN companies co ON co.id = s.company_id WHERE s.token = ?', [$t]) : null;
    }

    /** @return string ok | answered | expired | invalid */
    public static function answer(array $s, int $score, string $comment): string
    {
        if ($score < 1 || $score > 5) {
            return 'invalid';
        }
        if ($s['answered_at'] !== null) {
            return 'answered';
        }
        if ($s['expires_at'] < date('Y-m-d H:i:s')) {
            return 'expired';
        }
        $n = DB::exec('UPDATE csat_surveys SET score = ?, comment = ?, answered_at = ? WHERE id = ? AND answered_at IS NULL', [$score, $comment !== '' ? mb_substr($comment, 0, 500) : null, date('Y-m-d H:i:s'), $s['id']]);
        return $n === 1 ? 'ok' : 'answered';
    }
}
