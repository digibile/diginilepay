<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\Sms\SmsProviderRegistry;

/** حساب‌های پیامک اضافه (پشتیبان/failover). حساب «پیش‌فرض» همان تنظیمات صفحه‌ی یکپارچه‌سازی است و همیشه اول می‌آید. */
final class SmsAccountService
{
    /** @var array<string, array<string, array{0:string,1:bool}>> کلید تنظیم => [برچسب، محرمانه؟] به‌ازای هر سرویس‌دهنده */
    public const FIELDS = [
        'kavenegar' => ['kavenegar_api_key' => ['کلید API', true], 'sms_sender' => ['خط فرستنده', false]],
        'ippanel' => ['sms_ippanel_key' => ['کلید API', true], 'sms_ippanel_sender' => ['خط فرستنده', false]],
        'melipayamak' => ['sms_melipayamak_user' => ['نام کاربری', false], 'sms_melipayamak_pass' => ['رمز', true], 'sms_melipayamak_sender' => ['خط فرستنده', false]],
        'smsir' => ['sms_smsir_key' => ['کلید API', true], 'sms_smsir_sender' => ['خط فرستنده', false]],
        'ghasedak' => ['sms_ghasedak_key' => ['کلید API', true], 'sms_ghasedak_sender' => ['خط فرستنده', false]],
        'payamito' => ['sms_payamito_user' => ['نام کاربری', false], 'sms_payamito_pass' => ['رمز', true], 'sms_payamito_sender' => ['خط فرستنده', false]],
        'magfa' => ['sms_magfa_user' => ['نام کاربری', false], 'sms_magfa_pass' => ['رمز', true], 'sms_magfa_domain' => ['دامنه', false], 'sms_magfa_sender' => ['خط فرستنده', false]],
        'twilio' => ['sms_twilio_account_sid' => ['Account SID', false], 'sms_twilio_auth_token' => ['Auth Token (اختیاری؛ یا API Key/Secret)', true], 'sms_twilio_api_key' => ['API Key SID (اختیاری)', false], 'sms_twilio_api_secret' => ['API Key Secret (اختیاری)', true], 'sms_twilio_sender' => ['شماره فرستنده (اختیاری؛ اگر Messaging Service دارید)', false], 'sms_twilio_messaging_service_sid' => ['Messaging Service SID (اختیاری)', false]],
        'vonage' => ['sms_vonage_api_key' => ['API Key', false], 'sms_vonage_api_secret' => ['API Secret', true], 'sms_vonage_sender' => ['شناسه فرستنده', false]],
        'infobip' => ['sms_infobip_base_url' => ['Base URL حساب Infobip (مثلاً https://xxxx.api.infobip.com)', false], 'sms_infobip_api_key' => ['API Key', true], 'sms_infobip_sender' => ['شناسه فرستنده', false]],
        'plivo' => ['sms_plivo_auth_id' => ['Auth ID', false], 'sms_plivo_auth_token' => ['Auth Token', true], 'sms_plivo_sender' => ['شماره یا شناسه فرستنده', false]],
        'custom' => ['sms_custom_url' => ['آدرس وب‌سرویس HTTPS', false], 'sms_custom_token' => ['توکن Bearer (اختیاری)', true]],
    ];
    private const COMMON = ['sms_otp_template' => ['کد/نام پترن کد تأیید', false], 'sms_otp_var' => ['نام متغیر کد', false]];

    public static function fieldsFor(string $provider): array
    {
        return (self::FIELDS[$provider] ?? []) + self::COMMON;
    }

    public static function providers(): array
    {
        $out = [];
        foreach (self::FIELDS as $code => $_) {
            $out[$code] = SmsProviderRegistry::all()[$code]['label'] ?? $code;
        }
        return $out;
    }

    /** @return list<array> فهرست حساب‌ها (بدون مقدارهای محرمانه) */
    public static function list(int $cid): array
    {
        return DB::all('SELECT id, provider, label, priority, is_active, allow_otp, last_ok_at, last_error, last_error_at, created_at FROM sms_provider_accounts WHERE company_id = ? ORDER BY priority, id', [$cid]);
    }

    /** @return array<string,string> */
    public static function settings(int $cid, int $id): array
    {
        $blob = DB::scalar('SELECT settings_enc FROM sms_provider_accounts WHERE id = ? AND company_id = ?', [$id, $cid]);
        $j = is_string($blob) ? Crypto::decrypt($blob) : null;
        $a = $j !== null ? json_decode($j, true) : null;
        return is_array($a) ? array_map('strval', $a) : [];
    }

