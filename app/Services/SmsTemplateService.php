<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Services\Sms\SmsProviderRegistry;

/**
 * قالب‌های سفارشی پیامک وابسته به سامانه‌ی پیامک: متغیرهای الگوی هر سامانه (مثل token در کاوه‌نگار) به متغیرهای سیستم نگاشت می‌شود
 * تا متن کمپین/پیامک دستی همیشه کامل جایگزین شود. جایگزینی: {متغیر الگو} ← مقدار منبع ({name} یا {company}).
 */
final class SmsTemplateService
{
    /** متغیرهای سیستم (کلید => عنوان فارسی). فقط name و company در کمپین گروهی مقدار می‌گیرند؛ بقیه برای پیامک‌های رویدادی/نمونه‌اند. */
    public const SOURCES = [
        'name' => 'نام مشتری', 'company' => 'نام شرکت', 'shop' => 'نام فروشگاه', 'seq' => 'شماره قسط', 'amount' => 'مبلغ قسط (ریال)',
        'remaining' => 'مبلغ مانده (ریال)', 'due' => 'تاریخ سررسید', 'pay_link' => 'لینک پرداخت', 'ref' => 'شماره پیگیری',
        'loan_amount' => 'مبلغ تسهیلات (ریال)', 'status' => 'وضعیت جدید', 'ticket' => 'شماره درخواست', 'support' => 'تلفن پشتیبانی',
    ];
    /** مقدار نمونه برای پیش‌نمایش */
    public const SAMPLE = [
        'name' => 'علی رضایی', 'company' => 'دیجی بایل پی', 'shop' => 'فروشگاه نمونه', 'seq' => '3', 'amount' => '8٬500٬000', 'remaining' => '25٬500٬000',
        'due' => '1405/08/20', 'pay_link' => 'https://example.ir/pay/AbC123', 'ref' => '123456', 'loan_amount' => '60٬000٬000', 'status' => 'تأیید شد',
        'ticket' => '12', 'support' => '02112345678',
    ];
    /** متغیرهایی که کمپین گروهی برای هر مخاطب می‌تواند پر کند */
    public const CAMPAIGN_VARS = ['name', 'company'];

    public const RESERVED = ['token', 'token2', 'token3', 'p1', 'p2', 'p3', 'body'];
    public const MAX_CUSTOM = 30;
    /** @var array<string,array{label:string,value:string}> متغیرهای دلخواه شرکتِ جاری (برای هر درخواست یک‌بار بارگذاری می‌شود) */
    private static array $custom = [];

    public static function load(int $cid): void
    {
        self::$custom = [];
        foreach (DB::all('SELECT var_key, label, value FROM sms_variables WHERE company_id = ? ORDER BY id', [$cid]) as $r) {
            self::$custom[(string) $r['var_key']] = ['label' => (string) $r['label'], 'value' => (string) $r['value']];
        }
    }

    /** @return array<string,string> همه‌ی متغیرها: سیستمی + دلخواه (کلید => عنوان) */
    public static function sources(): array
    {
        return self::SOURCES + array_map(static fn ($c) => $c['label'], self::$custom);
    }

    /** @return array<string,string> */
    public static function customValues(): array
    {
        return array_map(static fn ($c) => $c['value'], self::$custom);
    }

    /** @return array<string,string> مقدار نمونه‌ی همه‌ی متغیرها (دلخواه‌ها: مقدار واقعی) */
    public static function samples(): array
    {
        return self::customValues() + self::SAMPLE;
    }

    /** جایگزینی متغیرهای دلخواه (مقدار ثابت) در متن */
    public static function expand(string $text): string
    {
        foreach (self::$custom as $k => $c) {
            $text = str_replace('{' . $k . '}', $c['value'], $text);
        }
        return $text;
    }

