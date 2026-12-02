<?php
declare(strict_types=1);

namespace App\Services\Gateway;

use App\Services\Integrations;

/**
 * درگاه آی‌دی‌پی (API v1.1). مبلغ به ریال (حداقل 1٬000). بازگشت معمولاً POST است (مسیر /pay/return آن را می‌پذیرد).
 * توجه: این آداپتور با سرور واقعی تست نشده؛ پیش از استقرار در حالت sandbox بررسی شود.
 */
final class IdpayGateway implements PaymentGateway
{
    public function __construct(private readonly int $cid = 0)
    {
    }

    public function name(): string
    {
        return 'idpay';
    }

    private function headers(): array
    {
        $h = ['X-API-KEY: ' . Integrations::get('idpay_api_key', $this->cid)];
        if (Integrations::get('idpay_sandbox', $this->cid) === '1') {
            $h[] = 'X-SANDBOX: 1';
        }
        return $h;
    }

    public function request(array $req, string $callbackUrl, string $description): array
    {
        $r = Http::json('idpay/payment', 'https://api.idpay.ir/v1.1/payment', [
            'order_id' => 'PR' . (int) $req['id'], 'amount' => (int) $req['amount'], 'desc' => $description, 'callback' => $callbackUrl,
        ], $this->headers());
        $j = $r['json'];
        if (!$j || empty($j['id']) || empty($j['link']) || !preg_match('#^https://#', (string) $j['link'])) {
            Http::log('idpay/payment', $r['error'] !== '' ? 'curl: ' . $r['error'] : 'http ' . $r['http'] . ' code ' . (int) ($j['error_code'] ?? 0));
            throw new \RuntimeException('ارتباط با درگاه برقرار نشد.');
        }
        return ['authority' => (string) $j['id'], 'url' => (string) $j['link']];
    }

    public function verify(array $req, array $query): array
    {
        // status=10 یعنی پرداخت انجام شده و منتظر تأیید است
        if ((string) ($query['status'] ?? '') !== '10' || (string) ($query['id'] ?? '') !== (string) $req['authority']) {
            return ['ok' => false, 'ref' => '', 'message' => 'پرداخت توسط مشتری لغو یا ناموفق بود.'];
        }
        $r = Http::json('idpay/verify', 'https://api.idpay.ir/v1.1/payment/verify', ['id' => (string) $req['authority'], 'order_id' => 'PR' . (int) $req['id']], $this->headers());
        $j = $r['json'];
        $st = (int) ($j['status'] ?? 0);
        if ($j && in_array($st, [100, 101], true)) {
            if (isset($j['amount']) && (int) $j['amount'] !== (int) $req['amount']) {
                Http::log('idpay/verify', 'amount mismatch req=' . $req['id']);
                return ['ok' => false, 'ref' => '', 'message' => 'مبلغ تأییدشده با درخواست مطابقت ندارد.'];
            }
            return ['ok' => true, 'ref' => (string) ($j['track_id'] ?? $req['authority']), 'message' => ''];
        }
        Http::log('idpay/verify', $r['error'] !== '' ? 'curl: ' . $r['error'] : 'http ' . $r['http'] . ' status ' . $st . ' code ' . (int) ($j['error_code'] ?? 0));
        return ['ok' => false, 'ref' => '', 'message' => 'تأیید پرداخت از درگاه ناموفق بود.', 'transient' => $j === null || $r['http'] >= 500];
    }
}
