<?php
declare(strict_types=1);

/**
 * آزمون اتصال سرویس‌های بیرونی با کلیدهای .env (پس از نصب):
 *   php bin/integrations.php status           وضعیت پیکربندی (بدون تماس شبکه)
 *   php bin/integrations.php sms 09121234567  ارسال یک پیامک آزمایشی واقعی با درایور فعال
 *   php bin/integrations.php gateway          ایجاد یک درخواست پرداخت ۱٬۰۰۰ ریالی و چاپ آدرس درگاه (چیزی کسر نمی‌شود)
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Env;
use App\Services\Gateway\Gateways;
use App\Services\NotificationService;

$cmd = $argv[1] ?? 'status';
$mark = static fn (bool $b): string => $b ? '[ OK ] ' : '[FAIL] ';
switch ($cmd) {
    case 'status':
        $gw = Env::get('PAYMENT_GATEWAY', 'none');
        echo $mark(Gateways::active() !== null) . "درگاه پرداخت: $gw" . ($gw === 'zarinpal' ? (Env::get('ZARINPAL_SANDBOX') === '1' ? ' (sandbox)' : ' (واقعی)') : '') . "\n";
        $sms = Env::get('SMS_DRIVER', 'off');
        echo $mark(NotificationService::driver() !== null) . "پیامک: $sms\n";
        echo $mark(Env::get('APP_URL', '') !== '') . 'APP_URL (برای بازگشت از درگاه و لینک پرداخت): ' . (Env::get('APP_URL', '') ?: 'تنظیم نشده') . "\n";
        echo $mark(extension_loaded('curl')) . "افزونه‌ی curl\n";
        echo $mark(Env::get('APP_ENV') !== 'production' || $gw !== 'sandbox') . "sandbox داخلی در تولید فعال نیست\n";
        break;
    case 'sms':
        $mobile = $argv[2] ?? '';
        if (!preg_match('/^09\d{9}$/', $mobile)) {
            fwrite(STDERR, "شماره‌ی موبایل معتبر بدهید: php bin/integrations.php sms 09121234567\n");
            exit(2);
        }
        $d = NotificationService::driver();
        if (!$d) {
            fwrite(STDERR, "SMS_DRIVER خاموش است (off).\n");
            exit(1);
        }
        $r = $d->send($mobile, 'پیامک آزمایشی دیجی بایل پی');
        echo $r['ok'] ? "[ OK ] ارسال شد؛ شناسه: {$r['ref']}\n" : "[FAIL] {$r['error']}\n";
        exit($r['ok'] ? 0 : 1);
    case 'gateway':
        $g = Gateways::active();
        if (!$g) {
            fwrite(STDERR, "درگاه فعال نیست (PAYMENT_GATEWAY و ZARINPAL_MERCHANT_ID را بررسی کنید).\n");
            exit(1);
        }
        $base = rtrim((string) Env::get('APP_URL', 'http://localhost'), '/');
        try {
            $r = $g->request(['amount' => 1000, 'id' => 0], $base . '/pay/return?t=test', 'آزمون اتصال');
            echo "[ OK ] درگاه {$g->name()} پاسخ داد.\n  authority: {$r['authority']}\n  url: {$r['url']}\n";
        } catch (Throwable $e) {
            echo '[FAIL] ' . $e->getMessage() . "\n";
            $log = BASE_PATH . '/storage/logs/gateway.log';
            if (is_file($log)) {
                echo "  جزئیات (آخرین خط gateway.log): " . trim((string) array_slice(file($log), -1)[0]) . "\n";
            }
            exit(1);
        }
        break;
    default:
        fwrite(STDERR, "دستور ناشناخته. status | sms <موبایل> | gateway\n");
        exit(2);
}
