<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** آی‌پی‌پنل (فراز اس‌ام‌اس) — API نسخه‌ی edge. untested with real service. مستندات: https://ippanelcom.github.io/Edge-Document/ */
final class IppanelDriver extends HttpSmsDriver implements PatternSmsDriver
{
    public function sendPattern(string $mobile, string $template, array $vars): array
    {
        if ($e = $this->need('sms_ippanel_key', 'sms_ippanel_sender')) {
            return $e;
        }
        [$http, $j, $err] = $this->request('https://edge.ippanel.com/v1/api/send', ['Authorization' => $this->cfg('sms_ippanel_key'), 'Content-Type' => 'application/json'],
            (string) json_encode(['sending_type' => 'pattern', 'from_number' => $this->cfg('sms_ippanel_sender'), 'code' => $template, 'recipients' => [self::mobile($mobile, 'plus')], 'params' => (object) $vars], JSON_UNESCAPED_UNICODE));
        if ($http >= 200 && $http < 300 && is_array($j) && (($j['meta']['status'] ?? true) === true)) {
            return self::ok((string) ($j['data']['message_outbox_ids'][0] ?? $j['data'][0] ?? ''));
        }
        return self::fail($err !== '' ? '' : (string) ($j['meta']['message'] ?? 'ارسال ناموفق'));
    }

    public function send(string $mobile, string $body): array
    {
        if ($e = $this->need('sms_ippanel_key', 'sms_ippanel_sender')) {
            return $e;
        }
        [$http, $j, $err] = $this->request('https://edge.ippanel.com/v1/api/send', ['Authorization' => $this->cfg('sms_ippanel_key'), 'Content-Type' => 'application/json'],
            (string) json_encode(['sending_type' => 'webservice', 'from_number' => $this->cfg('sms_ippanel_sender'), 'message' => $body, 'params' => ['recipients' => [self::mobile($mobile, 'plus')]]], JSON_UNESCAPED_UNICODE));
        if ($http >= 200 && $http < 300 && is_array($j) && (($j['meta']['status'] ?? true) === true)) {
            return self::ok((string) ($j['data']['message_outbox_ids'][0] ?? $j['data'][0] ?? ''));
        }
        return self::fail($err !== '' ? '' : (string) ($j['meta']['message'] ?? 'ارسال ناموفق'));
    }
}
