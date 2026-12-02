<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** مگفا — REST v2 با Basic Auth (نام‌کاربری «user/domain»). untested with real service. مستندات: پنل/سند وب‌سرویس مگفا (sms.magfa.com/api/http/sms/v2) */
final class MagfaDriver extends HttpSmsDriver
{
    public function send(string $mobile, string $body): array
    {
        if ($e = $this->need('sms_magfa_user', 'sms_magfa_pass', 'sms_magfa_domain', 'sms_magfa_sender')) {
            return $e;
        }
        [$http, $j, $err] = $this->request('https://sms.magfa.com/api/http/sms/v2/send', ['Content-Type' => 'application/json'],
            (string) json_encode(['senders' => [$this->cfg('sms_magfa_sender')], 'recipients' => [self::mobile($mobile)], 'messages' => [$body]], JSON_UNESCAPED_UNICODE),
            $this->cfg('sms_magfa_user') . '/' . $this->cfg('sms_magfa_domain') . ':' . $this->cfg('sms_magfa_pass'));
        if ($http === 200 && is_array($j) && (int) ($j['status'] ?? -1) === 0) {
            return self::ok((string) ($j['messages'][0]['id'] ?? ''));
        }
        return self::fail($err !== '' ? '' : 'ارسال ناموفق (کد ' . (string) ($j['status'] ?? $http) . ')');
    }
}