    /**
     * به‌روزرسانی حساب بدون افشای کلیدهای قبلی؛ ورودی خالی مقدار فعلی را نگه می‌دارد.
     * برای حذف آگاهانه‌ی یک مقدار، نام فیلد در clear_fields ارسال می‌شود.
     * @throws UserError
     */
    public static function update(int $cid, int $id, string $label, int $priority, bool $allowOtp, array $in): void
    {
        $row = DB::one('SELECT provider FROM sms_provider_accounts WHERE id = ? AND company_id = ?', [$id, $cid]);
        if ($row === null) {
            throw new UserError('حساب پیامک پیدا نشد.');
        }
        $provider = (string) $row['provider'];
        $label = trim($label);
        if (mb_strlen($label) < 2 || mb_strlen($label) > 80) {
            throw new UserError('نام حساب را وارد کنید (۲ تا ۸۰ نویسه).');
        }

        $vals = self::settings($cid, $id);
        $clear = is_array($in['clear_fields'] ?? null) ? array_fill_keys(array_map('strval', $in['clear_fields']), true) : [];
        foreach (self::fieldsFor($provider) as $key => [$lab, $secret]) {
            if (isset($clear[$key])) {
                unset($vals[$key]);
            }
            $value = trim((string) ($in[$key] ?? ''));
            if ($value !== '') {
                if (mb_strlen($value) > 1000) {
                    throw new UserError($lab . ' بیش از حد طولانی است.');
                }
                $vals[$key] = $value;
            }
            if (isset(self::FIELDS[$provider][$key]) && ($vals[$key] ?? '') === '' && $key !== 'sms_sender' && !str_ends_with($key, '_sender') && !str_ends_with($key, '_domain') && !str_contains($lab, 'اختیاری')) {
                throw new UserError($lab . ' را وارد کنید یا مقدار قبلی را حفظ کنید.');
            }
        }

        DB::exec(
            'UPDATE sms_provider_accounts SET label = ?, priority = ?, allow_otp = ?, settings_enc = ? WHERE id = ? AND company_id = ?',
            [$label, max(1, min(999, $priority)), $allowOtp ? 1 : 0, Crypto::encrypt((string) json_encode($vals, JSON_UNESCAPED_UNICODE)), $id, $cid]
        );
    }

    /** @param array<string,string> $in @throws UserError */
    public static function create(int $cid, int $userId, string $provider, string $label, int $priority, bool $allowOtp, array $in): int
    {
        if (!isset(self::FIELDS[$provider])) {
            throw new UserError('سرویس‌دهنده‌ی نامعتبر است.');
        }
        $label = trim($label);
        if (mb_strlen($label) < 2 || mb_strlen($label) > 80) {
            throw new UserError('نام حساب را وارد کنید (۲ تا ۸۰ نویسه).');
        }
        $vals = [];
        foreach (self::fieldsFor($provider) as $k => [$lab, $secret]) {
            $v = trim((string) ($in[$k] ?? ''));
            if ($v !== '') {
                $vals[$k] = $v;
            } elseif (isset(self::FIELDS[$provider][$k]) && $k !== 'sms_sender' && !str_ends_with($k, '_sender') && !str_ends_with($k, '_domain') && !str_contains($lab, 'اختیاری')) {
                throw new UserError($lab . ' را وارد کنید.');
            }
        }
        return DB::insert('INSERT INTO sms_provider_accounts (company_id, provider, label, priority, is_active, allow_otp, settings_enc, created_by, created_at) VALUES (?, ?, ?, ?, 1, ?, ?, ?, ?)',
            [$cid, $provider, $label, max(1, min(999, $priority)), $allowOtp ? 1 : 0, Crypto::encrypt((string) json_encode($vals, JSON_UNESCAPED_UNICODE)), $userId, date('Y-m-d H:i:s')]);
    }

    /**
     * زنجیره‌ی ارسال: ابتدا حساب پیش‌فرض (تنظیمات یکپارچه‌سازی) سپس حساب‌های فعال به ترتیب اولویت.
     * @return list<array{id:?int,label:string,provider:string,vals:array<string,string>,allow_otp:bool}>
     */
    public static function chain(int $cid, bool $otp): array
    {
        $out = [];
        $def = Integrations::get('sms_driver', $cid);
        if ($def !== 'off' && $def !== '' && NotificationService::driverByCode($def, $cid) !== null) {
            $out[] = ['id' => null, 'label' => 'حساب پیش‌فرض', 'provider' => $def, 'vals' => [], 'allow_otp' => true];
        }
        foreach (self::list($cid) as $a) {
            if ((int) $a['is_active'] !== 1 || ($otp && (int) $a['allow_otp'] !== 1)) {
                continue;
            }
            $out[] = ['id' => (int) $a['id'], 'label' => (string) $a['label'], 'provider' => (string) $a['provider'], 'vals' => self::settings($cid, (int) $a['id']), 'allow_otp' => true];
        }
        // قطع‌کننده‌ی مدار: حساب‌های مشکوک (چند شکست پیاپی اخیر) به انتها می‌روند؛ حذف نمی‌شوند
        $ok = $bad = [];
        foreach ($out as $a) {
            if (SmsHealth::tripped($cid, $a['id'], $a['provider'])) {
                $a['tripped'] = true;
                $bad[] = $a;
            } else {
                $ok[] = $a;
            }
        }
        return array_merge($ok, $bad);
    }
}
