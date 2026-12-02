<?php
declare(strict_types=1);

namespace App\Services\Gateway;

use App\Core\Env;
use App\Core\Database as DB;
use App\Services\GatewayAccountService;
use App\Services\Integrations;

final class Gateways
{
    /** درگاه فعال طبق PAYMENT_GATEWAY (none | sandbox | zarinpal)؛ null یعنی پرداخت آنلاین غیرفعال است. */
    public static function active(?int $cid = null): ?PaymentGateway
    {
        $cid ??= Integrations::companyId();
        return match (Integrations::get('payment_gateway', $cid)) {
            'sandbox' => Env::get('APP_ENV') === 'local' ? new SandboxGateway() : null,
            'zarinpal' => (Integrations::get('zarinpal_merchant_id', $cid) !== '') ? new ZarinpalGateway($cid) : null,
            'zibal' => (Integrations::get('zibal_merchant', $cid) !== '' || Integrations::get('zibal_sandbox', $cid) === '1') ? new ZibalGateway($cid) : null,
            'idpay' => (Integrations::get('idpay_api_key', $cid) !== '') ? new IdpayGateway($cid) : null,
            default => null,
        };
    }


    /** درایور یک درگاه پیاده‌شده؛ null اگر درایور ندارد یا در این محیط مجاز نیست. */
    public static function driverFor(string $provider, int $cid): ?PaymentGateway
    {
        return match ($provider) {
            'zarinpal' => new ZarinpalGateway($cid),
            'zibal' => new ZibalGateway($cid),
            'idpay' => new IdpayGateway($cid),
            'vandar' => new VandarGateway($cid),
            'payping' => new PaypingGateway($cid),
            'sandbox' => Env::get('APP_ENV') === 'local' ? new SandboxGateway() : null,
            default => null,
        };
    }

    /** حساب‌های فعالی که واقعاً می‌توانند پرداخت بگیرند (درایور دارند)، به ترتیب پیش‌فرض/اولویت. */
    public static function usable(int $cid): array
    {
        $out = [];
        foreach (GatewayAccountService::list($cid) as $a) {
            if ((int) $a['is_active'] === 1 && self::driverFor((string) $a['provider'], $cid) !== null) {
                $out[] = $a;
            }
        }
        return $out;
    }

    /**
     * درگاه یک پرداخت: با شناسه‌ی حساب (حتی غیرفعال‌شده؛ برای تأیید پرداخت‌های در جریان)، یا حساب پیش‌فرض، یا تنظیم قدیمی PAYMENT_GATEWAY.
     * @return array{gw: PaymentGateway, acct: ?array, ov: array<string,string>}|null
     */
    public static function resolve(int $cid, ?int $accountId = null): ?array
    {
        if ($accountId) {
            $a = GatewayAccountService::find($cid, $accountId);
            $gw = $a ? self::driverFor((string) $a['provider'], $cid) : null;
            return $a && $gw ? ['gw' => $gw, 'acct' => $a, 'ov' => GatewayAccountService::overrides($cid, $a)] : null;
        }
        $u = self::usable($cid);
        if ($u) {
            $a = $u[0];
            return ['gw' => self::driverFor((string) $a['provider'], $cid), 'acct' => $a, 'ov' => GatewayAccountService::overrides($cid, $a)];
        }
        $legacy = self::active($cid);
        return $legacy ? ['gw' => $legacy, 'acct' => null, 'ov' => []] : null;
    }

    /** اجرای $fn(PaymentGateway) با کلیدهای همان حساب (جایگزین موقت؛ تنظیمات ذخیره‌شده تغییر نمی‌کند). */
    public static function run(int $cid, array $res, callable $fn): mixed
    {
        return $res['ov'] === [] ? $fn($res['gw']) : Integrations::withOverrides($cid, $res['ov'], static fn () => $fn($res['gw']));
    }

    /** آیا پرداخت آنلاین (حساب جدید یا تنظیم قدیمی) فعال است؟ */
    public static function available(int $cid): bool
    {
        return self::usable($cid) !== [] || self::active($cid) !== null;
    }

    /** شناسه‌ی تلاش پرداخت در بازگشت از درگاه (برای تشخیص بازگشت از تلاش قبلی). */
    public static function callbackId(?string $gateway, array $query): string
    {
        return (string) match ($gateway) {
            'zarinpal', 'sandbox' => $query['Authority'] ?? '',
            'zibal' => $query['trackId'] ?? '',
            'idpay' => $query['id'] ?? '',
            'vandar' => $query['token'] ?? '',
            'payping' => $query['clientrefid'] ?? '',
            default => '',
        };
    }
}
