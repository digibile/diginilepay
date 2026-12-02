<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** sms.ir — API v1 ارسال گروهی. untested with real service. مستندات: https://app.sms.ir/developer */
final class SmsirDriver extends HttpSmsDriver implements PatternSmsDriver
{
    public function sendPattern(string $mobile, string $template, array $vars): array
    {
        if ($e = $this->need('sms_smsir_key')) {
            return $e;
        }
        $params = [];
        foreach ($vars as $k => $v) {
            $params[] = ['name' => (string) $k, 'value' => (string) $v];
        }
        [$http, $j, $err] = $this->request('https://api.sms.ir/v1/send/verify', ['X-API-KEY' => $this->cfg('sms_smsir_key'), 'Content-Type' => 'application/json', 'Accept' => 'application/json'],
            (string) json_encode(['mobile' => self::mobile($mobile), 'templateId' => (int) $template, 'parameters' => $params], JSON_UNESCAPED_UNICODE));
        if ($http === 200 && is_array($j) && (int) ($j['status'] ?? 0) === 1) {
            return self::ok((string) ($j['data']['messageId'] ?? ''));
        }
        return self::fail($err !== '' ? '' : (string) ($j['message'] ?? 'ارسال ناموفق'));
    }

    public function send(string $mobile, string $body): array
    {
        if ($e = $this->need('sms_smsir_key', 'sms_smsir_sender')) {
            return $e;
        }
        [$http, $j, $err] = $this->request('https://api.sms.ir/v1/send/bulk', ['X-API-KEY' => $this->cfg('sms_smsir_key'), 'Content-Type' => 'application/json', 'Accept' => 'application/json'],
            (string) json_encode(['lineNumber' => (int) $this->cfg('sms_smsir_sender'), 'messageText' => $body, 'mobiles' => [self::mobile($mobile)]], JSON_UNESCAPED_UNICODE));
        if ($http === 200 && is_array($j) && (int) ($j['status'] ?? 0) === 1) {
            return self::ok((string) ($j['data']['messageIds'][0] ?? $j['data']['packId'] ?? ''));
        }
        return self::fail($err !== '' ? '' : (string) ($j['message'] ?? 'ارسال ناموفق'));
    }
}
