<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Crypto;
use App\Core\Database as DB;
use App\Core\Env;
use App\Core\UserError;
use App\Services\Gateway\Http;

/**
 * وب‌هوک امضاشده: هر رویداد در صف می‌رود و با POST JSON به آدرس https مشتری فرستاده می‌شود.
 * هدرها: X-DBP-Event، X-DBP-Delivery، X-DBP-Timestamp و X-DBP-Signature = sha256=HMAC(secret, "{timestamp}.{body}").
 * بدنه فقط شناسه‌ها و مبلغ‌ها دارد (بدون نام/موبایل)؛ جزئیات را گیرنده با API می‌خواند.
 * ضد SSRF: فقط https و میزبان عمومی (در APP_ENV=local آدرس http محلی هم مجاز است)، بدون پیروی از ریدایرکت، IP قبل از اتصال سنجیده و قفل می‌شود.
 */
final class WebhookService
{
    public const EVENTS = ['payment.paid' => 'پرداخت آنلاین موفق', 'loan.requested' => 'درخواست تسهیلات جدید', 'loan.approved' => 'تأیید تسهیلات', 'ticket.created' => 'تیکت جدید'];
    public const MAX_ATTEMPTS = 5;
    private static bool $hooked = false;

    /** @throws UserError */
    public static function validateUrl(string $url): void
    {
        if (mb_strlen($url) > 300) {
            throw new UserError('آدرس وب‌هوک طولانی است.');
        }
        $local = Env::get('APP_ENV') === 'local';
        $p = parse_url($url);
        $ok = is_array($p) && !empty($p['host']) && !isset($p['user']) && !isset($p['fragment']);
        if ($ok && ($p['scheme'] ?? '') === 'http' && $local && in_array($p['host'], ['127.0.0.1', 'localhost'], true)) {
            return;
        }
        if (!$ok || ($p['scheme'] ?? '') !== 'https' || self::resolve((string) $p['host']) === null) {
            throw new UserError('آدرس وب‌هوک باید https و روی میزبان عمومی باشد.');
        }
    }

