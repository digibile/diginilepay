<?php
declare(strict_types=1);

namespace App\Services\Sms;

use App\Services\Integrations;

/**
 * ارسال ساده از طریق وب‌سرویس کاوه‌نگار (sms/send). توجه: با سرویس واقعی در محیط توسعه تست نشده است.
 * KAVENEGAR_API_KEY و در صورت نیاز SMS_SENDER را در .env بگذارید.
 */
final class KavenegarDriver implements PatternSmsDriver
{
    public function __construct(private readonly int $cid = 0)
    {
    }

    /** verify/lookup: متغیر اول token است (نام متغیر سفارشی: token2/token3 یا نام) — untested with real service. */
    public function sendPattern(string $mobile, string $template, array $vars): array
    {
        $key = Integrations::get('kavenegar_api_key', $this->cid);
        if ($key === '') {
            return ['ok' => false, 'ref' => '', 'error' => 'KAVENEGAR_API_KEY تنظیم نشده است.'];
        }
        $params = ['receptor' => $mobile, 'template' => $template];
        $i = 0;
        foreach ($vars as $k => $v) {
            $params[$i === 0 ? 'token' : 'token' . ($i + 1)] = $v;
            $i++;
        }
        $ch = curl_init('https://api.kavenegar.com/v1/' . rawurlencode($key) . '/verify/lookup.json');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($params), CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8]);
        $res = curl_exec($ch);
        curl_close($ch);
        $j = is_string($res) ? json_decode($res, true) : null;
        if (is_array($j) && ($j['return']['status'] ?? 0) === 200) {
            return ['ok' => true, 'ref' => (string) ($j['entries'][0]['messageid'] ?? ''), 'error' => ''];
        }
        return ['ok' => false, 'ref' => '', 'error' => mb_substr((string) ($j['return']['message'] ?? 'ارتباط با سرویس پیامک برقرار نشد (الگو را بررسی کنید).'), 0, 240)];
    }

    public function send(string $mobile, string $body): array
    {
        $key = Integrations::get('kavenegar_api_key', $this->cid);
        if ($key === '') {
            return ['ok' => false, 'ref' => '', 'error' => 'KAVENEGAR_API_KEY تنظیم نشده است.'];
        }
        $params = ['receptor' => $mobile, 'message' => $body];
        if (Integrations::get('sms_sender', $this->cid) !== '') {
            $params['sender'] = Integrations::get('sms_sender', $this->cid);
        }
        $ch = curl_init('https://api.kavenegar.com/v1/' . rawurlencode($key) . '/sms/send.json');
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($params), CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8]);
        $res = curl_exec($ch);
        curl_close($ch);
        $j = is_string($res) ? json_decode($res, true) : null;
        if (is_array($j) && ($j['return']['status'] ?? 0) === 200) {
            return ['ok' => true, 'ref' => (string) ($j['entries'][0]['messageid'] ?? ''), 'error' => ''];
        }
        return ['ok' => false, 'ref' => '', 'error' => mb_substr((string) ($j['return']['message'] ?? 'ارتباط با سرویس پیامک برقرار نشد.'), 0, 240)];
    }
}
