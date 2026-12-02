<?php
declare(strict_types=1);

namespace App\Services\Gateway;

use App\Services\Integrations;

/**
 * درگاه وندار (IPG v3): POST /api/v3/send و /api/v3/verify با api_key در بدنه، هدایت به /v3/{token}.
 * هشدار: با سرور واقعی وندار آزمون نشده؛ واحد مبلغ با «vandar_unit» (rial پیش‌فرض یا toman) قابل تغییر است و پیش از استقرار
 * باید با مستندات رسمی و یک پرداخت آزمایشی کوچک تأیید شود. مبلغ تأییدشده‌ی وندار همیشه با مبلغ درخواست مقایسه می‌شود.
 */
final class VandarGateway implements PaymentGateway
{
    private const BASE = 'https://ipg.vandar.io';

    public function __construct(private readonly int $cid = 0)
    {
    }

    public function name(): string
    {
        return 'vandar';
    }

    private function key(): string
    {
        return Integrations::get('vandar_api_key', $this->cid);
    }

    /** ریال ← واحد سرویس */
    private function out(int $rial): int
    {
        return strtolower(trim(Integrations::get('vandar_unit', $this->cid))) === 'toman' ? intdiv($rial, 10) : $rial;
    }

    public function request(array $req, string $callbackUrl, string $description): array
    {
        $r = Http::json('vandar/send', self::BASE . '/api/v3/send', [
            'api_key' => $this->key(), 'amount' => $this->out((int) $req['amount']), 'callback_url' => $callbackUrl,
            'factorNumber' => 'PR' . (int) $req['id'], 'description' => mb_substr($description, 0, 200),
        ]);
        $j = $r['json'];
        if (!$j || (int) ($j['status'] ?? 0) !== 1 || empty($j['token']) || !preg_match('/^[A-Za-z0-9._\-]{6,200}$/', (string) $j['token'])) {
            Http::log('vandar/send', $r['error'] !== '' ? 'curl: ' . $r['error'] : 'http ' . $r['http'] . ' status ' . (int) ($j['status'] ?? -1));
            throw new \RuntimeException('ارتباط با درگاه برقرار نشد.');
        }
        $t = (string) $j['token'];
        return ['authority' => $t, 'url' => self::BASE . '/v3/' . rawurlencode($t)];
    }

    public function verify(array $req, array $query): array
    {
        if ((string) ($query['payment_status'] ?? '') !== 'OK' || (string) ($query['token'] ?? '') !== (string) $req['authority']) {
            return ['ok' => false, 'ref' => '', 'message' => 'پرداخت توسط مشتری لغو یا ناموفق بود.'];
        }
        $r = Http::json('vandar/verify', self::BASE . '/api/v3/verify', ['api_key' => $this->key(), 'token' => (string) $req['authority']]);
        $j = $r['json'];
        if ($j && (int) ($j['status'] ?? 0) === 1) {
            // مبلغ تأییدشده باید حتماً برگردد و با درخواست یکی باشد (در غیر این صورت تأیید نمی‌شود)
            if (!isset($j['amount']) || (int) $j['amount'] !== $this->out((int) $req['amount'])) {
                Http::log('vandar/verify', 'amount mismatch/missing req=' . $req['id']);
                return ['ok' => false, 'ref' => '', 'message' => 'مبلغ تأییدشده با درخواست مطابقت ندارد.'];
            }
            return ['ok' => true, 'ref' => (string) ($j['transId'] ?? $req['authority']), 'message' => ''];
        }
        Http::log('vandar/verify', $r['error'] !== '' ? 'curl: ' . $r['error'] : 'http ' . $r['http'] . ' status ' . (int) ($j['status'] ?? -1));
        return ['ok' => false, 'ref' => '', 'message' => 'تأیید پرداخت از درگاه ناموفق بود.', 'transient' => $j === null || $r['http'] >= 500];
    }
}