    /** @return list<string> خطاهای اعتبارسنجی یک متغیر دلخواه جدید */
    public static function checkNew(int $cid, string $key, string $label, string $value): array
    {
        $e = [];
        if (!preg_match('/^[a-z][a-z0-9_]{1,19}$/', $key)) {
            $e[] = 'نام انگلیسی متغیر: حروف کوچک انگلیسی، عدد و _؛ با حرف شروع شود؛ ۲ تا ۲۰ نویسه.';
        } elseif (isset(self::SOURCES[$key]) || in_array($key, self::RESERVED, true)) {
            $e[] = 'نام «' . $key . '» رزرو است؛ نام دیگری بگذارید.';
        } elseif (DB::scalar('SELECT 1 FROM sms_variables WHERE company_id = ? AND var_key = ?', [$cid, $key])) {
            $e[] = 'متغیری با این نام قبلاً ساخته شده است.';
        }
        if ($label === '' || mb_strlen($label) > 40) {
            $e[] = 'عنوان فارسی الزامی است (حداکثر ۴۰ نویسه).';
        }
        if ($value === '' || mb_strlen($value) > 120) {
            $e[] = 'مقدار ثابت الزامی است (حداکثر ۱۲۰ نویسه).';
        }
        if ((int) DB::scalar('SELECT COUNT(*) FROM sms_variables WHERE company_id = ?', [$cid]) >= self::MAX_CUSTOM) {
            $e[] = 'حداکثر ' . self::MAX_CUSTOM . ' متغیر دلخواه مجاز است.';
        }
        return $e;
    }

    /** آیا متن (پس از نگاشت) فقط از متغیرهای قابل‌استفاده در کمپین گروهی استفاده می‌کند؟ */
    public static function campaignSafe(string $body, array $map): bool
    {
        preg_match_all('/\{(\w+)\}/', self::resolve($body, $map), $m);
        return !array_diff($m[1], array_merge(self::CAMPAIGN_VARS, array_keys(self::$custom)));
    }

    /** @return array{map: array<string,string>, errors: list<string>} ورودی فرم → نگاشت متغیر الگو → منبع */
    public static function readMap(array $in, string $provider): array
    {
        $info = SmsProviderRegistry::variables($provider);
        $map = [];
        $errors = [];
        if ($info['mode'] === 'fixed' || $info['mode'] === 'positional') {
            foreach ((array) ($in['vm'] ?? []) as $name => $src) {
                if (in_array($name, $info['vars'], true) && isset(self::sources()[$src])) {
                    $map[$name] = (string) $src;
                }
            }
        } elseif ($info['mode'] === 'free') {
            $names = (array) ($in['fv_name'] ?? []);
            $srcs = (array) ($in['fv_src'] ?? []);
            foreach ($names as $i => $n) {
                $n = trim((string) $n);
                if ($n === '') {
                    continue;
                }
                if (!preg_match('/^[A-Za-z][A-Za-z0-9_]{0,19}$/', $n)) {
                    $errors[] = 'نام متغیر «' . mb_substr($n, 0, 20) . '» نامعتبر است (حروف انگلیسی، عدد و _؛ حداکثر ۲۰ نویسه).';
                    continue;
                }
                if (in_array($n, array_keys(self::sources()), true) || in_array($n, self::RESERVED, true)) {
                    $errors[] = 'نام «' . $n . '» برای متغیر سیستم رزرو است؛ نام دیگری برای متغیر الگو بنویسید.';
                    continue;
                }
                $src = (string) ($srcs[$i] ?? '');
                if (isset(self::sources()[$src])) {
                    $map[$n] = $src;
                }
            }
        }
        return ['map' => $map, 'errors' => $errors];
    }

    /** @return list<string> خطاهای اعتبارسنجی متن نسبت به سامانه و نگاشت */
    public static function validate(string $provider, string $body, array $map): array
    {
        $errors = [];
        if (!isset(SmsProviderRegistry::selectable()[$provider])) {
            return ['سامانه‌ی پیامک را انتخاب کنید.'];
        }
        preg_match_all('/\{([^}]*)\}/', $body, $m);
        $allowed = array_merge(array_keys(self::sources()), array_keys($map));
        if ($bad = array_diff($m[1], $allowed)) {
            $errors[] = 'متغیر نامعتبر یا بدون نگاشت: {' . implode('} {', array_unique($bad)) . '} — مجاز برای این سامانه: {' . implode('} {', $allowed) . '}';
        }
        return $errors;
    }

    /** متن با متغیرهای الگو → متن با متغیرهای سیستم ({name}/{company}) برای کمپین و پیامک دستی */
    public static function resolve(string $body, array $map): string
    {
        foreach ($map as $var => $src) {
            $body = str_replace('{' . $var . '}', '{' . $src . '}', $body);
        }
        return $body;
    }

    public static function decodeMap(?string $json): array
    {
        $a = is_string($json) && $json !== '' ? json_decode($json, true) : null;
        return is_array($a) ? array_map('strval', $a) : [];
    }
}
