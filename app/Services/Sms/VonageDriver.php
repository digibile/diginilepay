<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** Vonage SMS API (legacy SMS endpoint). Real-account test required. */
final class VonageDriver extends HttpSmsDriver
{
    public function send(string $mobile, string $body): array
    {
        $key = $this->cfg('sms_vonage_api_key');
        $secret = $this->cfg('sms_vonage_api_secret');
        $sender = $this->cfg('sms_vonage_sender');
        if ($key === '' || $secret === '' || $sender === '') {
            return self::fail('کلید، رمز API و شناسه فرستنده Vonage الزامی است.');
        }
        $params = ['from' => $sender, 'to' => self::mobile($mobile, 'intl'), 'text' => $body];
        [$http, $j, $err] = $this->request('https://rest.nexmo.com/sms/json', ['Content-Type' => 'application/x-www-form-urlencoded', 'Accept' => 'application/json'], http_build_query($params), $key . ':' . $secret);
        $item = is_array($j) ? ($j['messages'][0] ?? null) : null;
        if ($http >= 200 && $http < 300 && is_array($item) && (string) ($item['status'] ?? '') === '0') {
            return self::ok((string) ($item['message-id'] ?? ''));
        }
        $message = is_array($item) ? (string) ($item['error-text'] ?? '') : '';
        return self::fail($err !== '' ? '' : ($message !== '' ? 'Vonage: ' . $message : 'پاسخ ناموفق از Vonage (HTTP ' . $http . ').'));
    }
}
