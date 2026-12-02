<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Auth;
use App\Core\Crypto;
use App\Core\Database as DB;
use App\Core\Env;

/**
 * تنظیمات پیامک و درگاه پرداخت به‌ازای هر شرکت. اولویت: مقدار ذخیره‌شده‌ی شرکت ← مقدار .env.
 * مقدارهای محرمانه (کلید API، مرچنت‌کد) با AES-256-GCM رمز می‌شوند و هرگز به صفحه برگردانده نمی‌شوند.
 */
final class Integrations
{
    /** کلید => [برچسب، نام در .env، محرمانه؟، پیش‌فرض] */
    public const KEYS = [
        'sms_driver' => ['درایور پیامک', 'SMS_DRIVER', false, 'off'],
        'kavenegar_api_key' => ['کلید API کاوه‌نگار', 'KAVENEGAR_API_KEY', true, ''],
        'sms_sender' => ['شماره/خط فرستنده', 'SMS_SENDER', false, ''],
        'sms_webhook_token_hash' => ['هش توکن وب‌هوک پیامک', 'SMS_WEBHOOK_TOKEN_HASH', false, ''],
        'sms_quiet_from' => ['شروع ساعت سکوت پیامک تبلیغاتی (HH:MM)', 'SMS_QUIET_FROM', false, ''],
        'sms_quiet_to' => ['پایان ساعت سکوت پیامک تبلیغاتی (HH:MM)', 'SMS_QUIET_TO', false, ''],
        'sms_otp_template' => ['کد/نام پترن (الگو) پیامک کد تأیید', 'SMS_OTP_TEMPLATE', false, ''],
        'sms_otp_template_login' => ['پترن کد تأیید ورود (اختیاری)', 'SMS_OTP_TEMPLATE_LOGIN', false, ''],
        'sms_otp_template_reset' => ['پترن کد بازیابی رمز (اختیاری)', 'SMS_OTP_TEMPLATE_RESET', false, ''],
        'sms_otp_template_register' => ['پترن کد ثبت‌نام / ورود مشتری (اختیاری)', 'SMS_OTP_TEMPLATE_REGISTER', false, ''],
        'sms_otp_var' => ['نام متغیر کد در پترن', 'SMS_OTP_VAR', false, 'code'],
        'csat_voice' => ['نظرسنجی رضایت پس از پایان تماس تلفنی (پیامک)', 'CSAT_VOICE', false, '0'],
        'csat_enabled' => ['نظرسنجی رضایت پس از بسته‌شدن تیکت (پیامک)', 'CSAT_ENABLED', false, '0'],
        'reminder_days' => ['یادآوری قسط (روز قبل از سررسید)', 'REMINDER_DAYS', false, '3'],
        'payment_gateway' => ['درگاه پرداخت', 'PAYMENT_GATEWAY', false, 'none'],
        'zarinpal_merchant_id' => ['مرچنت‌کد زرین‌پال', 'ZARINPAL_MERCHANT_ID', true, ''],
        'zarinpal_sandbox' => ['حالت آزمایشی زرین‌پال', 'ZARINPAL_SANDBOX', false, '0'],
        'zibal_merchant' => ['مرچنت زیبال', 'ZIBAL_MERCHANT', true, ''],
        'zibal_sandbox' => ['حالت آزمایشی زیبال', 'ZIBAL_SANDBOX', false, '0'],
        'idpay_api_key' => ['کلید API آی‌دی‌پی', 'IDPAY_API_KEY', true, ''],
        'idpay_sandbox' => ['حالت آزمایشی آی‌دی‌پی', 'IDPAY_SANDBOX', false, '0'],
        'vandar_api_key' => ['کلید API وندار', 'VANDAR_API_KEY', true, ''],
        'vandar_unit' => ['واحد مبلغ وندار (rial/toman)', 'VANDAR_UNIT', false, 'rial'],
        'payping_token' => ['توکن پی‌پینگ', 'PAYPING_TOKEN', true, ''],
        'payping_unit' => ['واحد مبلغ پی‌پینگ (toman/rial)', 'PAYPING_UNIT', false, 'toman'],
        'msg_bale_token' => ['توکن ربات بله', 'MSG_BALE_TOKEN', true, ''],
        'msg_bale_chat' => ['شناسه‌ی چت بله', 'MSG_BALE_CHAT', false, ''],
        'msg_telegram_token' => ['توکن ربات تلگرام', 'MSG_TELEGRAM_TOKEN', true, ''],
        'msg_telegram_chat' => ['شناسه‌ی چت تلگرام', 'MSG_TELEGRAM_CHAT', false, ''],
        'msg_eitaa_token' => ['توکن ایتایار', 'MSG_EITAA_TOKEN', true, ''],
        'msg_eitaa_chat' => ['شناسه‌ی چت ایتا', 'MSG_EITAA_CHAT', false, ''],
        'msg_log' => ['پیام‌رسان آزمایشی (فایل)', 'MSG_LOG', false, '0'],
        'msg_events' => ['رویدادهای هشدار', 'MSG_EVENTS', false, 'ticket,lead,loan,limit,payfail,approval'],
        'approve_block' => ['تأیید دوم برای مسدودسازی مشتری', 'APPROVE_BLOCK', false, '0'],
        'approve_refund_above' => ['آستانه‌ی تأیید دوم لغو/بازپرداخت سفارش (ریال)', 'APPROVE_REFUND_ABOVE', false, '0'],
        'approve_journal_reverse' => ['تأیید دوم برای ابطال سند', 'APPROVE_JOURNAL_REVERSE', false, '0'],
        'approve_settle_above' => ['آستانه‌ی تأیید دوم تسویه (ریال)', 'APPROVE_SETTLE_ABOVE', false, '0'],
        'ai_driver' => ['سرویس هوش مصنوعی', 'AI_DRIVER', false, 'off'],
        'ai_api_key' => ['کلید API هوش مصنوعی', 'AI_API_KEY', true, ''],
        'ai_model' => ['مدل', 'AI_MODEL', false, ''],
        'ai_base_url' => ['آدرس API (سازگار با OpenAI)', 'AI_BASE_URL', false, 'https://api.openai.com/v1'],
        'ai_daily_limit' => ['سقف روزانه‌ی هر کاربر', 'AI_DAILY_LIMIT', false, '30'],
        'ai_tone' => ['لحن متن‌ها', 'AI_TONE', false, 'formal'],
        'ai_brand_note' => ['توضیح سبک و برند', 'AI_BRAND_NOTE', false, ''],
        'ai_areas' => ['بخش‌هایی که دستیار هوش مصنوعی در آن‌ها فعال است', 'AI_AREAS', false, 'sms_template,sms_manual,ticket_reply,collection_note,reject_reason,note,site_text,faq_answer,merchant_desc,generic,plan_docs,lead_note,ticket_new,settings_text,email,voice'],
        'ai_stt_base_url' => ['آدرس API گفتار به متن (سازگار با OpenAI)', 'AI_STT_BASE_URL', false, ''],
        'ai_stt_key' => ['کلید API گفتار به متن', 'AI_STT_KEY', true, ''],
        'ai_stt_model' => ['مدل گفتار به متن', 'AI_STT_MODEL', false, 'whisper-1'],
        'ai_tts_base_url' => ['آدرس API متن به گفتار (سازگار با OpenAI)', 'AI_TTS_BASE_URL', false, ''],
        'ai_tts_key' => ['کلید API متن به گفتار', 'AI_TTS_KEY', true, ''],
        'ai_tts_model' => ['مدل متن به گفتار', 'AI_TTS_MODEL', false, 'tts-1'],
        'ai_tts_voice' => ['صدای متن به گفتار', 'AI_TTS_VOICE', false, 'alloy'],
        // ---- پیامک: سایر سرویس‌دهنده‌های ایرانی ----
        'sms_ippanel_key' => ['کلید API آی‌پی‌پنل (فراز اس‌ام‌اس)', 'SMS_IPPANEL_KEY', true, ''],
        'sms_ippanel_sender' => ['شماره‌ی خط آی‌پی‌پنل', 'SMS_IPPANEL_SENDER', false, ''],
        'sms_melipayamak_user' => ['نام کاربری ملی‌پیامک', 'SMS_MELIPAYAMAK_USER', false, ''],
        'sms_melipayamak_pass' => ['رمز / توکن ملی‌پیامک', 'SMS_MELIPAYAMAK_PASS', true, ''],
        'sms_melipayamak_sender' => ['شماره‌ی خط ملی‌پیامک', 'SMS_MELIPAYAMAK_SENDER', false, ''],
        'sms_smsir_key' => ['کلید API sms.ir', 'SMS_SMSIR_KEY', true, ''],
        'sms_smsir_sender' => ['شماره‌ی خط sms.ir', 'SMS_SMSIR_SENDER', false, ''],
        'sms_ghasedak_key' => ['کلید API قاصدک', 'SMS_GHASEDAK_KEY', true, ''],
        'sms_ghasedak_sender' => ['شماره‌ی خط قاصدک', 'SMS_GHASEDAK_SENDER', false, ''],
        'sms_payamito_user' => ['نام کاربری پیامیتو', 'SMS_PAYAMITO_USER', false, ''],
        'sms_payamito_pass' => ['رمز پیامیتو', 'SMS_PAYAMITO_PASS', true, ''],
        'sms_payamito_sender' => ['شماره‌ی خط پیامیتو', 'SMS_PAYAMITO_SENDER', false, ''],
        'sms_magfa_user' => ['نام کاربری مگفا', 'SMS_MAGFA_USER', false, ''],
        'sms_magfa_pass' => ['رمز مگفا', 'SMS_MAGFA_PASS', true, ''],
        'sms_magfa_domain' => ['دامنه‌ی مگفا', 'SMS_MAGFA_DOMAIN', false, ''],
        'sms_magfa_sender' => ['شماره‌ی خط مگفا', 'SMS_MAGFA_SENDER', false, ''],
        'sms_custom_url' => ['آدرس وب‌سرویس پیامک دلخواه (POST JSON)', 'SMS_CUSTOM_URL', false, ''],
        'sms_custom_token' => ['توکن وب‌سرویس پیامک دلخواه', 'SMS_CUSTOM_TOKEN', true, ''],
        // ---- سرویس‌دهندگان بین‌المللی پیامک ----
        'sms_twilio_account_sid' => ['Twilio Account SID', 'SMS_TWILIO_ACCOUNT_SID', false, ''],
        'sms_twilio_auth_token' => ['Twilio Auth Token', 'SMS_TWILIO_AUTH_TOKEN', true, ''],
        'sms_twilio_api_key' => ['Twilio API Key SID', 'SMS_TWILIO_API_KEY', false, ''],
        'sms_twilio_api_secret' => ['Twilio API Key Secret', 'SMS_TWILIO_API_SECRET', true, ''],
        'sms_twilio_sender' => ['Twilio Sender', 'SMS_TWILIO_SENDER', false, ''],
        'sms_twilio_messaging_service_sid' => ['Twilio Messaging Service SID', 'SMS_TWILIO_MESSAGING_SERVICE_SID', false, ''],
        'sms_vonage_api_key' => ['Vonage API Key', 'SMS_VONAGE_API_KEY', false, ''],
        'sms_vonage_api_secret' => ['Vonage API Secret', 'SMS_VONAGE_API_SECRET', true, ''],
        'sms_vonage_sender' => ['Vonage Sender ID', 'SMS_VONAGE_SENDER', false, ''],
        'sms_infobip_base_url' => ['Infobip Base URL', 'SMS_INFOBIP_BASE_URL', false, ''],
        'sms_infobip_api_key' => ['Infobip API Key', 'SMS_INFOBIP_API_KEY', true, ''],
        'sms_infobip_sender' => ['Infobip Sender', 'SMS_INFOBIP_SENDER', false, ''],
        'sms_plivo_auth_id' => ['Plivo Auth ID', 'SMS_PLIVO_AUTH_ID', false, ''],
        'sms_plivo_auth_token' => ['Plivo Auth Token', 'SMS_PLIVO_AUTH_TOKEN', true, ''],
        'sms_plivo_sender' => ['Plivo Sender', 'SMS_PLIVO_SENDER', false, ''],

        // ---- ایمیل ----
        'email_driver' => ['سرویس ایمیل', 'EMAIL_DRIVER', false, 'off'],
        'email_smtp_host' => ['میزبان SMTP', 'EMAIL_SMTP_HOST', false, ''],
        'email_smtp_port' => ['پورت SMTP', 'EMAIL_SMTP_PORT', false, '587'],
        'email_smtp_secure' => ['امنیت اتصال SMTP', 'EMAIL_SMTP_SECURE', false, 'tls'],
        'email_smtp_user' => ['نام کاربری SMTP', 'EMAIL_SMTP_USER', false, ''],
        'email_smtp_pass' => ['رمز SMTP', 'EMAIL_SMTP_PASS', true, ''],
        'email_from' => ['آدرس فرستنده', 'EMAIL_FROM', false, ''],
        'email_from_name' => ['نام فرستنده', 'EMAIL_FROM_NAME', false, ''],
        'email_reply_to' => ['آدرس پاسخ (Reply-To)', 'EMAIL_REPLY_TO', false, ''],
        'email_signature' => ['امضای انتهای ایمیل‌ها', 'EMAIL_SIGNATURE', false, ''],
        // ---- پیام‌رسان‌های بیشتر ----
        'msg_rubika_token' => ['توکن ربات روبیکا', 'MSG_RUBIKA_TOKEN', true, ''],
        'msg_rubika_chat' => ['شناسه‌ی چت روبیکا', 'MSG_RUBIKA_CHAT', false, ''],
        'msg_igap_token' => ['توکن ربات آیگپ', 'MSG_IGAP_TOKEN', true, ''],
        'msg_igap_chat' => ['شناسه‌ی چت آیگپ', 'MSG_IGAP_CHAT', false, ''],
        'msg_whatsapp_token' => ['توکن واتس‌اپ Cloud API', 'MSG_WHATSAPP_TOKEN', true, ''],
        'msg_whatsapp_phone_id' => ['شناسه‌ی شماره‌ی واتس‌اپ (Phone Number ID)', 'MSG_WHATSAPP_PHONE_ID', false, ''],
        'msg_whatsapp_chat' => ['شماره‌ی گیرنده‌ی واتس‌اپ (با کد کشور)', 'MSG_WHATSAPP_CHAT', false, ''],
        'msg_whatsapp_template' => ['نام قالب تأییدشده‌ی واتس‌اپ (برای ارسال خارج از پنجره‌ی ۲۴ ساعته)', 'MSG_WHATSAPP_TEMPLATE', false, ''],
        'msg_whatsapp_lang' => ['زبان قالب واتس‌اپ', 'MSG_WHATSAPP_LANG', false, 'fa'],
        'msg_slack_url' => ['آدرس Incoming Webhook اسلک', 'MSG_SLACK_URL', true, ''],
        'msg_discord_url' => ['آدرس Webhook دیسکورد', 'MSG_DISCORD_URL', true, ''],
        'msg_teams_url' => ['آدرس Webhook مایکروسافت تیمز', 'MSG_TEAMS_URL', true, ''],
        // ---- تلفن و پاسخگوی صوتی هوشمند ----
        'voice_enabled' => ['پاسخگوی صوتی فعال باشد', 'VOICE_ENABLED', false, '0'],
        'voice_provider' => ['اتصال تلفن (مرکز تلفن)', 'VOICE_PROVIDER', false, 'webhook'],
        'navatel_base' => ['آدرس پایه‌ی API نواتل', 'NAVATEL_BASE', false, 'https://matama-net.ir'],
        'navatel_cb_enabled' => ['تماس ورودی بی‌پاسخ خودکار وارد صف پیگیری شود', 'NAVATEL_CB_ENABLED', false, '1'],
        'navatel_cb_hours' => ['مهلت پیگیری تماس بی‌پاسخ (ساعت)', 'NAVATEL_CB_HOURS', false, '2'],
        'voice_cb_enabled' => ['تماس منتقل‌شده به اپراتور انسانی وارد صف پیگیری شود', 'VOICE_CB_ENABLED', false, '1'],
        'voice_cb_hours' => ['مهلت پیگیری تماس منتقل‌شده (ساعت)', 'VOICE_CB_HOURS', false, '2'],
        'csat_days' => ['مهلت پاسخ به نظرسنجی رضایت (روز)', 'CSAT_DAYS', false, '14'],
        'navatel_enabled' => ['اتصال به مرکز تلفن ابری نواتل (متاما) فعال باشد', 'NAVATEL_ENABLED', false, '0'],
        'navatel_webhook_key' => ['کلید دریافت رویداد تماس از نواتل (هدر ApiKey)', 'NAVATEL_WEBHOOK_KEY', true, ''],
        'navatel_token' => ['توکن API نواتل (برای Click-to-dial)', 'NAVATEL_TOKEN', true, ''],
        'navatel_from' => ['شماره‌ی اپراتور پیش‌فرض برای تماس از پنل', 'NAVATEL_FROM', false, ''],
        'navatel_admin' => ['شماره‌ی ادمین مرکز تلفن (ADMIN_PHONE)', 'NAVATEL_ADMIN', false, ''],
        'navatel_sms_missed' => ['پیامک خودکار به تماس‌گیرنده‌ی بی‌پاسخ', 'NAVATEL_SMS_MISSED', false, '0'],
        'navatel_missed_text' => ['متن پیامک تماس بی‌پاسخ', 'NAVATEL_MISSED_TEXT', false, 'تماس شما را دریافت کردیم و همکاران ما به‌زودی با شما تماس می‌گیرند. {company}'],
        'voice_secret' => ['توکن امنیتی وب‌هوک تلفن', 'VOICE_SECRET', true, ''],
        'voice_ari_url' => ['آدرس Asterisk ARI', 'VOICE_ARI_URL', false, ''],
        'voice_ari_user' => ['کاربر Asterisk ARI', 'VOICE_ARI_USER', false, ''],
        'voice_ari_pass' => ['رمز Asterisk ARI', 'VOICE_ARI_PASS', true, ''],
        'voice_greeting' => ['متن خوش‌آمدگویی', 'VOICE_GREETING', false, 'سلام، به مرکز پاسخگویی هوشمند خوش آمدید. لطفاً بعد از بوق، درخواست خود را بفرمایید.'],
        'voice_record' => ['ضبط مکالمه', 'VOICE_RECORD', false, '1'],
        'voice_record_notice' => ['اعلام ضبط مکالمه در ابتدای تماس', 'VOICE_RECORD_NOTICE', false, 'این مکالمه برای ارتقای کیفیت خدمات ضبط می‌شود.'],
        'voice_human_number' => ['شماره‌ی اپراتور انسانی (انتقال تماس)', 'VOICE_HUMAN_NUMBER', false, ''],
        'voice_lang' => ['زبان تشخیص گفتار', 'VOICE_LANG', false, 'fa'],
        'voice_max_turns' => ['حداکثر نوبت گفتگوی هوش مصنوعی در هر تماس', 'VOICE_MAX_TURNS', false, '8'],
        'voice_kb' => ['اطلاعات و قوانین پاسخگویی (دانش اپراتور)', 'VOICE_KB', false, ''],
        'voice_ai_mode' => ['حالت اپراتور هوشمند', 'VOICE_AI_MODE', false, 'off'],
        'voice_pbx_type' => ['نوع مرکز تلفن', 'VOICE_PBX_TYPE', false, 'asterisk'],
        'voice_pbx_host' => ['آدرس مرکز تلفن (دامنه یا IP)', 'VOICE_PBX_HOST', false, ''],
        'voice_did' => ['شماره‌ی ورودی شرکت (DID)', 'VOICE_DID', false, ''],
        'voice_webrtc_wss' => ['آدرس WebSocket امن مرکز تلفن (WSS)', 'VOICE_WEBRTC_WSS', false, ''],
        'voice_webrtc_domain' => ['دامنه/Realm مرکز تلفن برای SIP', 'VOICE_WEBRTC_DOMAIN', false, ''],
        'voice_webrtc_ext' => ['شماره‌ی داخلی تلفن نرم‌افزاری', 'VOICE_WEBRTC_EXT', false, ''],
        'voice_webrtc_pass' => ['رمز داخلی تلفن نرم‌افزاری', 'VOICE_WEBRTC_PASS', true, ''],
        'voice_webrtc_stun' => ['سرور STUN (اختیاری)', 'VOICE_WEBRTC_STUN', false, ''],
        'voice_retention_days' => ['نگهداری فایل صوتی (روز)', 'VOICE_RETENTION_DAYS', false, '30'],
    ];
    public const SMS_DRIVERS = ['off' => 'غیرفعال', 'kavenegar' => 'کاوه‌نگار', 'ippanel' => 'آی‌پی‌پنل (فراز اس‌ام‌اس)', 'melipayamak' => 'ملی‌پیامک (فراپیامک)', 'smsir' => 'sms.ir', 'ghasedak' => 'قاصدک', 'payamito' => 'پیامیتو', 'magfa' => 'مگفا', 'twilio' => 'Twilio', 'vonage' => 'Vonage', 'infobip' => 'Infobip', 'plivo' => 'Plivo', 'custom' => 'وب‌سرویس دلخواه (POST JSON)', 'log' => 'ثبت در فایل (آزمایشی)'];
    public const EMAIL_DRIVERS = ['off' => 'غیرفعال', 'smtp' => 'SMTP (هر سرویس ایمیل)', 'log' => 'ثبت در فایل (آزمایشی)'];
    public const VOICE_PROVIDERS = ['webhook' => 'وب‌هوک عمومی (مرکز تلفن شما به سامانه درخواست می‌زند)', 'asterisk_ari' => 'Asterisk / Issabel / ElastiX (ARI)', 'log' => 'شبیه‌ساز آزمایشی (فقط توسعه)'];
    public const PBX_TYPES = ['asterisk' => 'Asterisk', 'freepbx' => 'FreePBX', 'issabel' => 'Issabel / ElastiX', 'vitalpbx' => 'VitalPBX', 'other' => 'سایر (وب‌هوک عمومی)'];
    public const VOICE_MODES = ['off' => 'غیرفعال', 'assist' => 'فقط رونویسی و خلاصه (پاسخ توسط انسان)', 'auto' => 'اپراتور هوشمند پاسخ می‌دهد'];
    public const AI_DRIVERS = ['off' => 'غیرفعال', 'anthropic' => 'Anthropic (Claude)', 'gemini' => 'Google Gemini', 'openai' => 'سازگار با OpenAI (OpenAI، OpenRouter و درگاه‌های مشابه)', 'mock' => 'نمونه‌ی آزمایشی (فقط توسعه؛ هوش مصنوعی واقعی نیست)'];
    public const AI_TONES = ['formal' => 'رسمی و محترمانه', 'friendly' => 'صمیمی و ساده', 'concise' => 'کوتاه و مستقیم'];
    public const GATEWAYS = ['none' => 'غیرفعال', 'zarinpal' => 'زرین‌پال', 'zibal' => 'زیبال', 'idpay' => 'آی‌دی‌پی', 'sandbox' => 'درگاه آزمایشی داخلی'];

