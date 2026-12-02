<?php
declare(strict_types=1);

namespace App\Services\Gateway;

use App\Services\Integrations;

/**
 * درگاه زرین‌پال (API نسخه‌ی 4). مبلغ به ریال ارسال می‌شود (currency=IRR).
 * توجه: این آداپتور در محیط توسعه با سرور واقعی تست نشده است؛ پیش از استقرار با مرچنت آزمایشی (sandbox) بررسی شود.
 */
final class ZarinpalGateway implements PaymentGateway
{
    public function __construct(private readonly int $cid = 0)
    {
    }

    public function name(): string
    {
        return 'zarinpal';
    }

    private function base(): string
    {
        return Integrations::get('zarinpal_sandbox', $this->cid) === '1' ? 'https://sandbox.zarinpal.com' : 'https://payment.zarinpal.com';
    }

    private function call(string $path, array $body): array
    {
        $ch = curl_init($this->base() . '/pg/v4/payment/' . $path);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_POST => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Accept: application/json'],
            CURLOPT_POSTFIELDS => json_encode($body + ['merchant_id' => Integrations::get('zarinpal_merchant_id', $this->cid)], JSON_UNESCAPED_UNICODE),
        ]);
        $res = curl_exec($ch);
        $err = curl_error($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        $j = is_string($res) ? json_decode($res, true) : null;
        if (!is_array($j) || ($j['data']['code'] ?? 0) === 0 || !empty($j['errors'])) {
            // برای عیب‌یابی اتصال؛ مرچنت‌کد هرگز ثبت نمی‌شود
            $detail = $err !== '' ? "curl: $err" : 'http ' . $http . ' ' . mb_substr(json_encode($j['errors'] ?? $res, JSON_UNESCAPED_UNICODE) ?: '', 0, 300);
            @file_put_contents(BASE_PATH . '/storage/logs/gateway.log', date('c') . " zarinpal/$path $detail\n", FILE_APPEND | LOCK_EX);
        }
        return is_array($j) ? $j : [];
    }

    public function request(array $req, string $callbackUrl, string $description): array
    {
        $j = $this->call('request.json', [
            'amount' => (int) $req['amount'], 'currency' => 'IRR', 'callback_url' => $callbackUrl, 'description' => $description,
        ]);
        $authority = $j['data']['authority'] ?? null;
        if (!is_string($authority) || ($j['data']['code'] ?? 0) !== 100) {
            throw new \RuntimeException('ارتباط با درگاه برقرار نشد.');
        }
        return ['authority' => $authority, 'url' => $this->base() . '/pg/StartPay/' . $authority];
    }

    public function verify(array $req, array $query): array
    {
        if (($query['Status'] ?? '') !== 'OK' || ($query['Authority'] ?? '') !== ($req['authority'] ?? null)) {
            return ['ok' => false, 'ref' => '', 'message' => 'پرداخت توسط مشتری لغو یا ناموفق بود.'];
        }
        $j = $this->call('verify.json', ['amount' => (int) $req['amount'], 'authority' => (string) $req['authority']]);
        $code = $j['data']['code'] ?? 0;
        if ($code === 100 || $code === 101) {
            return ['ok' => true, 'ref' => (string) ($j['data']['ref_id'] ?? ''), 'message' => ''];
        }
        // پاسخ خالی/نامعتبر یا خطای سرور (5xx) یعنی تأیید انجام نشد، نه اینکه پرداخت رد شده باشد
        $transient = $j === [] || !isset($j['data']['code']) && empty($j['errors']);
        return ['ok' => false, 'ref' => '', 'message' => 'تأیید پرداخت از درگاه ناموفق بود.', 'transient' => $transient];
    }
}
