<?php
declare(strict_types=1);

namespace App\Services\Sms;

use App\Services\AiService;

/** Infobip SMS API v3. Base URL is account-specific; real-account test required. */
final class InfobipDriver extends HttpSmsDriver
{
    public function send(string $mobile, string $body): array
    {
        $base = rtrim($this->cfg('sms_infobip_base_url'), '/');
        $key = $this->cfg('sms_infobip_api_key');
        $sender = $this->cfg('sms_infobip_sender');
        if ($base === '' || $key === '' || $sender === '' || !AiService::safeBase($base)) {
            return self::fail('آدرس پایه HTTPS معتبر، کلید API و فرستنده Infobip را وارد کنید.');
        }
        $payload = ['messages' => [[
            'sender' => $sender,
            'destinations' => [['to' => self::mobile($mobile, 'intl')]],
            'content' => ['text' => $body],
        ]]];
        [$http, $j, $err] = $this->request($base . '/sms/3/messages', ['Authorization' => 'App ' . $key, 'Content-Type' => 'application/json', 'Accept' => 'application/json'], (string) json_encode($payload, JSON_UNESCAPED_UNICODE));
        $item = is_array($j) ? ($j['messages'][0] ?? null) : null;
        $messageId = is_array($item) ? (string) ($item['messageId'] ?? '') : '';
        if ($http >= 200 && $http < 300 && $messageId !== '') {
            return self::ok($messageId);
        }
        $description = is_array($item) ? (string) ($item['status']['description'] ?? '') : '';
        return self::fail($err !== '' ? '' : ($description !== '' ? 'Infobip: ' . $description : 'پاسخ ناموفق از Infobip (HTTP ' . $http . ').'));
    }
}