    private static array $cache = [];
    /** @var array<int, array<string,string>> مقدارهای موقت یک حساب پیامک هنگام ارسال (فقط داخل withOverrides) */
    private static array $ov = [];

    /** اجرای $fn با مقدارهای جایگزین (برای حساب‌های پیامک اضافه؛ بدون تغییر در تنظیمات ذخیره‌شده). */
    public static function withOverrides(int $cid, array $vals, callable $fn): mixed
    {
        $prev = self::$ov[$cid] ?? null;
        self::$ov[$cid] = $vals;
        try {
            return $fn();
        } finally {
            if ($prev === null) {
                unset(self::$ov[$cid]);
            } else {
                self::$ov[$cid] = $prev;
            }
        }
    }


    /** شرکت جاری: کاربر واردشده، وگرنه شرکت سایت عمومی. */
    public static function companyId(): int
    {
        return Auth::companyId() ?: (int) (SiteService::company()['id'] ?? 0);
    }

    public static function get(string $key, ?int $cid = null): string
    {
        [, $env, , $default] = self::KEYS[$key];
        $cid ??= self::companyId();
        if ($cid > 0 && isset(self::$ov[$cid]) && array_key_exists($key, self::$ov[$cid])) {
            return self::$ov[$cid][$key];
        }
        if ($cid > 0) {
            $all = self::$cache[$cid] ??= self::load($cid);
            if (array_key_exists($key, $all)) {
                return $all[$key];
            }
        }
        return (string) Env::get($env, $default);
    }

