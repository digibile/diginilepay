<?php
declare(strict_types=1);

namespace App\Services\Gateway;

/**
 * فهرست درگاه‌های پرداخت و بانک‌ها (برای لوگو).
 * status: implemented = درایور نوشته شده (با سرویس واقعی آزمون نشده)، catalog = فقط تعریف و ذخیره‌ی کلیدها؛ تا نوشتن درایور نمی‌تواند پرداخت بگیرد.
 * فیلدها طبق الگوی رایج هر درگاه است و هنگام نوشتن درایور با مستندات رسمی تطبیق داده می‌شود.
 * قالب فیلد: کلید => [برچسب، محرمانه؟]
 */
final class GatewayCatalog
{
    public const GROUPS = ['aggregator' => 'واسط پرداخت ایرانی', 'bank' => 'درگاه بانکی / PSP', 'wallet' => 'کیف پول و خرید اقساطی', 'foreign' => 'بین‌المللی', 'crypto' => 'رمزارز'];

    /** رنگ و نشان متنی بانک‌ها برای لوگوی پیش‌فرض؛ لوگوی رسمی را می‌توانید آپلود کنید */
    public const BANKS = [
        'melli' => ['ملی', '#0b6e4f', 'مل'], 'mellat' => ['ملت', '#c8102e', 'مت'], 'saman' => ['سامان', '#0072bc', 'سا'], 'parsian' => ['پارسیان', '#8b1a1a', 'پا'],
        'pasargad' => ['پاسارگاد', '#f2a900', 'پس'], 'eghtesad' => ['اقتصاد نوین', '#6a1b9a', 'اق'], 'saderat' => ['صادرات', '#1c3f94', 'صا'], 'tejarat' => ['تجارت', '#1f4e8c', 'تج'],
        'sepah' => ['سپه', '#f58220', 'سپ'], 'refah' => ['رفاه کارگران', '#00843d', 'رف'], 'keshavarzi' => ['کشاورزی', '#5b8c2a', 'کش'], 'maskan' => ['مسکن', '#e87722', 'مس'],
        'post' => ['پست بانک', '#00a651', 'پب'], 'tosee_saderat' => ['توسعه صادرات', '#00539f', 'تص'], 'tosee_taavon' => ['توسعه تعاون', '#2e7d32', 'تع'], 'sanat_madan' => ['صنعت و معدن', '#7b1fa2', 'صم'],
        'karafarin' => ['کارآفرین', '#e1251b', 'کا'], 'sina' => ['سینا', '#0097a7', 'سن'], 'sarmayeh' => ['سرمایه', '#004d99', 'سر'], 'shahr' => ['شهر', '#d71920', 'شه'],
        'day' => ['دی', '#0f9d58', 'دی'], 'ayandeh' => ['آینده', '#c2185b', 'آی'], 'gardeshgari' => ['گردشگری', '#00a3e0', 'گر'], 'iran_zamin' => ['ایران زمین', '#e65100', 'ای'],
        'ghavamin' => ['قوامین', '#455a64', 'قو'], 'hekmat' => ['حکمت ایرانیان', '#5d4037', 'حک'], 'mehr_iran' => ['مهر ایران', '#2e7d32', 'مه'], 'resalat' => ['رسالت', '#3949ab', 'رس'],
        'middle_east' => ['خاورمیانه', '#37474f', 'خا'], 'kosar' => ['کوثر', '#00695c', 'کو'], 'other' => ['سایر / بدون بانک', '#546e7a', '؟'],
    ];

