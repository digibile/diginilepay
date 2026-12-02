<?php
declare(strict_types=1);

namespace App\Services\Sms;

use App\Services\AiService;

/** وب‌سرویس دلخواه: POST JSON {"to","text"} به آدرس https تنظیم‌شده؛ توکن (اختیاری) با Bearer. هر پاسخ 2xx موفق است. */
final class CustomWebhookDriver extends HttpSmsDriver
{
    public function send(string $mobile, string $body): array
    {
        $url = $this->cfg('sms_custom_url');
        if ($url === '' || (!AiService::safeBase($url) && !(\App\Core\Env::get('APP_ENV') === 'local' && \App\Core\Env::get('SMS_TEST_BASE')))) {
            return self::fail('آدرس وب‌سرویس نامعتبر است (فقط https و میزبان عمومی).');
        }
        $h = ['Content-Type' => 'application/json'];
        if ($this->cfg('sms_custom_token') !== '') {
            $h['Authorization'] = 'Bearer ' . $this->cfg('sms_custom_token');
        }
        [$http, $j, $err] = $this->request($url, $h, (string) json_encode(['to' => self::mobile($mobile), 'text' => $body], JSON_UNESCAPED_UNICODE));
        return $http >= 200 && $http < 300 ? self::ok((string) ($j['id'] ?? '')) : self::fail($err !== '' ? '' : 'ارسال ناموفق (HTTP ' . $http . ')');
    }
}
