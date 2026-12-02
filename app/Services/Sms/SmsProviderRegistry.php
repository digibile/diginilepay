<?php
declare(strict_types=1);

namespace App\Services\Sms;

/**
 * فهرست سرویس‌دهنده‌ها و توانایی‌های «واقعی» هرکدام. وضعیت صادقانه:
 *  implemented = درایور نوشته شده (ولی همه «تست‌نشده با سرویس واقعی»)، planned = فقط در فهرست هدف توسعه.
 * افزودن سرویس‌دهنده‌ی تازه = نوشتن یک کلاس درایور و یک ردیف اینجا؛ هسته (SmsManager) تغییر نمی‌کند.
 */
final class SmsProviderRegistry
{
    /** @return array<string, array{label:string, region:string, status:string, caps:list<string>, class:?string}> */
    public static function all(): array
    {
        $std = ['send'];
        return [
            'kavenegar' => ['label' => 'کاوه‌نگار', 'region' => 'IR', 'status' => 'implemented', 'caps' => [...$std, 'pattern'], 'class' => KavenegarDriver::class],
            'ippanel' => ['label' => 'آی‌پی‌پنل / فراز اس‌ام‌اس', 'region' => 'IR', 'status' => 'implemented', 'caps' => [...$std, 'pattern'], 'class' => IppanelDriver::class],
            'smsir' => ['label' => 'sms.ir', 'region' => 'IR', 'status' => 'implemented', 'caps' => [...$std, 'pattern'], 'class' => SmsirDriver::class],
            'melipayamak' => ['label' => 'ملی‌پیامک', 'region' => 'IR', 'status' => 'implemented', 'caps' => [...$std, 'pattern'], 'class' => MelipayamakDriver::class],
            'ghasedak' => ['label' => 'قاصدک', 'region' => 'IR', 'status' => 'implemented', 'caps' => [...$std, 'pattern'], 'class' => GhasedakDriver::class],
            'payamito' => ['label' => 'پیامیتو', 'region' => 'IR', 'status' => 'implemented', 'caps' => [...$std, 'pattern'], 'class' => PayamitoDriver::class],
            'magfa' => ['label' => 'مگفا', 'region' => 'IR', 'status' => 'implemented', 'caps' => $std, 'class' => MagfaDriver::class],
            'custom' => ['label' => 'وب‌سرویس دلخواه', 'region' => '—', 'status' => 'implemented', 'caps' => $std, 'class' => CustomWebhookDriver::class],
            'log' => ['label' => 'ثبت در فایل (آزمایشی)', 'region' => 'dev', 'status' => 'implemented', 'caps' => $std, 'class' => LogSmsDriver::class],
            'parsgreen' => ['label' => 'پارس‌گرین', 'region' => 'IR', 'status' => 'planned', 'caps' => [], 'class' => null],
            'payamresan' => ['label' => 'پیام‌رسان', 'region' => 'IR', 'status' => 'planned', 'caps' => [], 'class' => null],
            'twilio' => ['label' => 'Twilio', 'region' => 'intl', 'status' => 'implemented', 'caps' => $std, 'class' => TwilioDriver::class],
            'vonage' => ['label' => 'Vonage', 'region' => 'intl', 'status' => 'implemented', 'caps' => $std, 'class' => VonageDriver::class],
            'infobip' => ['label' => 'Infobip', 'region' => 'intl', 'status' => 'implemented', 'caps' => $std, 'class' => InfobipDriver::class],
            'plivo' => ['label' => 'Plivo', 'region' => 'intl', 'status' => 'implemented', 'caps' => $std, 'class' => PlivoDriver::class],
            'sinch' => ['label' => 'Sinch', 'region' => 'intl', 'status' => 'planned', 'caps' => [], 'class' => null],
            'telnyx' => ['label' => 'Telnyx', 'region' => 'intl', 'status' => 'planned', 'caps' => [], 'class' => null],
            'bird' => ['label' => 'Bird (MessageBird)', 'region' => 'intl', 'status' => 'planned', 'caps' => [], 'class' => null],
            'aws_sns' => ['label' => 'Amazon SNS', 'region' => 'intl', 'status' => 'planned', 'caps' => [], 'class' => null],
            'clicksend' => ['label' => 'ClickSend', 'region' => 'intl', 'status' => 'planned', 'caps' => [], 'class' => null],
            'bulksms' => ['label' => 'BulkSMS', 'region' => 'intl', 'status' => 'planned', 'caps' => [], 'class' => null],
            'smsto' => ['label' => 'SMS.to', 'region' => 'intl', 'status' => 'planned', 'caps' => [], 'class' => null],
        ];
    }

    /**
     * متغیرهای الگو (پترن) هر سرویس‌دهنده. mode: fixed = نام‌های ثابت، positional = شماره‌ای (به ترتیب)، free = نام را خودتان در پنل تعریف می‌کنید، none = الگو ندارد.
     * نام‌ها از رفتار درایورهای همین پروژه استخراج شده (تست‌نشده با سرویس واقعی)؛ با پنل خود تطبیق دهید.
     * @return array{mode:string, vars:list<string>, hint:string}
     */
    public static function variables(string $code): array
    {
        return match ($code) {
            'kavenegar' => ['mode' => 'fixed', 'vars' => ['token', 'token2', 'token3'], 'hint' => 'متغیرهای الگوی کاوه‌نگار: token، token2 و token3 (به ترتیب %token% و …).'],
            'melipayamak', 'payamito' => ['mode' => 'positional', 'vars' => ['p1', 'p2', 'p3'], 'hint' => 'در این سرویس مقدارها به ترتیب جایگزین {0}، {1} و {2} الگو می‌شوند؛ p1 = اولی.'],
            'ippanel', 'smsir', 'ghasedak' => ['mode' => 'free', 'vars' => [], 'hint' => 'نام متغیرها را خودتان هنگام ساخت الگو در پنل سرویس‌دهنده تعریف کرده‌اید؛ همان نام را بنویسید (حروف انگلیسی و عدد).'],
            default => ['mode' => 'none', 'vars' => [], 'hint' => 'این سرویس الگوی پترنی ندارد؛ فقط {name} و {company} در متن قابل استفاده است.'],
        };
    }

    /** سرویس‌دهنده‌هایی که برای انتخاب در قالب مجازند (درایور پیاده‌سازی‌شده، بدون log) */
    public static function selectable(): array
    {
        $o = [];
        foreach (self::all() as $c => $p) {
            if ($p['status'] === 'implemented' && !in_array($c, ['log'], true)) {
                $o[$c] = $p['label'];
            }
        }
        return $o;
    }

    /** کد سرویس‌دهنده‌ی یک درایور (برای ثبت در گزارش) */
    public static function codeOf(SmsDriver $d): string
    {
        foreach (self::all() as $code => $p) {
            if ($p['class'] !== null && $d instanceof $p['class']) {
                return $code;
            }
        }
        return 'unknown';
    }

    public static function supports(SmsDriver $d, string $cap): bool
    {
        return $cap === 'pattern' ? $d instanceof PatternSmsDriver : $cap === 'send';
    }
}
