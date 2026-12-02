<?php
declare(strict_types=1);

namespace App\Services\Gateway;

use App\Services\Integrations;

/**
 * درگاه زیبال (API v1). مبلغ به ریال. مرچنت «zibal» حالت آزمایشی خود زیبال است.
 * توجه: این آداپتور با سرور واقعی تست نشده؛ پیش از استقرار با مرچنت آزمایشی بررسی شود.
 */
final class ZibalGateway implements PaymentGateway
{
    public function __construct(private readonly int $cid = 0)
    {
    }

    public function name(): string
    {
        return 'zibal';
    }

    private function merchant(): string
    {
        return Integrations::get('zibal_sandbox', $this->cid) === '1' ? 'zibal' : Integrations::get('zibal_merchant', $this->cid);
    }

    public function request(array $req, string $callbackUrl, string $description): array
    {
        $r = Http::json('zibal/request', 'https://gateway.zibal.ir/v1/request', [
            'merchant' => $this->merchant(), 'amount' => (int) $req['amount'], 'callbackUrl' => $callbackUrl,
            'description' => $description, 'orderId' => 'PR' . (int) $req['id'],
        ]);
        $j = $r['json'];
        if (!$j || (int) ($j['result'] ?? 0) !== 100 || empty($j['trackId'])) {
            Http::log('zibal/request', $r['error'] !== '' ? 'curl: ' . $r['error'] : 'http ' . $r['http'] . ' result ' . (int) ($j['result'] ?? -1));
            throw new \RuntimeException('ارتباط با درگاه برقرار نشد.');
        }
        $track = (string) $j['trackId'];
        return ['authority' => $track, 'url' => 'https://gateway.zibal.ir/start/' . rawurlencode($track)];
    }

    public function verify(array $req, array $query): array
    {
        if ((string) ($query['success'] ?? '') !== '1' || (string) ($query['trackId'] ?? '') !== (string) $req['authority']) {
            return ['ok' => false, 'ref' => '', 'message' => 'پرداخت توسط مشتری لغو یا ناموفق بود.'];
        }
        $r = Http::json('zibal/verify', 'https://gateway.zibal.ir/v1/verify', ['merchant' => $this->merchant(), 'trackId' => (int) $req['authority']]);
        $j = $r['json'];
        $result = (int) ($j['result'] ?? -1);
        if ($j && in_array($result, [100, 201], true)) {
            // مبلغ تأییدشده باید با مبلغ درخواست یکی باشد
            if (isset($j['amount']) && (int) $j['amount'] !== (int) $req['amount']) {
                Http::log('zibal/verify', 'amount mismatch req=' . $req['id']);
                return ['ok' => false, 'ref' => '', 'message' => 'مبلغ تأییدشده با درخواست مطابقت ندارد.'];
            }
            return ['ok' => true, 'ref' => (string) ($j['refNumber'] ?? $req['authority']), 'message' => ''];
        }
        Http::log('zibal/verify', $r['error'] !== '' ? 'curl: ' . $r['error'] : 'http ' . $r['http'] . ' result ' . $result);
        return ['ok' => false, 'ref' => '', 'message' => 'تأیید پرداخت از درگاه ناموفق بود.', 'transient' => $j === null || $r['http'] >= 500];
    }
}