    /** منبع مقدار برای نمایش: db | env | default */
    public static function source(string $key, int $cid): string
    {
        $row = DB::scalar('SELECT 1 FROM integration_settings WHERE company_id = ? AND skey = ?', [$cid, $key]);
        if ($row) {
            return 'db';
        }
        return Env::get(self::KEYS[$key][1]) !== null ? 'env' : 'default';
    }

    private static function load(int $cid): array
    {
        $out = [];
        foreach (DB::all('SELECT skey, svalue, is_secret FROM integration_settings WHERE company_id = ?', [$cid]) as $r) {
            $v = (int) $r['is_secret'] === 1 ? Crypto::decrypt((string) $r['svalue']) : (string) $r['svalue'];
            if ($v !== null && isset(self::KEYS[$r['skey']])) {
                $out[$r['skey']] = $v;
            }
        }
        return $out;
    }

    /** @param array<string,string> $values خالی بودن مقدار محرمانه یعنی «بدون تغییر» */
    public static function save(int $cid, array $values, int $userId): void
    {
        DB::tx(function () use ($cid, $values, $userId) {
            foreach (self::KEYS as $k => [, , $secret]) {
                if (!array_key_exists($k, $values)) {
                    continue;
                }
                $v = trim($values[$k]);
                if ($secret && $v === '') {
                    continue;
                }
                DB::exec('DELETE FROM integration_settings WHERE company_id = ? AND skey = ?', [$cid, $k]);
                DB::exec(
                    'INSERT INTO integration_settings (company_id, skey, svalue, is_secret, updated_by, updated_at) VALUES (?, ?, ?, ?, ?, ?)',
                    [$cid, $k, $secret ? Crypto::encrypt($v) : $v, $secret ? 1 : 0, $userId, date('Y-m-d H:i:s')]
                );
            }
        });
        unset(self::$cache[$cid]);
    }

    public static function clearSecret(int $cid, string $key): void
    {
        DB::exec('DELETE FROM integration_settings WHERE company_id = ? AND skey = ?', [$cid, $key]);
        unset(self::$cache[$cid]);
    }

    public static function secretIsSet(string $key, int $cid): bool
    {
        return self::get($key, $cid) !== '';
    }
}