    /** @return array<string, array{label:string, group:string, region:string, status:string, bank:?string, abbr:string, color:string, sandbox:bool, fields:array<string,array{0:string,1:bool}>, integ?:array<string,string>}> */
    public static function providers(): array
    {
        $mid = ['merchant_id' => ['شناسه پذیرنده (Merchant ID)', true]];
        $key = ['api_key' => ['کلید API', true]];
        $term = ['terminal_id' => ['شماره ترمینال', false], 'merchant_id' => ['شماره پذیرنده', false]];
        return [
            // ----- واسط‌های ایرانی (درایور نوشته‌شده) -----
            'zarinpal' => ['label' => 'زرین‌پال', 'group' => 'aggregator', 'region' => 'IR', 'status' => 'implemented', 'bank' => null, 'abbr' => 'زپ', 'color' => '#fdb913', 'sandbox' => true, 'fields' => ['merchant_id' => ['مرچنت‌کد (۳۶ نویسه)', true]], 'integ' => ['merchant_id' => 'zarinpal_merchant_id', '_sandbox' => 'zarinpal_sandbox']],
            'zibal' => ['label' => 'زیبال', 'group' => 'aggregator', 'region' => 'IR', 'status' => 'implemented', 'bank' => null, 'abbr' => 'زی', 'color' => '#00bcd4', 'sandbox' => true, 'fields' => ['merchant' => ['مرچنت زیبال', true]], 'integ' => ['merchant' => 'zibal_merchant', '_sandbox' => 'zibal_sandbox']],
            'idpay' => ['label' => 'آی‌دی‌پی', 'group' => 'aggregator', 'region' => 'IR', 'status' => 'implemented', 'bank' => null, 'abbr' => 'آد', 'color' => '#1976d2', 'sandbox' => true, 'fields' => ['api_key' => ['کلید API', true]], 'integ' => ['api_key' => 'idpay_api_key', '_sandbox' => 'idpay_sandbox']],
            // ----- واسط‌های ایرانی (فقط تعریف) -----
            'payir' => self::c('پی‌آی‌آر', 'aggregator', 'IR', 'پآ', '#5e35b1', $key),
            'nextpay' => self::c('نکست‌پی', 'aggregator', 'IR', 'نپ', '#43a047', $key),
            'vandar' => ['label' => 'وندار', 'group' => 'aggregator', 'region' => 'IR', 'status' => 'implemented', 'bank' => null, 'abbr' => 'وی', 'color' => '#00897b', 'sandbox' => false, 'fields' => ['api_key' => ['کلید API', true], 'unit' => ['واحد مبلغ: rial یا toman (در صورت نیاز؛ پیش‌فرض rial)', false]], 'integ' => ['api_key' => 'vandar_api_key', 'unit' => 'vandar_unit']],
            'payping' => ['label' => 'پی‌پینگ', 'group' => 'aggregator', 'region' => 'IR', 'status' => 'implemented', 'bank' => null, 'abbr' => 'پپ', 'color' => '#3949ab', 'sandbox' => false, 'fields' => ['token' => ['توکن دسترسی', true], 'unit' => ['واحد مبلغ: toman یا rial (در صورت نیاز؛ پیش‌فرض toman)', false]], 'integ' => ['token' => 'payping_token', 'unit' => 'payping_unit']],
            'sizpay' => self::c('سیزپی', 'aggregator', 'IR', 'سز', '#6d4c41', $term + ['key' => ['کلید/رمز', true]]),
            'bitpay' => self::c('بیت‌پی', 'aggregator', 'IR', 'بپ', '#f57c00', $key),
            'payfa' => self::c('پی‌فا', 'aggregator', 'IR', 'فا', '#7cb342', $key),
            // ----- درگاه‌های بانکی / PSP -----
            'behpardakht' => self::c('به‌پرداخت ملت', 'bank', 'IR', 'به', '#c8102e', $term + ['username' => ['نام کاربری', false], 'password' => ['رمز', true]], 'mellat'),
            'sadad' => self::c('سداد (بانک ملی)', 'bank', 'IR', 'سد', '#0b6e4f', $term + ['terminal_key' => ['کلید ترمینال', true]], 'melli'),
            'saman' => self::c('سپ — سامان (SEP)', 'bank', 'IR', 'سپ', '#0072bc', ['terminal_id' => ['شماره ترمینال', false], 'password' => ['رمز (در صورت نیاز)', true]], 'saman'),
            'parsian' => self::c('پارسیان (پرداخت الکترونیک)', 'bank', 'IR', 'پر', '#8b1a1a', ['login_account' => ['کد پذیرنده (LoginAccount)', true]], 'parsian'),
            'pasargad' => self::c('پاسارگاد (PEP)', 'bank', 'IR', 'پپ', '#f2a900', ['merchant_code' => ['کد پذیرنده', false], 'terminal_code' => ['کد ترمینال', false], 'private_key' => ['کلید خصوصی', true]], 'pasargad'),
            'eghtesad' => self::c('اقتصاد نوین', 'bank', 'IR', 'اق', '#6a1b9a', $term + ['username' => ['نام کاربری', false], 'password' => ['رمز', true]], 'eghtesad'),
            'irankish' => self::c('ایران‌کیش', 'bank', 'IR', 'کی', '#00a8e8', ['terminal_id' => ['شماره ترمینال', false], 'acceptor_id' => ['شماره پذیرنده', false], 'password' => ['رمز', true], 'public_key' => ['کلید عمومی', true]], 'other'),
            'fanava' => self::c('فن‌آوا کارت', 'bank', 'IR', 'فن', '#ef6c00', $term + ['key' => ['کلید/رمز', true]], 'other'),
            'asanpardakht' => self::c('آسان‌پرداخت (آپ)', 'bank', 'IR', 'آپ', '#e91e63', ['merchant_config_id' => ['شناسه پیکربندی پذیرنده', false], 'username' => ['نام کاربری', false], 'password' => ['رمز', true]], 'other'),
            'sepehr' => self::c('سپهر پرداخت (صادرات)', 'bank', 'IR', 'سه', '#1c3f94', ['terminal_id' => ['شماره ترمینال', false], 'key' => ['کلید/رمز', true]], 'saderat'),
            'tejarat_psp' => self::c('تجارت (درگاه اینترنتی)', 'bank', 'IR', 'تج', '#1f4e8c', $term + ['key' => ['کلید/رمز', true]], 'tejarat'),
            'refah_psp' => self::c('رفاه (درگاه اینترنتی)', 'bank', 'IR', 'رف', '#00843d', $term + ['key' => ['کلید/رمز', true]], 'refah'),
            'bank_other' => self::c('سایر بانک‌ها / PSPها (دلخواه)', 'bank', 'IR', '؟', '#546e7a', $term + ['key' => ['کلید/رمز', true]], 'other'),
            // ----- کیف پول و خرید اقساطی (واسط) -----
            'digipay' => self::c('دیجی‌پی', 'wallet', 'IR', 'دج', '#e6002d', ['client_id' => ['Client ID', false], 'client_secret' => ['Client Secret', true], 'username' => ['نام کاربری', false], 'password' => ['رمز', true]]),
            'snapppay' => self::c('اسنپ‌پی', 'wallet', 'IR', 'اس', '#00c389', ['client_id' => ['Client ID', false], 'client_secret' => ['Client Secret', true], 'username' => ['نام کاربری', false], 'password' => ['رمز', true]]),
            'torobpay' => self::c('ترب‌پی', 'wallet', 'IR', 'تر', '#e91e63', ['api_key' => ['کلید API', true], 'secret' => ['رمز', true]]),
            'azki' => self::c('ازکی', 'wallet', 'IR', 'از', '#ff6d00', ['api_key' => ['کلید API', true], 'secret' => ['رمز', true]]),
            'lendo' => self::c('لندو', 'wallet', 'IR', 'لن', '#7e57c2', ['api_key' => ['کلید API', true], 'secret' => ['رمز', true]]),
            'tara' => self::c('تارا', 'wallet', 'IR', 'تا', '#26a69a', ['username' => ['نام کاربری', false], 'password' => ['رمز', true], 'api_key' => ['کلید API', true]]),
            // ----- بین‌المللی -----
            'stripe' => self::c('Stripe', 'foreign', 'intl', 'St', '#635bff', ['secret_key' => ['Secret Key', true], 'publishable_key' => ['Publishable Key', false], 'webhook_secret' => ['Webhook Secret', true]], null, true),
            'paypal' => self::c('PayPal', 'foreign', 'intl', 'PP', '#003087', ['client_id' => ['Client ID', false], 'client_secret' => ['Client Secret', true]], null, true),
            'adyen' => self::c('Adyen', 'foreign', 'intl', 'Ad', '#0abf53', ['api_key' => ['API Key', true], 'merchant_account' => ['Merchant Account', false]], null, true),
            'checkout' => self::c('Checkout.com', 'foreign', 'intl', 'Ch', '#186aff', ['secret_key' => ['Secret Key', true], 'public_key' => ['Public Key', false]], null, true),
            'razorpay' => self::c('Razorpay', 'foreign', 'intl', 'Rz', '#0c2451', ['key_id' => ['Key ID', false], 'key_secret' => ['Key Secret', true]], null, true),
            'mollie' => self::c('Mollie', 'foreign', 'intl', 'Mo', '#0a0a0a', ['api_key' => ['API Key', true]], null, true),
            'square' => self::c('Square', 'foreign', 'intl', 'Sq', '#3e4348', ['access_token' => ['Access Token', true], 'location_id' => ['Location ID', false]], null, true),
            'paddle' => self::c('Paddle', 'foreign', 'intl', 'Pd', '#2b4acb', ['vendor_id' => ['Vendor ID', false], 'api_key' => ['API Key', true]], null, true),
            'braintree' => self::c('Braintree', 'foreign', 'intl', 'Bt', '#1a1a1a', ['merchant_id' => ['Merchant ID', false], 'public_key' => ['Public Key', false], 'private_key' => ['Private Key', true]], null, true),
            'payfort' => self::c('Amazon Payment Services (PayFort)', 'foreign', 'intl', 'PF', '#ff9900', ['access_code' => ['Access Code', false], 'merchant_identifier' => ['Merchant Identifier', false], 'sha_phrase' => ['SHA Request Phrase', true]], null, true),
            'hyperpay' => self::c('HyperPay', 'foreign', 'intl', 'Hy', '#00a6e0', ['entity_id' => ['Entity ID', false], 'access_token' => ['Access Token', true]], null, true),
            'tap' => self::c('Tap Payments', 'foreign', 'intl', 'Tp', '#2ace00', ['secret_key' => ['Secret Key', true]], null, true),
            'paytr' => self::c('PayTR', 'foreign', 'intl', 'TR', '#e30613', ['merchant_id' => ['Merchant ID', false], 'merchant_key' => ['Merchant Key', true], 'merchant_salt' => ['Merchant Salt', true]], null, true),
            'iyzico' => self::c('iyzico', 'foreign', 'intl', 'iy', '#1e64ff', ['api_key' => ['API Key', true], 'secret_key' => ['Secret Key', true]], null, true),
            // ----- رمزارز -----
            'nowpayments' => self::c('NOWPayments', 'crypto', 'intl', 'NP', '#1d3bf0', ['api_key' => ['API Key', true], 'ipn_secret' => ['IPN Secret', true]], null, true),
            'cryptomus' => self::c('Cryptomus', 'crypto', 'intl', 'Cr', '#000000', ['merchant_uuid' => ['Merchant UUID', false], 'payment_key' => ['Payment Key', true]], null, true),
            'coinbase' => self::c('Coinbase Commerce', 'crypto', 'intl', 'Cb', '#0052ff', ['api_key' => ['API Key', true], 'webhook_secret' => ['Webhook Secret', true]]),
            // ----- آزمایشی -----
            'sandbox' => ['label' => 'درگاه آزمایشی داخلی', 'group' => 'aggregator', 'region' => 'dev', 'status' => 'implemented', 'bank' => null, 'abbr' => 'تست', 'color' => '#78909c', 'sandbox' => false, 'fields' => []],
        ];
    }

    private static function c(string $label, string $group, string $region, string $abbr, string $color, array $fields, ?string $bank = null, bool $sandbox = false): array
    {
        return ['label' => $label, 'group' => $group, 'region' => $region, 'status' => 'catalog', 'bank' => $bank, 'abbr' => $abbr, 'color' => $color, 'sandbox' => $sandbox, 'fields' => $fields];
    }

    /** نشان SVG پیش‌فرض (رنگ + نشان متنی). لوگوی رسمی باید آپلود شود؛ این نشان لوگوی رسمی نیست. */
    public static function badge(string $color, string $abbr, int $size = 44): string
    {
        $c = preg_match('/^#[0-9a-fA-F]{6}$/', $color) ? $color : '#546e7a';
        $t = htmlspecialchars($abbr, ENT_QUOTES, 'UTF-8');
        return '<svg class="gw-badge" width="' . $size . '" height="' . $size . '" viewBox="0 0 44 44" role="img" aria-hidden="true"><rect width="44" height="44" rx="12" fill="' . $c . '"/><text x="22" y="28" text-anchor="middle" font-size="' . (mb_strlen($abbr) > 2 ? 13 : 16) . '" font-weight="700" fill="#fff" font-family="inherit">' . $t . '</text></svg>';
    }
}
