<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** Plivo Messaging API. Real-account test required. */
final class PlivoDriver extends HttpSmsDriver
{
    public function send(string $mobile, string $body): array
    {
        $authId = $this->cfg('sms_plivo_auth_id');
        $authToken = $this->cfg('sms_plivo_auth_token');
        $sender = $this->cfg('sms_plivo_sender');
        if ($authId === '' || $authToken === '' || $sender === '') {
            return self::fail('Auth ID، Auth Token و شناسه فرستنده Plivo الزامی است.');
        }
        $url = 'https://api.plivo.com/v1/Account/' . rawurlencode($authId) . '/Message/';
        $payload = ['src' => $sender, 'dst' => self::mobile($mobile, 'plus'), 'text' => $body];
        [$http, $j, $err] = $this->request($url, ['Content-Type' => 'application/json', 'Accept' => 'application/json'], (string) json_encode($payload, JSON_UNESCAPED_UNICODE), $authId . ':' . $authToken);
        $ids = is_array($j) ? ($j['message_uuid'] ?? []) : [];
        $ref = is_array($ids) ? (string) ($ids[0] ?? '') : (string) $ids;
        if ($http >= 200 && $http < 300 && $ref !== '') {
            return self::ok($ref);
        }
        $message = is_array($j) ? (string) ($j['error'] ?? '') : '';
        return self::fail($err !== '' ? '' : ($message !== '' ? 'Plivo: ' . $message : 'پاسخ ناموفق از Plivo (HTTP ' . $http . ').'));
    }
}
