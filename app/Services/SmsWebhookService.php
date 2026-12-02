<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;

/**
 * دریافت گزارش تحویل از سرویس‌دهنده‌ها. امنیت: توکن اختصاصی هر شرکت (فقط هش آن ذخیره می‌شود)، سقف تلاش نادرست برای هر IP،
 * جلوگیری از پردازش تکراری (hash محتوا) و فقط «پیشروی» وضعیت (تحویل‌شده با پیام بعدی به ناموفق برنمی‌گردد).
 * پشتیبانی‌شده: kavenegar (کدهای وضعیت مستند کاوه‌نگار) و generic (message_id + status). بقیه‌ی سرویس‌دهنده‌ها هنوز پیاده نشده‌اند.
 * هشدار: با وب‌هوک واقعی هیچ‌کدام آزمایش نشده است.
 */
final class SmsWebhookService
{
    public const PROVIDERS = ['kavenegar' => 'کاوه‌نگار', 'generic' => 'عمومی (message_id + status)'];
    private const RANK = ['queued' => 0, 'submitted' => 1, 'accepted' => 2, 'unknown' => 2, 'failed' => 3, 'rejected' => 3, 'delivered' => 4];

    /** @return string توکن خام (فقط یک‌بار نمایش داده می‌شود) */
    public static function rotateToken(int $cid, int $userId): string
    {
        $raw = bin2hex(random_bytes(20));
        Integrations::save($cid, ['sms_webhook_token_hash' => hash('sha256', $raw)], $userId);
        return $raw;
    }

    public static function companyByToken(string $token): ?int
    {
        if (!preg_match('/^[0-9a-f]{40}$/', $token)) {
            return null;
        }
        $id = DB::scalar("SELECT company_id FROM integration_settings WHERE skey = 'sms_webhook_token_hash' AND svalue = ?", [hash('sha256', $token)]);
        return $id ? (int) $id : null;
    }

    /** @return array{0:?string,1:?string,2:?string} [شناسه‌ی پیام سرویس‌دهنده، وضعیت خام، وضعیت داخلی یا null اگر پیشروی نیست] */
    public static function parse(string $provider, array $p): array
    {
        if ($provider === 'kavenegar') {
            $mid = (string) ($p['messageid'] ?? $p['messageId'] ?? '');
            $raw = (string) ($p['status'] ?? '');
            $map = ['10' => 'delivered', '6' => 'failed', '11' => 'failed', '13' => 'failed', '14' => 'failed', '100' => 'failed', '1' => 'accepted', '2' => 'accepted', '4' => 'accepted', '5' => 'accepted'];
            return [$mid !== '' ? $mid : null, $raw !== '' ? $raw : null, $map[$raw] ?? null];
        }
        $mid = (string) ($p['message_id'] ?? $p['messageId'] ?? $p['id'] ?? '');
        $raw = strtolower((string) ($p['status'] ?? ''));
        $map = ['delivered' => 'delivered', 'failed' => 'failed', 'undelivered' => 'failed', 'rejected' => 'failed', 'accepted' => 'accepted', 'sent' => 'accepted'];
        return [$mid !== '' ? $mid : null, $raw !== '' ? $raw : null, $map[$raw] ?? null];
    }

    /** @return array{code:int,result:string} */
    public static function handle(string $provider, string $token, array $params, string $ip): array
    {
        if (!isset(self::PROVIDERS[$provider])) {
            return ['code' => 404, 'result' => 'unknown_provider'];
        }
        $since = date('Y-m-d H:i:s', time() - 3600);
        if ((int) DB::scalar("SELECT COUNT(*) FROM login_attempts WHERE username = 'smswh' AND ip = ? AND attempted_at >= ? AND success = 0", [$ip, $since]) >= 30) {
            return ['code' => 429, 'result' => 'rate_limited'];
        }
        $cid = self::companyByToken($token);
        if ($cid === null) {
            DB::exec("INSERT INTO login_attempts (username, ip, success, attempted_at) VALUES ('smswh', ?, 0, ?)", [$ip, date('Y-m-d H:i:s')]);
            return ['code' => 403, 'result' => 'forbidden'];
        }
        ksort($params);
        $hash = hash('sha256', $provider . '|' . json_encode($params, JSON_UNESCAPED_UNICODE));
        [$mid, $raw, $mapped] = self::parse($provider, $params);
        if (DB::scalar('SELECT 1 FROM sms_webhook_events WHERE company_id = ? AND payload_hash = ?', [$cid, $hash])) {
            return ['code' => 200, 'result' => 'duplicate'];
        }
        $msg = $mid !== null ? DB::one('SELECT id, status FROM sms_messages WHERE company_id = ? AND provider_msg_id = ? ORDER BY id DESC LIMIT 1', [$cid, $mid]) : null;
        $result = 'ignored';
        $msgId = null;
        if ($msg === null) {
            $result = 'unknown_message';
        } elseif ($mapped === null) {
            $msgId = (int) $msg['id'];
            $result = 'unmapped_status';
        } else {
            $msgId = (int) $msg['id'];
            $cur = (string) $msg['status'];
            if ((self::RANK[$mapped] ?? 0) > (self::RANK[$cur] ?? 0) && $cur !== 'delivered') {
                $now = date('Y-m-d H:i:s');
                DB::exec('UPDATE sms_messages SET status = ?, delivery_status = ?, delivered_at = ?, failed_at = ?, error_text = ? WHERE id = ?',
                    [$mapped, $mapped, $mapped === 'delivered' ? $now : null, $mapped === 'failed' ? $now : null, $mapped === 'failed' ? 'گزارش تحویل: ناموفق (وضعیت ' . $raw . ')' : null, $msgId]);
                DB::exec('INSERT INTO sms_delivery_events (message_id, status, detail, created_at) VALUES (?, ?, ?, ?)', [$msgId, $mapped, 'وب‌هوک ' . $provider . ' — وضعیت ' . $raw, $now]);
                $result = 'applied';
            } else {
                DB::exec('UPDATE sms_messages SET delivery_status = COALESCE(delivery_status, ?) WHERE id = ?', [$cur === 'delivered' ? 'delivered' : null, $msgId]);
            }
        }
        DB::exec('INSERT INTO sms_webhook_events (company_id, provider, payload_hash, provider_msg_id, raw_status, mapped_status, message_id, result, ip, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$cid, $provider, $hash, $mid !== null ? mb_substr($mid, 0, 80) : null, $raw !== null ? mb_substr($raw, 0, 40) : null, $mapped, $msgId, $result, mb_substr($ip, 0, 45), date('Y-m-d H:i:s')]);
        return ['code' => 200, 'result' => $result];
    }
}