    /** IP عمومی میزبان یا null */
    private static function resolve(string $host): ?string
    {
        $ip = filter_var($host, FILTER_VALIDATE_IP) ? $host : gethostbyname($host);
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) ? $ip : null;
    }

    /** @return array{id:int, secret:string} */
    public static function createEndpoint(int $companyId, string $url, array $events, int $userId): array
    {
        $url = trim($url);
        self::validateUrl($url);
        $events = array_values(array_intersect(array_keys(self::EVENTS), $events));
        if (!$events) {
            throw new UserError('دست‌کم یک رویداد انتخاب کنید.');
        }
        if ((int) DB::scalar('SELECT COUNT(*) FROM webhook_endpoints WHERE company_id = ?', [$companyId]) >= 10) {
            throw new UserError('حداکثر 10 آدرس وب‌هوک مجاز است.');
        }
        $secret = 'whsec_' . bin2hex(random_bytes(24));
        $id = DB::insert('INSERT INTO webhook_endpoints (company_id, url, secret_enc, events, is_active, created_by, created_at) VALUES (?, ?, ?, ?, 1, ?, ?)',
            [$companyId, $url, Crypto::encrypt($secret), implode(',', $events), $userId, date('Y-m-d H:i:s')]);
        Audit::log('webhook.create', 'webhook', $id, ['url_host' => (string) parse_url($url, PHP_URL_HOST), 'events' => $events], $companyId);
        return ['id' => $id, 'secret' => $secret];
    }

    /** رویداد را برای همه‌ی آدرس‌های فعال مشترک صف می‌کند؛ هرگز استثنا نمی‌اندازد. */
    public static function emit(int $companyId, string $event, array $data, ?int $onlyEndpoint = null): int
    {
        try {
            $n = 0;
            $body = json_encode(['event' => $event, 'company_id' => $companyId, 'created_at' => date('c'), 'data' => $data], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}';
            foreach (DB::all('SELECT id, events FROM webhook_endpoints WHERE company_id = ? AND is_active = 1', [$companyId]) as $e) {
                if ($onlyEndpoint !== null && (int) $e['id'] !== $onlyEndpoint) {
                    continue;
                }
                if ($event !== 'ping' && !in_array($event, explode(',', $e['events']), true)) {
                    continue;
                }
                DB::exec("INSERT INTO webhook_deliveries (company_id, endpoint_id, event, payload, status, attempts, next_try_at, created_at) VALUES (?, ?, ?, ?, 'queued', 0, ?, ?)",
                    [$companyId, $e['id'], $event, $body, date('Y-m-d H:i:s'), date('Y-m-d H:i:s')]);
                $n++;
            }
            if ($n > 0 && !self::$hooked && !in_array(PHP_SAPI, ['cli', 'cli-server'], true)) {
                self::$hooked = true;
                register_shutdown_function(static function () use ($companyId) {
                    if (function_exists('fastcgi_finish_request')) {
                        @fastcgi_finish_request();
                    }
                    self::flush($companyId, 10);
                });
            }
            return $n;
        } catch (\Throwable) {
            return 0;
        }
    }

    /** @return array{sent:int, failed:int} */
    public static function flush(?int $companyId = null, int $limit = 50): array
    {
        $res = ['sent' => 0, 'failed' => 0];
        $where = "d.status = 'queued' AND d.attempts < ? AND d.next_try_at <= ?";
        $par = [self::MAX_ATTEMPTS, date('Y-m-d H:i:s')];
        if ($companyId !== null) {
            $where .= ' AND d.company_id = ?';
            $par[] = $companyId;
        }
        $rows = DB::all("SELECT d.id, d.endpoint_id, d.event, d.payload, d.attempts, e.url, e.secret_enc FROM webhook_deliveries d JOIN webhook_endpoints e ON e.id = d.endpoint_id WHERE $where ORDER BY d.id LIMIT " . (int) $limit, $par);
        foreach ($rows as $r) {
            [$ok, $http, $err] = self::send($r);
            $a = (int) $r['attempts'] + 1;
            if ($ok) {
                DB::exec("UPDATE webhook_deliveries SET status = 'sent', attempts = ?, http_status = ?, last_error = NULL, sent_at = ? WHERE id = ?", [$a, $http, date('Y-m-d H:i:s'), $r['id']]);
                $res['sent']++;
            } else {
                $final = $a >= self::MAX_ATTEMPTS;
                DB::exec('UPDATE webhook_deliveries SET status = ?, attempts = ?, http_status = ?, last_error = ?, next_try_at = ? WHERE id = ?',
                    [$final ? 'failed' : 'queued', $a, $http ?: null, mb_substr($err, 0, 190), date('Y-m-d H:i:s', time() + 60 * (2 ** $a)), $r['id']]);
                $res['failed']++;
            }
        }
        return $res;
    }

    /** @return array{0:bool,1:int,2:string} */
    private static function send(array $r): array
    {
        try {
            $secret = Crypto::decrypt((string) $r['secret_enc']);
            $p = parse_url((string) $r['url']);
            if ($secret === null || !is_array($p)) {
                return [false, 0, 'پیکربندی نامعتبر'];
            }
            $host = (string) $p['host'];
            $local = Env::get('APP_ENV') === 'local' && ($p['scheme'] ?? '') === 'http' && in_array($host, ['127.0.0.1', 'localhost'], true);
            $ip = $local ? '127.0.0.1' : self::resolve($host);
            if (($p['scheme'] ?? '') !== 'https' && !$local || $ip === null) {
                return [false, 0, 'مقصد مجاز نیست'];
            }
            $ts = (string) time();
            $body = (string) $r['payload'];
            $port = (int) ($p['port'] ?? (($p['scheme'] ?? '') === 'https' ? 443 : 80));
            $ch = curl_init((string) $r['url']);
            curl_setopt_array($ch, [
                CURLOPT_POST => true, CURLOPT_POSTFIELDS => $body, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 8, CURLOPT_CONNECTTIMEOUT => 5,
                CURLOPT_FOLLOWLOCATION => false, CURLOPT_RESOLVE => ["$host:$port:$ip"], CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'User-Agent: DigiBilePay-Webhook/1', 'X-DBP-Event: ' . $r['event'], 'X-DBP-Delivery: ' . $r['id'],
                    'X-DBP-Timestamp: ' . $ts, 'X-DBP-Signature: sha256=' . hash_hmac('sha256', $ts . '.' . $body, $secret)],
            ]);
            curl_exec($ch);
            $err = curl_error($ch);
            $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            curl_close($ch);
            if ($http >= 200 && $http < 300) {
                return [true, $http, ''];
            }
            Http::log('webhook/' . $r['endpoint_id'], $err !== '' ? 'curl: ' . $err : 'http ' . $http);
            return [false, $http, $err !== '' ? 'خطای اتصال' : 'پاسخ ' . $http];
        } catch (\Throwable) {
            return [false, 0, 'خطای ارسال'];
        }
    }
}
