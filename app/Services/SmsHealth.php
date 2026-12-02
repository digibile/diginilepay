<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;

/**
 * سلامت سامانه‌های پیامک بر پایه‌ی تلاش‌های واقعی ثبت‌شده (sms_message_attempts) — نه حدس.
 * قطع‌کننده‌ی مدار: اگر N تلاش آخر یک حساب همه ناموفق/نامشخص بوده و آخرین آن در بازه‌ی خنک‌سازی باشد، حساب «مشکوک» است
 * و در زنجیره‌ی ارسال به انتها می‌رود (حذف نمی‌شود؛ اگر همه مشکوک باشند همان ترتیب قبلی می‌ماند و پس از خنک‌سازی دوباره امتحان می‌شود).
 */
final class SmsHealth
{
    public const TRIP_AFTER = 3;
    public const COOLDOWN_MIN = 10;
    public const BAD = ['failed', 'unknown'];

    /** @param ?int $accountId null = حساب پیش‌فرض (با کد سرویس‌دهنده) */
    public static function tripped(int $cid, ?int $accountId, string $provider, ?int $now = null): bool
    {
        $rows = self::recent($cid, $accountId, $provider, self::TRIP_AFTER);
        if (count($rows) < self::TRIP_AFTER) {
            return false;
        }
        foreach ($rows as $r) {
            if (!in_array($r['outcome'], self::BAD, true)) {
                return false;
            }
        }
        $last = strtotime((string) $rows[0]['created_at']);
        return $last !== false && ($now ?? time()) - $last < self::COOLDOWN_MIN * 60;
    }

    /** @return list<array{outcome:string,created_at:string}> */
    private static function recent(int $cid, ?int $accountId, string $provider, int $n): array
    {
        $where = $accountId === null ? 'a.account_id IS NULL AND a.provider = ?' : 'a.account_id = ?';
        return DB::all('SELECT a.outcome, a.created_at FROM sms_message_attempts a JOIN sms_messages m ON m.id = a.message_id WHERE m.company_id = ? AND ' . $where . ' ORDER BY a.id DESC LIMIT ' . (int) $n, [$cid, $accountId ?? $provider]);
    }

    /** آمار ۲۴ ساعت اخیر یک حساب: ['total','ok','bad','rate' (درصد یا null),'avg_ms' (یا null)] */
    public static function stats(int $cid, ?int $accountId, string $provider, ?int $now = null): array
    {
        $since = date('Y-m-d H:i:s', ($now ?? time()) - 86400);
        $where = $accountId === null ? 'a.account_id IS NULL AND a.provider = ?' : 'a.account_id = ?';
        $r = DB::one('SELECT COUNT(*) AS t, SUM(CASE WHEN a.ok = 1 THEN 1 ELSE 0 END) AS ok, AVG(a.latency_ms) AS ms FROM sms_message_attempts a JOIN sms_messages m ON m.id = a.message_id WHERE m.company_id = ? AND a.created_at >= ? AND ' . $where, [$cid, $since, $accountId ?? $provider]);
        $t = (int) ($r['t'] ?? 0);
        $ok = (int) ($r['ok'] ?? 0);
        return ['total' => $t, 'ok' => $ok, 'bad' => $t - $ok, 'rate' => $t > 0 ? (int) round($ok * 100 / $t) : null, 'avg_ms' => $t > 0 ? (int) round((float) $r['ms']) : null];
    }

    /** وضعیت نمایشی: down (قطع‌کننده فعال) / warn (نرخ موفقیت زیر ۸۰٪) / ok / idle (بدون ارسال در ۲۴ ساعت) */
    public static function state(int $cid, ?int $accountId, string $provider): string
    {
        if (self::tripped($cid, $accountId, $provider)) {
            return 'down';
        }
        $s = self::stats($cid, $accountId, $provider);
        return $s['rate'] === null ? 'idle' : ($s['rate'] < 80 ? 'warn' : 'ok');
    }
}
