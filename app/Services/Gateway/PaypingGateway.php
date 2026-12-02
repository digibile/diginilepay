<?php
declare(strict_types=1);

namespace App\Services\Gateway;

use App\Services\Integrations;

/**
 * درگاه پی‌پینگ (v2): POST /v2/pay با Bearer، هدایت به /v2/pay/gotoipg/{code}، تأیید با /v2/pay/verify (refId + amount).
 * هشدار: با سرور واقعی پی‌پینگ آزمون نشده. واحد مبلغ پیش‌فرض «toman» است (payping_unit؛ rial هم ممکن)؛ پیش از استقرار با
 * مستندات رسمی و یک پرداخت آزمایشی کوچک تأیید شود. شناسه‌ی پیگیری ما (clientRefId) به‌عنوان authority ذخیره می‌شود.
 */
final class PaypingGateway implements PaymentGateway
{
    private const BASE = 'https://api.payping.ir';

    public function __construct(private readonly int $cid = 0)
    {
    }

    public function name(): string
    {
        return 'payping';
    }

    private function headers(): array
    {
        return ['Authorization: Bearer ' . Integrations::get('payping_token', $this->cid)];
    }

    private function out(int $rial): int
    {
        return strtolower(trim(Integrations::get('payping_unit', $this->cid))) === 'rial' ? $rial : intdiv($rial, 10);
    }

    public function request(array $req, string $callbackUrl, string $description): array
    {
        $ref = 'PR' . (int) $req['id'] . '-' . bin2hex(random_bytes(4));
        $r = Http::json('payping/pay', self::BASE . '/v2/pay', [
            'amount' => $this->out((int) $req['amount']), 'returnUrl' => $callbackUrl, 'clientRefId' => $ref,
            'description' => mb_substr($description, 0, 200), 'payerName' => 'مشتری',
        ], $this->headers());
        $j = $r['json'];
        if (!$j || empty($j['code']) || !preg_match('/^[A-Za-z0-9_\-]{3,100}$/', (string) $j['code'])) {
            Http::log('payping/pay', $r['error'] !== '' ? 'curl: ' . $r['error'] : 'http ' . $r['http']);
            throw new \RuntimeException('ارتباط با درگاه برقرار نشد.');
        }
        return ['authority' => $ref, 'url' => self::BASE . '/v2/pay/gotoipg/' . rawurlencode((string) $j['code'])];
    }

    public function verify(array $req, array $query): array
    {
        $refId = (string) ($query['refid'] ?? '');
        if ($refId === '' || !preg_match('/^[0-9A-Za-z_\-]{3,100}$/', $refId) || (string) ($query['clientrefid'] ?? '') !== (string) $req['authority']) {
            return ['ok' => false, 'ref' => '', 'message' => 'پرداخت توسط مشتری لغو یا ناموفق بود.'];
        }
        $amount = $this->out((int) $req['amount']);
        $r = Http::json('payping/verify', self::BASE . '/v2/pay/verify', ['refId' => $refId, 'amount' => $amount], $this->headers());
        $j = $r['json'];
        if ($j && $r['http'] === 200) {
            if (!isset($j['amount']) || (int) $j['amount'] !== $amount) {
                Http::log('payping/verify', 'amount mismatch/missing req=' . $req['id']);
                return ['ok' => false, 'ref' => '', 'message' => 'مبلغ تأییدشده با درخواست مطابقت ندارد.'];
            }
            return ['ok' => true, 'ref' => $refId, 'message' => ''];
        }
        Http::log('payping/verify', $r['error'] !== '' ? 'curl: ' . $r['error'] : 'http ' . $r['http']);
        return ['ok' => false, 'ref' => '', 'message' => 'تأیید پرداخت از درگاه ناموفق بود.', 'transient' => $r['http'] >= 500 || $r['http'] === 0];
    }
}
