<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** قاصدک — وب‌سرویس جدید (gateway.ghasedak.me). untested with real service. مستندات: https://api.ghasedak.me/doc */
final class GhasedakDriver extends HttpSmsDriver implements PatternSmsDriver
{
    public function sendPattern(string $mobile, string $template, array $vars): array
    {
        if ($e = $this->need('sms_ghasedak_key')) {
            return $e;
        }
        $inputs = [];
        foreach ($vars as $k => $v) {
            $inputs[] = ['param' => (string) $k, 'value' => (string) $v];
        }
        [$http, $j, $err] = $this->request('https://gateway.ghasedak.me/rest/api/v1/WebService/SendOtpSMS', ['ApiKey' => $this->cfg('sms_ghasedak_key'), 'Content-Type' => 'application/json'],
            (string) json_encode(['receptors' => [['mobile' => self::mobile($mobile), 'clientReferenceId' => 'otp' . time()]], 'templateName' => $template, 'inputs' => $inputs, 'isVoice' => false, 'udh' => false], JSON_UNESCAPED_UNICODE));
        if ($http === 200 && is_array($j) && ($j['isSuccess'] ?? false) === true) {
            return self::ok((string) ($j['data']['items'][0]['messageId'] ?? $j['data']['messageIds'][0] ?? ''));
        }
        return self::fail($err !== '' ? '' : (string) ($j['message'] ?? 'ارسال ناموفق'));
    }

    public function send(string $mobile, string $body): array
    {
        if ($e = $this->need('sms_ghasedak_key', 'sms_ghasedak_sender')) {
            return $e;
        }
        [$http, $j, $err] = $this->request('https://gateway.ghasedak.me/rest/api/v1/WebService/SendBulkSMS', ['ApiKey' => $this->cfg('sms_ghasedak_key'), 'Content-Type' => 'application/json'],
            (string) json_encode(['lineNumber' => $this->cfg('sms_ghasedak_sender'), 'messageText' => $body, 'receptors' => [self::mobile($mobile)]], JSON_UNESCAPED_UNICODE));
        if ($http === 200 && is_array($j) && ($j['isSuccess'] ?? false) === true) {
            return self::ok((string) ($j['data']['messageIds'][0] ?? ''));
        }
        return self::fail($err !== '' ? '' : (string) ($j['message'] ?? 'ارسال ناموفق'));
    }
}
