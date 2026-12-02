<?php
declare(strict_types=1);

namespace App\Services\Voice;

use App\Core\Env;
use App\Core\UserError;
use App\Services\Integrations;

/**
 * کلاینت کوچک REST برای Asterisk / Issabel / ElastiX (ARI) با basic auth.
 * untested with real service — مستندات رسمی: https://docs.asterisk.org/Latest_API/API_Documentation/Asterisk_REST_Interface/Channels_REST_API/
 *   POST   /channels/{id}/play?media=...            DELETE /channels/{id}?reason=normal
 *   POST   /channels/{id}/record?name=&format=...   POST   /channels/{id}/redirect?endpoint=...
 * فقط با سرور ساختگی محلی آزموده شده است. آدرس باید http(s) و بدون نام‌کاربری/رمز در URL باشد؛ بقیه‌ی اطلاعات ورود از تنظیمات می‌آید.
 * توجه: ARI معمولاً روی شبکه‌ی داخلی (حتی 127.0.0.1) است و باید با TLS یا شبکه‌ی خصوصی/تونل امن محافظت شود.
 */
final class AsteriskAri
{
    private string $base;

    public function __construct(private int $cid)
    {
        $this->base = rtrim(trim(Integrations::get('voice_ari_url', $cid)), '/');
        if (!self::validUrl($this->base)) {
            throw new UserError('آدرس ARI نامعتبر است (فقط http/https، بدون نام‌کاربری و رمز در آدرس).');
        }
    }

    public static function validUrl(string $url): bool
    {
        $p = parse_url($url);
        if (!is_array($p) || !in_array($p['scheme'] ?? '', ['http', 'https'], true) || empty($p['host']) || isset($p['user']) || isset($p['pass']) || isset($p['query']) || isset($p['fragment'])) {
            return false;
        }
        $host = (string) $p['host'];
        if (str_starts_with($host, '169.254.') || preg_match('/\s/', $host)) {
            return false;   // آدرس متادیتای ابری
        }
        return true;
    }

    /** @param array<string,scalar> $query @return array{0:int,1:string} */
    private function call(string $method, string $path, array $query = []): array
    {
        $user = Integrations::get('voice_ari_user', $this->cid);
        $pass = Integrations::get('voice_ari_pass', $this->cid);
        if ($user === '' || $pass === '') {
            throw new UserError('نام‌کاربری یا رمز ARI تنظیم نشده است.');
        }
        $url = $this->base . $path . ($query ? '?' . http_build_query($query, '', '&', PHP_QUERY_RFC3986) : '');
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
            CURLOPT_HTTPAUTH => CURLAUTH_BASIC, CURLOPT_USERPWD => $user . ':' . $pass,
            CURLOPT_POSTFIELDS => $method === 'POST' ? '' : null,
        ]);
        $res = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $errno = curl_errno($ch);
        curl_close($ch);
        if ($errno !== 0 || $http >= 400 || $http === 0) {
            VoiceService::log('ari', "$method http=$http curl=$errno");
            throw new UserError('ارتباط با Asterisk برقرار نشد یا درخواست رد شد.');
        }
        return [$http, is_string($res) ? $res : ''];
    }

    private static function id(string $channelId): string
    {
        if (!preg_match('/^[A-Za-z0-9._:\-]{1,100}$/', $channelId)) {
            throw new UserError('شناسه‌ی کانال نامعتبر است.');
        }
        return rawurlencode($channelId);
    }

    /** @param string $media مثل sound:hello-world یا recording:name */
    public function playback(string $channelId, string $media): void
    {
        $this->call('POST', '/channels/' . self::id($channelId) . '/play', ['media' => $media]);
    }

    public function record(string $channelId, string $name, string $format = 'wav', int $maxSeconds = 30, int $maxSilence = 3): void
    {
        if (!preg_match('/^[A-Za-z0-9_\-]{1,80}$/', $name) || !in_array($format, ['wav', 'ulaw', 'gsm', 'sln'], true)) {
            throw new UserError('نام یا قالب ضبط نامعتبر است.');
        }
        $this->call('POST', '/channels/' . self::id($channelId) . '/record', [
            'name' => $name, 'format' => $format, 'maxDurationSeconds' => max(1, $maxSeconds), 'maxSilenceSeconds' => max(0, $maxSilence), 'ifExists' => 'overwrite', 'beep' => 'true',
        ]);
    }

    public function hangup(string $channelId): void
    {
        $this->call('DELETE', '/channels/' . self::id($channelId), ['reason' => 'normal']);
    }

    /** @param string $endpoint مثل PJSIP/1001 */
    public function redirect(string $channelId, string $endpoint): void
    {
        if (!preg_match('#^[A-Za-z0-9_/\-+@.]{3,80}$#', $endpoint)) {
            throw new UserError('مقصد انتقال نامعتبر است.');
        }
        $this->call('POST', '/channels/' . self::id($channelId) . '/redirect', ['endpoint' => $endpoint]);
    }
}
