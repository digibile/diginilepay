<?php
declare(strict_types=1);

namespace App\Services;

/**
 * توصیف‌گر صفحه‌ی تنظیمات: بخش (تب) ← گروه ← فیلد. فرم و اعتبارسنجی ذخیره هر دو از همین‌جا ساخته می‌شوند.
 * نوع فیلد: select | text | secret | bool | textarea | number | multi.
 * show: فقط وقتی فیلد کنترل‌کننده یکی از مقدارها را دارد نمایش داده می‌شود (مثلاً ['sms_driver' => ['ippanel']]).
 * need: برای هر مقدارِ درایور، کلیدهایی که باید پر باشند (محرمانه‌ها اگر قبلاً ذخیره شده باشند کافی‌اند).
 * test: دکمه‌های آزمون اتصال همان بخش [برچسب، مسیر POST، آیکون، شرط فعال‌بودن].
 */
final class IntegrationCatalog
{
    public const LOCAL_ONLY = ['log', 'mock', 'sandbox'];

    /** @return array<string, array<string, mixed>> */
    public static function sections(): array
    {
        $I = Integrations::class;
        $smsProviders = static fn (string $p, array $fields): array => array_map(static fn ($f) => $f + ['show' => ['sms_driver' => [$p]]], $fields);
        return [
            'sms' => ['title' => 'پیامک', 'icon' => 'mail', 'groups' => [
                ['title' => 'سرویس‌دهنده‌ی پیامک', 'hint' => 'برای یادآوری اقساط، کد ورود، پیامک‌های دستی و خودکار. کلیدها رمز‌شده ذخیره می‌شوند و دوباره نمایش داده نمی‌شوند. یک سرویس پیش‌فرض انتخاب کنید؛ حساب‌های دیگر را از بخش حساب‌ها برای پشتیبان‌گیری و failover اضافه کنید.', 'fields' => array_merge([
                    ['key' => 'sms_driver', 'type' => 'select', 'options' => $I::SMS_DRIVERS],
                    ['key' => 'sms_quiet_from', 'type' => 'text', 'ltr' => true, 'pattern' => '/^([01]\d|2[0-3]):[0-5]\d$/', 'hint' => 'مثلاً 21:00. در بازه‌ی سکوت، پیامک «کمپین» ارسال نمی‌شود و بعد از پایان بازه فرستاده می‌شود. کد تأیید و یادآوری اقساط تحت تأثیر نیست. خالی = بدون محدودیت.'],
                    ['key' => 'sms_quiet_to', 'type' => 'text', 'ltr' => true, 'pattern' => '/^([01]\d|2[0-3]):[0-5]\d$/', 'hint' => 'مثلاً 08:00.'],
                    ['key' => 'csat_voice', 'type' => 'bool', 'hint' => 'پس از پایان تماس تلفنی (فقط اگر شماره‌ی موبایل مشتری مشخص باشد و «نظرسنجی پس از بسته‌شدن تیکت» روشن باشد) همان پیامک امتیازدهی فرستاده می‌شود. هزینه‌ی پیامک دارد.'],
                    ['key' => 'csat_days', 'type' => 'number', 'min' => 1, 'max' => 90],
                    ['key' => 'csat_enabled', 'type' => 'bool', 'hint' => 'پس از بسته‌شدن تیکت، پیامک حاوی پیوند امتیاز ۱ تا ۵ برای مشتری فرستاده می‌شود (نیاز به APP_URL).'],
                    ['key' => 'reminder_days', 'type' => 'number', 'min' => 1, 'max' => 30, 'hint' => 'پیامک یادآوری این‌قدر روز قبل از سررسید ساخته می‌شود.'],
                ],
                array_map(static fn ($f) => $f + ['show' => ['sms_driver' => ['kavenegar', 'ippanel', 'melipayamak', 'smsir', 'ghasedak', 'payamito']]], [
                    ['key' => 'sms_otp_template', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z_\-]{1,60}$/', 'hint' => 'پیامک کد تأیید (ورود، بازیابی رمز، ثبت‌نام) با پترن فرستاده می‌شود. کاوه‌نگار: نام قالب verify/lookup؛ sms.ir و ملی‌پیامک/پیامیتو: شناسه‌ی عددی؛ آی‌پی‌پنل: کد پترن؛ قاصدک: نام قالب. خالی = متن آزاد (ممکن است سرویس‌دهنده رد کند).'],
                    ['key' => 'sms_otp_template_login', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z_\-]{1,60}$/', 'hint' => 'پترن مخصوص «کد ورود» کاربران پنل. خالی = از پترن عمومی کد تأیید بالا استفاده می‌شود.'],
                    ['key' => 'sms_otp_template_reset', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z_\-]{1,60}$/', 'hint' => 'پترن مخصوص «کد بازیابی رمز». خالی = پترن عمومی کد تأیید.'],
                    ['key' => 'sms_otp_template_register', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z_\-]{1,60}$/', 'hint' => 'پترن مخصوص «کد ثبت‌نام / ورود مشتری در پرتال». خالی = پترن عمومی کد تأیید.'],
                    ['key' => 'sms_otp_var', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z_]{1,30}$/', 'hint' => 'نام متغیری که در متن پترن برای کد گذاشته‌اید (مثلاً %code% ← code). کاوه‌نگار همیشه token است. ملی‌پیامک/پیامیتو فقط مقدار را می‌فرستد.'],
                ]),
                $smsProviders('kavenegar', [
                    ['key' => 'kavenegar_api_key', 'type' => 'secret', 'wide' => true, 'pattern' => '/^[0-9A-Za-z=+\/_\-]{10,200}$/'],
                    ['key' => 'sms_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z+\-]{3,20}$/', 'hint' => 'شماره‌ی خط فرستنده (اختیاری).'],
                ]),
                $smsProviders('ippanel', [['key' => 'sms_ippanel_key', 'type' => 'secret', 'wide' => true], ['key' => 'sms_ippanel_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z+\-]{3,20}$/']]),
                $smsProviders('melipayamak', [['key' => 'sms_melipayamak_user', 'type' => 'text', 'ltr' => true], ['key' => 'sms_melipayamak_pass', 'type' => 'secret'], ['key' => 'sms_melipayamak_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z+\-]{3,20}$/']]),
                $smsProviders('smsir', [['key' => 'sms_smsir_key', 'type' => 'secret', 'wide' => true], ['key' => 'sms_smsir_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z+\-]{3,20}$/']]),
                $smsProviders('ghasedak', [['key' => 'sms_ghasedak_key', 'type' => 'secret', 'wide' => true], ['key' => 'sms_ghasedak_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z+\-]{3,20}$/']]),
                $smsProviders('payamito', [['key' => 'sms_payamito_user', 'type' => 'text', 'ltr' => true], ['key' => 'sms_payamito_pass', 'type' => 'secret'], ['key' => 'sms_payamito_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z+\-]{3,20}$/']]),
                $smsProviders('magfa', [['key' => 'sms_magfa_user', 'type' => 'text', 'ltr' => true], ['key' => 'sms_magfa_pass', 'type' => 'secret'], ['key' => 'sms_magfa_domain', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z.\-_]{1,60}$/'], ['key' => 'sms_magfa_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z+\-]{3,20}$/']]),
                $smsProviders('twilio', [
                    ['key' => 'sms_twilio_account_sid', 'type' => 'text', 'ltr' => true, 'pattern' => '/^AC[0-9a-fA-F]{32}$/'],
                    ['key' => 'sms_twilio_auth_token', 'type' => 'secret', 'wide' => true],
                    ['key' => 'sms_twilio_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[+0-9A-Za-z_-]{3,40}$/'],
                    ['key' => 'sms_twilio_messaging_service_sid', 'type' => 'text', 'ltr' => true, 'pattern' => '/^MG[0-9a-fA-F]{32}$/', 'hint' => 'در صورت استفاده از Messaging Service، این مقدار جایگزین شماره فرستنده می‌شود.'],
                ]),
                $smsProviders('vonage', [
                    ['key' => 'sms_vonage_api_key', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[A-Za-z0-9]{8}$/'],
                    ['key' => 'sms_vonage_api_secret', 'type' => 'secret'],
                    ['key' => 'sms_vonage_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z+_-]{3,20}$/'],
                ]),
                $smsProviders('infobip', [
                    ['key' => 'sms_infobip_base_url', 'type' => 'text', 'ltr' => true, 'wide' => true, 'pattern' => '#^https://[A-Za-z0-9.-]+$#', 'hint' => 'Base URL اختصاصی حساب، بدون مسیر /sms؛ مانند https://xxxx.api.infobip.com'],
                    ['key' => 'sms_infobip_api_key', 'type' => 'secret', 'wide' => true],
                    ['key' => 'sms_infobip_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z+_-]{3,20}$/'],
                ]),
                $smsProviders('plivo', [
                    ['key' => 'sms_plivo_auth_id', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[A-Z0-9]{20,40}$/'],
                    ['key' => 'sms_plivo_auth_token', 'type' => 'secret'],
                    ['key' => 'sms_plivo_sender', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[+0-9A-Za-z_-]{3,20}$/'],
                ]),
                $smsProviders('custom', [['key' => 'sms_custom_url', 'type' => 'text', 'ltr' => true, 'wide' => true, 'pattern' => '#^https://[^\s]{4,300}$#', 'hint' => 'فقط https. بدنه: {"to":"0912…","text":"…"}'], ['key' => 'sms_custom_token', 'type' => 'secret']]))],
            ], 'need' => ['sms_driver' => [
                'kavenegar' => ['kavenegar_api_key'], 'ippanel' => ['sms_ippanel_key'], 'melipayamak' => ['sms_melipayamak_user', 'sms_melipayamak_pass'], 'smsir' => ['sms_smsir_key'],
                'ghasedak' => ['sms_ghasedak_key'], 'payamito' => ['sms_payamito_user', 'sms_payamito_pass'], 'magfa' => ['sms_magfa_user', 'sms_magfa_pass', 'sms_magfa_domain'], 'twilio' => ['sms_twilio_account_sid', 'sms_twilio_auth_token', 'sms_twilio_sender'], 'vonage' => ['sms_vonage_api_key', 'sms_vonage_api_secret', 'sms_vonage_sender'], 'infobip' => ['sms_infobip_base_url', 'sms_infobip_api_key', 'sms_infobip_sender'], 'plivo' => ['sms_plivo_auth_id', 'sms_plivo_auth_token', 'sms_plivo_sender'], 'custom' => ['sms_custom_url'],
            ]], 'test' => [['label' => 'ارسال پیامک آزمایشی', 'action' => '/integrations/test-sms', 'icon' => 'mail', 'input' => ['mobile', 'شماره‌ی موبایل', '09121234567'], 'on' => 'sms'], ['label' => 'ارسال آزمایشی کد تأیید (پترن)', 'action' => '/integrations/test-otp', 'icon' => 'lock', 'input' => ['mobile', 'شماره‌ی موبایل', '09121234567'], 'on' => 'sms']],
            'links' => [['label' => 'قالب‌های پیامک', 'url' => '/sms-templates'], ['label' => 'گزارش پیامک‌ها', 'url' => '/notifications']]],

            'email' => ['title' => 'ایمیل', 'icon' => 'mail', 'groups' => [
                ['title' => 'ارسال ایمیل (SMTP)', 'hint' => 'با هر سرویس ایمیل سازمانی یا میزبانی (Gmail، Zoho، Mailgun، هاست خودتان و…) کار می‌کند. رمز رمز‌شده ذخیره می‌شود.', 'fields' => [
                    ['key' => 'email_driver', 'type' => 'select', 'options' => $I::EMAIL_DRIVERS],
                    ['key' => 'email_smtp_host', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[A-Za-z0-9.\-]{3,120}$/', 'show' => ['email_driver' => ['smtp']]],
                    ['key' => 'email_smtp_port', 'type' => 'number', 'min' => 1, 'max' => 65535, 'show' => ['email_driver' => ['smtp']]],
                    ['key' => 'email_smtp_secure', 'type' => 'select', 'options' => ['tls' => 'STARTTLS (پورت 587)', 'ssl' => 'SSL/TLS (پورت 465)', 'none' => 'بدون رمزنگاری (فقط شبکه‌ی داخلی)'], 'show' => ['email_driver' => ['smtp']]],
                    ['key' => 'email_smtp_user', 'type' => 'text', 'ltr' => true, 'show' => ['email_driver' => ['smtp']]],
                    ['key' => 'email_smtp_pass', 'type' => 'secret', 'show' => ['email_driver' => ['smtp']]],
                ]],
                ['title' => 'مشخصات فرستنده', 'fields' => [
                    ['key' => 'email_from', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/'],
                    ['key' => 'email_from_name', 'type' => 'text'],
                    ['key' => 'email_reply_to', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[^@\s]+@[^@\s]+\.[^@\s]{2,}$/'],
                    ['key' => 'email_signature', 'type' => 'textarea', 'wide' => true, 'max' => 500],
                ]],
            ], 'need' => ['email_driver' => ['smtp' => ['email_smtp_host', 'email_from']]],
            'test' => [['label' => 'ارسال ایمیل آزمایشی', 'action' => '/integrations/test-email', 'icon' => 'mail', 'input' => ['email', 'آدرس ایمیل گیرنده', 'you@example.com'], 'on' => 'email']]],

            'messengers' => ['title' => 'پیام‌رسان‌ها', 'icon' => 'zap', 'groups' => [
                ['title' => 'پیام‌رسان‌های ایرانی', 'hint' => 'هشدار رویدادها به گروه/کانال کارکنان. متن هشدار فقط نوع رویداد و شماره‌ی رکورد را دارد (بدون نام یا موبایل مشتری).', 'fields' => [
                    ['key' => 'msg_bale_token', 'type' => 'secret', 'pattern' => '/^[0-9]{3,12}:[0-9A-Za-z_\-]{10,100}$/'], ['key' => 'msg_bale_chat', 'type' => 'text', 'ltr' => true, 'pattern' => '/^(@[A-Za-z0-9_]{3,64}|-?[0-9]{3,20})$/'],
                    ['key' => 'msg_eitaa_token', 'type' => 'secret', 'pattern' => '/^[0-9A-Za-z:_\-]{8,120}$/'], ['key' => 'msg_eitaa_chat', 'type' => 'text', 'ltr' => true, 'pattern' => '/^(@[A-Za-z0-9_]{3,64}|-?[0-9]{3,20})$/'],
                    ['key' => 'msg_rubika_token', 'type' => 'secret', 'pattern' => '/^[0-9A-Za-z:_\-]{8,120}$/'], ['key' => 'msg_rubika_chat', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z@_\-]{3,64}$/'],
                    ['key' => 'msg_igap_token', 'type' => 'secret', 'pattern' => '/^[0-9A-Za-z:_\-]{8,120}$/'], ['key' => 'msg_igap_chat', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z@_\-]{3,64}$/'],
                ]],
                ['title' => 'پیام‌رسان‌های خارجی', 'fields' => [
                    ['key' => 'msg_telegram_token', 'type' => 'secret', 'pattern' => '/^[0-9]{3,12}:[0-9A-Za-z_\-]{10,100}$/'], ['key' => 'msg_telegram_chat', 'type' => 'text', 'ltr' => true, 'pattern' => '/^(@[A-Za-z0-9_]{3,64}|-?[0-9]{3,20})$/'],
                    ['key' => 'msg_whatsapp_token', 'type' => 'secret', 'pattern' => '/^[0-9A-Za-z_\-]{20,400}$/'], ['key' => 'msg_whatsapp_phone_id', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9]{5,25}$/'],
                    ['key' => 'msg_whatsapp_chat', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9]{8,16}$/'],
                    ['key' => 'msg_whatsapp_template', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[a-z0-9_]{1,512}$/', 'hint' => 'در Meta Business یک قالب با یک متغیر در بدنه ({{1}}) بسازید و تأیید بگیرید؛ بدون قالب فقط در پنجره‌ی ۲۴ ساعته‌ی گفتگو پیام می‌رسد.'],
                    ['key' => 'msg_whatsapp_lang', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[a-z]{2}(_[A-Z]{2})?$/', 'hint' => 'مثل fa یا en_US؛ باید با زبان قالب تأییدشده یکی باشد.'],
                    ['key' => 'msg_slack_url', 'type' => 'secret', 'wide' => true, 'pattern' => '#^https://hooks\.slack\.com/[^\s]{10,200}$#'],
                    ['key' => 'msg_discord_url', 'type' => 'secret', 'wide' => true, 'pattern' => '#^https://(discord|discordapp)\.com/api/webhooks/[^\s]{10,200}$#'],
                    ['key' => 'msg_teams_url', 'type' => 'secret', 'wide' => true, 'pattern' => '#^https://[A-Za-z0-9.\-]+/[^\s]{10,500}$#'],
                ]],
                ['title' => 'رویدادهای هشدار', 'fields' => [
                    ['key' => 'msg_events', 'type' => 'multi', 'options' => \App\Services\MessengerService::EVENTS, 'wide' => true],
                    ['key' => 'msg_log', 'type' => 'bool', 'local' => true],
                ]],
            ], 'test' => [['label' => 'آزمون پیام‌رسان‌ها', 'action' => '/integrations/test-messenger', 'icon' => 'zap', 'on' => 'msg']]],

            'ai' => ['title' => 'هوش مصنوعی', 'icon' => 'zap', 'groups' => [
                ['title' => 'مدل زبانی (دستیار نوشتن و اپراتور هوشمند)', 'hint' => 'کنار فیلدهای متنی دکمه‌ی «تولید با هوش مصنوعی» ظاهر می‌شود. شماره‌ی موبایل و کد ملی پیش از ارسال به سرویس بیرونی ماسک می‌شود؛ هیچ‌چیز خودکار ارسال یا ذخیره نمی‌شود.', 'fields' => [
                    ['key' => 'ai_driver', 'type' => 'select', 'options' => $I::AI_DRIVERS],
                    ['key' => 'ai_model', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z._:\/\-]{2,80}$/', 'hint' => 'خالی = مدل پیش‌فرض سرویس.', 'show' => ['ai_driver' => ['anthropic', 'openai', 'gemini']]],
                    ['key' => 'ai_api_key', 'type' => 'secret', 'wide' => true, 'pattern' => '/^[0-9A-Za-z=+\/_\-.]{10,300}$/', 'show' => ['ai_driver' => ['anthropic', 'openai', 'gemini']]],
                    ['key' => 'ai_base_url', 'type' => 'text', 'ltr' => true, 'wide' => true, 'show' => ['ai_driver' => ['openai']], 'hint' => 'OpenAI، OpenRouter، AvalAI، GapGPT و هر سرویس سازگار؛ فقط https.'],
                    ['key' => 'ai_tone', 'type' => 'select', 'options' => $I::AI_TONES],
                    ['key' => 'ai_daily_limit', 'type' => 'number', 'min' => 1, 'max' => 500],
                    ['key' => 'ai_brand_note', 'type' => 'textarea', 'wide' => true, 'max' => 300],
                ]],
                ['title' => 'بخش‌هایی که هوش مصنوعی در آن‌ها فعال است', 'hint' => 'برای هر بخش انتخاب کنید دکمه‌ی هوش مصنوعی نمایش داده شود یا آن بخش فقط دستی باشد.', 'fields' => [
                    ['key' => 'ai_areas', 'type' => 'multi', 'options' => AiService::AREAS, 'wide' => true],
                ]],
                ['title' => 'گفتار به متن و متن به گفتار', 'hint' => 'برای پاسخگوی صوتی تلفن و رونویسی مکالمه‌ها. هر سرویس سازگار با OpenAI (مسیرهای /audio/transcriptions و /audio/speech) قابل استفاده است؛ اگر خالی بماند از همان آدرس و کلید مدل زبانی استفاده می‌شود.', 'fields' => [
                    ['key' => 'ai_stt_base_url', 'type' => 'text', 'ltr' => true, 'wide' => true], ['key' => 'ai_stt_key', 'type' => 'secret'], ['key' => 'ai_stt_model', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z._:\/\-]{2,80}$/'],
                    ['key' => 'ai_tts_base_url', 'type' => 'text', 'ltr' => true, 'wide' => true], ['key' => 'ai_tts_key', 'type' => 'secret'], ['key' => 'ai_tts_model', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z._:\/\-]{2,80}$/'],
                    ['key' => 'ai_tts_voice', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9A-Za-z._\-]{2,60}$/'],
                ]],
            ], 'need' => ['ai_driver' => ['anthropic' => ['ai_api_key'], 'openai' => ['ai_api_key'], 'gemini' => ['ai_api_key']]],
            'test' => [['label' => 'آزمون هوش مصنوعی', 'action' => '/integrations/test-ai', 'icon' => 'zap', 'on' => 'ai']]],

            'voice' => ['title' => 'تلفن و پاسخگوی صوتی', 'icon' => 'phone', 'groups' => [
                ['title' => 'اتصال به مرکز تلفن (VoIP)', 'hint' => 'تماس‌های ورودی به اپراتور هوشمند می‌رسد: صدای مشتری ضبط و به متن تبدیل می‌شود، هوش مصنوعی پاسخ می‌نویسد و به صدا تبدیل می‌کند. بدون سرویس هوش مصنوعی و مرکز تلفن واقعی فقط حالت شبیه‌ساز کار می‌کند.', 'fields' => [
                    ['key' => 'voice_enabled', 'type' => 'bool'],
                    ['key' => 'voice_provider', 'type' => 'select', 'options' => $I::VOICE_PROVIDERS],
                    ['key' => 'voice_secret', 'type' => 'secret', 'wide' => true, 'pattern' => '/^[0-9A-Za-z_\-]{16,100}$/', 'show' => ['voice_provider' => ['webhook', 'asterisk_ari']], 'hint' => 'مرکز تلفن باید این توکن را در هدر Authorization: Bearer بفرستد.'],
                    ['key' => 'voice_ari_url', 'type' => 'text', 'ltr' => true, 'wide' => true, 'show' => ['voice_provider' => ['asterisk_ari']]],
                    ['key' => 'voice_ari_user', 'type' => 'text', 'ltr' => true, 'show' => ['voice_provider' => ['asterisk_ari']]],
                    ['key' => 'voice_ari_pass', 'type' => 'secret', 'show' => ['voice_provider' => ['asterisk_ari']]],
                ]],
                ['title' => 'مشخصات خط و مرکز تلفن (برای راهنمای نصب)', 'hint' => 'فقط برای ساخت خودکار تنظیمات آماده در «راهنمای نصب»؛ هیچ رمز SIP در سامانه ذخیره نمی‌شود (رمز خط را مستقیم در مرکز تلفن بگذارید).', 'fields' => [
                    ['key' => 'voice_pbx_type', 'type' => 'select', 'options' => $I::PBX_TYPES],
                    ['key' => 'voice_pbx_host', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[A-Za-z0-9.\-]{3,120}$/'],
                    ['key' => 'voice_did', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9+]{3,20}$/'],
                ]],
                ['title' => 'تلفن نرم‌افزاری درون مرورگر (WebRTC)', 'hint' => 'کارکنان از پنل با میکروفون مرورگر تماس بگیرند/پاسخ دهند. به مرکز تلفن با WSS و WebRTC فعال و فایل sip.js نیاز دارد (راهنمای نصب را ببینید). رمز داخلی فقط برای کاربران دارای مجوز «تلفن نرم‌افزاری» به مرورگر داده می‌شود.', 'fields' => [
                    ['key' => 'voice_webrtc_wss', 'type' => 'text', 'ltr' => true, 'wide' => true, 'pattern' => '#^wss://[A-Za-z0-9.\-]+(:\d{2,5})?(/[A-Za-z0-9._~/\-]*)?$#'],
                    ['key' => 'voice_webrtc_domain', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[A-Za-z0-9.\-]{3,120}$/'],
                    ['key' => 'voice_webrtc_ext', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[A-Za-z0-9._\-]{1,40}$/'],
                    ['key' => 'voice_webrtc_pass', 'type' => 'secret'],
                    ['key' => 'voice_webrtc_stun', 'type' => 'text', 'ltr' => true, 'pattern' => '/^stuns?:[A-Za-z0-9.\-]+(:\d{2,5})?$/', 'hint' => 'مثل stun:stun.example.com:3478؛ خالی = بدون STUN (فقط شبکه‌ی داخلی).'],
                ]],
                ['title' => 'مرکز تلفن ابری نواتل (متاما) — رویداد تماس و Click-to-dial', 'hint' => 'نواتل رویداد تماس‌ها را به آدرس زیر POST می‌کند (هدر ApiKey = کلید پایین). تماس ورودی بی‌پاسخ خودکار در «صف پیگیری تماس» ثبت می‌شود. توجه: این API پاسخ زنده با هوش مصنوعی نمی‌دهد؛ برای آن راهنمای نصب تلفن را ببینید.',
                 'info' => [['label' => 'آدرس وب‌هوک برای نواتل', 'tpl' => '{app}/api/navatel/{cid}/Voip/Call']], 'fields' => [
                    ['key' => 'navatel_enabled', 'type' => 'bool'],
                    ['key' => 'navatel_base', 'type' => 'text', 'ltr' => true, 'wide' => true, 'pattern' => '#^https://[A-Za-z0-9.\\-]+(:\\d{2,5})?$#', 'hint' => 'پیش‌فرض https://matama-net.ir؛ فقط https.'],
                    ['key' => 'navatel_cb_enabled', 'type' => 'bool'],
                    ['key' => 'navatel_cb_hours', 'type' => 'number', 'min' => 1, 'max' => 168],
                    ['key' => 'navatel_webhook_key', 'gen' => true, 'type' => 'secret', 'wide' => true, 'pattern' => '/^[0-9A-Za-z_\\-]{16,100}$/', 'hint' => 'یک رشته‌ی تصادفی ۱۶ تا ۱۰۰ نویسه‌ی لاتین بسازید و همین را به نواتل بدهید تا در هدر ApiKey بفرستد.'],
                    ['key' => 'navatel_token', 'type' => 'secret', 'wide' => true, 'pattern' => '/^[0-9A-Za-z_.\\-]{8,300}$/', 'hint' => 'توکنی که نواتل برای API (Authorization) می‌دهد.'],
                    ['key' => 'navatel_from', 'type' => 'text', 'ltr' => true, 'pattern' => '/^\\d{2,15}$/'],
                    ['key' => 'navatel_admin', 'type' => 'text', 'ltr' => true, 'pattern' => '/^\\d{4,15}$/'],
                    ['key' => 'navatel_sms_missed', 'type' => 'bool'],
                    ['key' => 'navatel_missed_text', 'type' => 'textarea', 'wide' => true, 'max' => 300, 'hint' => 'فقط {company} مجاز است.'],
                ]],
                ['title' => 'رفتار اپراتور', 'fields' => [
                    ['key' => 'voice_cb_enabled', 'type' => 'bool'],
                    ['key' => 'voice_cb_hours', 'type' => 'number', 'min' => 1, 'max' => 168],
                    ['key' => 'voice_ai_mode', 'type' => 'select', 'options' => $I::VOICE_MODES],
                    ['key' => 'voice_lang', 'type' => 'select', 'options' => ['fa' => 'فارسی', 'en' => 'انگلیسی', 'ar' => 'عربی']],
                    ['key' => 'voice_max_turns', 'type' => 'number', 'min' => 1, 'max' => 30],
                    ['key' => 'voice_human_number', 'type' => 'text', 'ltr' => true, 'pattern' => '/^[0-9+]{3,20}$/'],
                    ['key' => 'voice_greeting', 'type' => 'textarea', 'wide' => true, 'max' => 400],
                    ['key' => 'voice_kb', 'type' => 'textarea', 'wide' => true, 'max' => 3000, 'hint' => 'ساعت کاری، قوانین، پاسخ پرسش‌های پرتکرار… هوش مصنوعی فقط بر پایه‌ی همین متن و اطلاعات مشتری احرازشده پاسخ می‌دهد.'],
                ]],
                ['title' => 'ضبط و نگهداری', 'fields' => [
                    ['key' => 'voice_record', 'type' => 'bool'],
                    ['key' => 'voice_record_notice', 'type' => 'textarea', 'wide' => true, 'max' => 300],
                    ['key' => 'voice_retention_days', 'type' => 'number', 'min' => 1, 'max' => 365],
                ]],
            ], 'test' => [['label' => 'آزمون گفتار ↔ متن (شبیه‌ساز)', 'action' => '/integrations/test-voice', 'icon' => 'phone', 'on' => 'voice'], ['label' => 'آزمون اتصال به نواتل (توکن API)', 'action' => '/integrations/test-navatel', 'icon' => 'zap', 'on' => 'voice']],
            'links' => [['label' => 'تلفن نرم‌افزاری (Softphone)', 'url' => '/softphone'], ['label' => 'راهنمای نصب و اتصال تلفن', 'url' => '/voice-calls/setup'], ['label' => 'گزارش تماس‌ها', 'url' => '/voice-calls']]],

            'gateway' => ['title' => 'درگاه پرداخت', 'icon' => 'wallet', 'groups' => [
                ['title' => 'درگاه پرداخت آنلاین', 'hint' => 'برای پرداخت آنلاین قسط و شارژ کیف پول از لینک پرداخت. پیش از فعال‌سازی عملیاتی با حالت آزمایشی (sandbox) امتحان کنید.', 'fields' => [
                    ['key' => 'payment_gateway', 'type' => 'select', 'options' => $I::GATEWAYS],
                    ['key' => 'zarinpal_sandbox', 'type' => 'bool', 'show' => ['payment_gateway' => ['zarinpal']]],
                    ['key' => 'zarinpal_merchant_id', 'type' => 'secret', 'wide' => true, 'pattern' => '/^[0-9a-fA-F\-]{36}$/', 'show' => ['payment_gateway' => ['zarinpal']]],
                    ['key' => 'zibal_sandbox', 'type' => 'bool', 'show' => ['payment_gateway' => ['zibal']]],
                    ['key' => 'zibal_merchant', 'type' => 'secret', 'wide' => true, 'pattern' => '/^[0-9A-Za-z\-_]{4,80}$/', 'show' => ['payment_gateway' => ['zibal']]],
                    ['key' => 'idpay_sandbox', 'type' => 'bool', 'show' => ['payment_gateway' => ['idpay']]],
                    ['key' => 'idpay_api_key', 'type' => 'secret', 'wide' => true, 'pattern' => '/^[0-9A-Za-z\-_]{8,80}$/', 'show' => ['payment_gateway' => ['idpay']]],
                ]],
            ], 'need' => ['payment_gateway' => ['zarinpal' => ['zarinpal_merchant_id'], 'idpay' => ['idpay_api_key']]],
            'test' => [['label' => 'آزمون درگاه', 'action' => '/integrations/test-gateway', 'icon' => 'wallet', 'on' => 'gw']]],

            'approvals' => ['title' => 'تأیید دومرحله‌ای', 'icon' => 'shield', 'groups' => [
                ['title' => 'عملیات حساس', 'hint' => 'عملیات حساس پس از ثبت منتظر تأیید کاربر دیگری (مجوز «تأیید دومرحله‌ای») می‌ماند.', 'fields' => [
                    ['key' => 'approve_block', 'type' => 'bool'], ['key' => 'approve_journal_reverse', 'type' => 'bool'],
                    ['key' => 'approve_refund_above', 'type' => 'number', 'min' => 0, 'max' => 999999999999999, 'money' => true, 'hint' => '0 یعنی غیرفعال.'],
                    ['key' => 'approve_settle_above', 'type' => 'number', 'min' => 0, 'max' => 999999999999999, 'money' => true, 'hint' => '0 یعنی غیرفعال.'],
                ]],
            ]],
        ];
    }

    /** نگاشت کلید → توصیف فیلد (برای اعتبارسنجی ذخیره). */
    public static function fields(): array
    {
        $out = [];
        foreach (self::sections() as $sec) {
            foreach ($sec['groups'] as $g) {
                foreach ($g['fields'] as $f) {
                    $out[$f['key']] = $f;
                }
            }
        }
        return $out;
    }
}
