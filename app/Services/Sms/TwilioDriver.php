<?php
declare(strict_types=1);

namespace App\Services\Sms;

/** Twilio Programmable Messaging. API contract: Messages resource; real-account test required. */
final class TwilioDriver extends HttpSmsDriver
{
    public function send(string $mobile, string $body): array
    {
        $sid = $this->cfg('sms_twilio_account_sid');
        $token = $this->cfg('sms_twilio_auth_token');
        $keySid = $this->cfg('sms_twilio_api_key');
        $keySecret = $this->cfg('sms_twilio_api_secret');
        $from = $this->cfg('sms_twilio_sender');
        $service = $this->cfg('sms_twilio_messaging_service_sid');

        if ($sid === '' || (($token === '') && ($keySid === '' || $keySecret === '')) || ($from === '' && $service === '')) {
            return self::fail('شناسه حساب، اعتبارنامه و فرستنده یا Messaging Service توئیلیو کامل نیست.');
        }
        $authUser = $keySid !== '' && $keySecret !== '' ? $keySid : $sid;
        $authPass = $keySid !== '' && $keySecret !== '' ? $keySecret : $token;
        $params = ['To' => self::mobile($mobile, 'plus'), 'Body' => $body];
        if ($service !== '') {
            $params['MessagingServiceSid'] = $service;
        } else {
            $params['From'] = $from;
        }
        $url = 'https://api.twilio.com/2010-04-01/Accounts/' . rawurlencode($sid) . '/Messages.json';
        [$http, $j, $err] = $this->request($url, ['Content-Type' => 'application/x-www-form-urlencoded', 'Accept' => 'application/json'], http_build_query($params), $authUser . ':' . $authPass);
        if ($http >= 200 && $http < 300 && is_array($j) && !empty($j['sid'])) {
            return self::ok((string) $j['sid']);
        }
        $message = is_array($j) ? (string) ($j['message'] ?? $j['detail'] ?? '') : '';
        return self::fail($err !== '' ? '' : ($message !== '' ? 'Twilio: ' . $message : 'پاسخ ناموفق از Twilio (HTTP ' . $http . ').'));
    }
}
