<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Env;
use App\Services\AiService;
use App\Services\Gateway\Gateways;
use App\Services\IntegrationCatalog as Cat;
use App\Services\Integrations;
use App\Services\MessengerService;
use App\Services\NotificationService;
use App\Services\SmsManager;

/**
 * تنظیمات ارتباطات (مجوز integrations.manage): پیامک، ایمیل، پیام‌رسان‌ها، هوش مصنوعی، تلفن، درگاه و تأیید دوم.
 * فرم و اعتبارسنجی از IntegrationCatalog ساخته می‌شود. کلیدها رمز می‌شوند و هرگز نمایش داده نمی‌شوند.
 */
final class IntegrationsController extends Controller
{
    private const FA = ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9'];

    public function form(): void
    {
        $cid = $this->cid();
        $vals = [];
        $src = [];
        $secretSet = [];
        foreach (Integrations::KEYS as $k => [, , $secret]) {
            $vals[$k] = $secret ? '' : Integrations::get($k, $cid);
            $src[$k] = Integrations::source($k, $cid);
            if ($secret) {
                $secretSet[$k] = Integrations::secretIsSet($k, $cid);
            }
        }
        $sections = Cat::sections();
        $tab = (string) ($_GET['tab'] ?? '');
        $tab = isset($sections[$tab]) ? $tab : (string) array_key_first($sections);
        $this->view('integrations/form', [
            'title' => 'تنظیمات ارتباطات', 'cid' => $cid, 'sections' => $sections, 'tab' => $tab, 'vals' => $vals, 'src' => $src, 'secretSet' => $secretSet,
            'status' => $this->status($cid), 'local' => Env::get('APP_ENV') === 'local', 'prod' => Env::get('APP_ENV') !== 'local',
            'aiUsed' => AiService::usedToday($cid, Auth::id()), 'appUrl' => (string) Env::get('APP_URL', ''),
        ], 'integrations');
    }

    /** @return array<string, array{0:bool,1:string}> بخش => [فعال؟، توضیح کوتاه] */
    private function status(int $cid): array
    {
        $ch = array_keys(MessengerService::channels($cid));
        $names = [];
        foreach ($ch as $c) {
            $names[] = MessengerService::CHANNELS[$c] ?? $c;
        }
        $emailOn = class_exists(\App\Services\EmailService::class) && method_exists(\App\Services\EmailService::class, 'enabled') && \App\Services\EmailService::enabled($cid);
        $voiceOn = Integrations::get('voice_enabled', $cid) === '1' && Integrations::get('voice_ai_mode', $cid) !== 'off';
        $areas = array_filter(explode(',', Integrations::get('ai_areas', $cid)));
        return [
            'sms' => [NotificationService::driver($cid) !== null, Integrations::SMS_DRIVERS[Integrations::get('sms_driver', $cid)] ?? '—'],
            'email' => [$emailOn, Integrations::EMAIL_DRIVERS[Integrations::get('email_driver', $cid)] ?? '—'],
            'messengers' => [$ch !== [], $names ? implode('، ', $names) : 'تنظیم نشده'],
            'ai' => [AiService::enabled($cid), AiService::enabled($cid) ? (Integrations::AI_DRIVERS[Integrations::get('ai_driver', $cid)] ?? '') . ' · ' . count($areas) . ' بخش' : 'غیرفعال'],
            'voice' => [$voiceOn, $voiceOn ? (Integrations::VOICE_MODES[Integrations::get('voice_ai_mode', $cid)] ?? '') : 'غیرفعال'],
            'gateway' => [Gateways::active($cid) !== null, Integrations::GATEWAYS[Integrations::get('payment_gateway', $cid)] ?? '—'],
        ];
    }

    public function save(): void
    {
        $cid = $this->cid();
        $local = Env::get('APP_ENV') === 'local';
        $errors = [];
        $out = [];
        $changedSecrets = [];
        foreach (Cat::fields() as $k => $f) {
            $label = Integrations::KEYS[$k][0];
            $type = $f['type'];
            $full = isset($_POST['tab']);   // فرم کامل: چک‌باکس‌های تیک‌نخورده یعنی خاموش
            if (in_array($type, ['multi', 'bool'], true) ? !$full && !isset($_POST[$k]) : !isset($_POST[$k])) {
                continue;
            }
            if ($type === 'multi') {
                $out[$k] = implode(',', array_values(array_intersect(array_keys($f['options']), array_map('strval', (array) ($_POST[$k] ?? [])))));
                continue;
            }
            if ($type === 'bool') {
                $on = $this->input($k) === '1';
                if ($on && !empty($f['local']) && !$local) {
                    $errors[] = '«' . $label . '» فقط در محیط توسعه مجاز است.';
                    $on = false;
                }
                $out[$k] = $on ? '1' : '0';
                continue;
            }
            $v = trim($this->input($k));
            if ($type === 'secret') {
                if ($v === '') {
                    continue;   // بدون تغییر
                }
                $changedSecrets[] = $k;
            }
            if ($type === 'number') {
                $v = strtr($v, self::FA);
                if ($v === '') {
                    $v = (string) Integrations::KEYS[$k][3];
                }
                $digits = !empty($f['money']) ? preg_replace('/[\s,٬]/u', '', $v) : $v;
                if (!preg_match('/^\d{1,15}$/', (string) $digits) || (int) $digits < ($f['min'] ?? 0) || (int) $digits > ($f['max'] ?? PHP_INT_MAX)) {
                    $errors[] = '«' . $label . '» باید عددی بین ' . ($f['min'] ?? 0) . ' تا ' . ($f['max'] ?? '…') . ' باشد.';
                    continue;
                }
                $out[$k] = (string) (int) $digits;
                continue;
            }
            if ($type === 'select') {
                if (!isset($f['options'][$v])) {
                    $errors[] = '«' . $label . '»: گزینه‌ی نامعتبر.';
                    continue;
                }
                if (in_array($v, Cat::LOCAL_ONLY, true) && !$local) {
                    $errors[] = '«' . $label . '»: گزینه‌ی آزمایشی فقط در محیط توسعه مجاز است.';
                    continue;
                }
                $out[$k] = $v;
                continue;
            }
            // text | secret | textarea
            $max = (int) ($f['max'] ?? ($type === 'textarea' ? 500 : 300));
            if ($v !== '' && (mb_strlen($v) > $max || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $v))) {
                $errors[] = '«' . $label . '» نامعتبر یا بیش از ' . $max . ' نویسه است.';
                continue;
            }
            if ($v !== '' && isset($f['pattern']) && !preg_match($f['pattern'], $v)) {
                $errors[] = 'قالب «' . $label . '» معتبر نیست.';
                continue;
            }
            if ($v !== '' && in_array($k, ['ai_base_url', 'ai_stt_base_url', 'ai_tts_base_url'], true) && !AiService::safeBase(rtrim($v, '/'))) {
                $errors[] = '«' . $label . '» باید https و میزبان عمومی باشد.';
                continue;
            }
            if ($k === 'voice_ari_url' && $v !== '' && !preg_match('#^https?://[A-Za-z0-9.\-]+(:\d{2,5})?(/[^\s]*)?$#', $v)) {
                $errors[] = 'آدرس ARI معتبر نیست.';
                continue;
            }
            $out[$k] = $k === 'ai_base_url' || str_ends_with($k, '_base_url') ? rtrim($v, '/') : $v;
        }
        // فیلدهای اجباری هر درایور
        foreach (Cat::sections() as $sec) {
            foreach ($sec['need'] ?? [] as $driverKey => $map) {
                $chosen = $out[$driverKey] ?? Integrations::get($driverKey, $cid);
                foreach ($map[$chosen] ?? [] as $need) {
                    $given = ($out[$need] ?? '') !== '' || (Integrations::KEYS[$need][2] ? Integrations::secretIsSet($need, $cid) : false) || (!Integrations::KEYS[$need][2] && !array_key_exists($need, $out) && Integrations::get($need, $cid) !== '');
                    if ($need === 'zibal_merchant' && ($out['zibal_sandbox'] ?? '0') === '1') {
                        $given = true;
                    }
                    if ($need === 'sms_twilio_sender' && $chosen === 'twilio' && (($out['sms_twilio_messaging_service_sid'] ?? '') !== '' || Integrations::get('sms_twilio_messaging_service_sid', $cid) !== '')) {
                        $given = true;
                    }
                    if (!$given) {
                        $errors[] = 'برای «' . (Cat::fields()[$driverKey]['options'][$chosen] ?? $chosen) . '»، «' . Integrations::KEYS[$need][0] . '» را وارد کنید.';
                    }
                }
            }
        }
        if (($out['payment_gateway'] ?? '') === 'zibal' && !isset($out['zibal_merchant']) && !Integrations::secretIsSet('zibal_merchant', $cid) && ($out['zibal_sandbox'] ?? '0') !== '1') {
            $errors[] = 'برای زیبال، مرچنت را وارد کنید (یا حالت آزمایشی را بزنید).';
        }
        $tab = (string) $this->input('tab');
        $back = '/integrations' . (isset(Cat::sections()[$tab]) ? '?tab=' . $tab : '');
        if ($errors) {
            $this->fail($back, array_values(array_unique($errors)));
        }
        $before = [];
        $changed = [];
        foreach ($out as $k => $v) {
            if (!Integrations::KEYS[$k][2] && Integrations::get($k, $cid) !== $v) {
                $changed[] = $k;
            }
        }
        foreach (['sms_driver', 'email_driver', 'payment_gateway', 'ai_driver', 'voice_provider'] as $dk) {
            $before[$dk] = Integrations::get($dk, $cid);
        }
        Integrations::save($cid, $out, Auth::id());
        // فقط نام فیلدهای تغییرکرده در لاگ می‌آید؛ هرگز مقدار محرمانه
        Audit::log('integrations.update', 'company', $cid, ['from' => $before, 'changed' => $changed, 'secrets_changed' => $changedSecrets]);
        $this->flash('success', 'تنظیمات ذخیره شد.');
        $this->redirect($back);
    }

    public function clear(): void
    {
        $k = $this->input('key');
        if (!isset(Integrations::KEYS[$k]) || !Integrations::KEYS[$k][2]) {
            $this->fail('/integrations', ['کلید نامعتبر است.']);
        }
        Integrations::clearSecret($this->cid(), $k);
        Audit::log('integrations.clear', 'company', $this->cid(), ['key' => $k]);
        $this->flash('success', 'مقدار ذخیره‌شده حذف شد (در صورت وجود، مقدار فایل .env به‌کار می‌رود).');
        $this->redirect('/integrations');
    }

    private function back(string $tab): string
    {
        return '/integrations?tab=' . $tab;
    }

    public function testSms(): void
    {
        $mobile = SmsManager::normalizeRecipient($this->input('test_sms'));
        if ($mobile === '') {
            $this->fail($this->back('sms'), ['شماره معتبر وارد کنید؛ ایران: 09121234567، بین‌المللی: +4915112345678.']);
        }
        $d = NotificationService::driver($this->cid());
        if (!$d) {
            $this->fail($this->back('sms'), ['درایور پیامک غیرفعال است؛ ابتدا تنظیمات را ذخیره کنید.']);
        }
        $o = SmsManager::send($this->cid(), $mobile, 'پیامک آزمایشی از سامانه', ['type' => 'test', 'user_id' => Auth::id()]);
        Audit::log('integrations.test_sms', 'company', $this->cid(), ['ok' => $o['ok'], 'status' => $o['status']]);
        $ref = (string) \App\Core\Database::scalar('SELECT provider_msg_id FROM sms_messages WHERE id = ?', [$o['id']]);
        $o['ok'] ? $this->flash('success', 'پیامک از سمت سرویس‌دهنده پذیرفته شد' . ($ref !== '' ? '؛ شناسه: ' . $ref : '') . ' (تحویل به گوشی در «گزارش ارسال» دیده می‌شود).') : $this->flash('error', 'ارسال ناموفق (' . (SmsManager::STATUS[$o['status']] ?? $o['status']) . '): ' . $o['error']);
        $this->redirect($this->back('sms'));
    }

    public function testOtp(): void
    {
        $mobile = SmsManager::normalizeRecipient($this->input('test_sms'));
        if ($mobile === '') {
            $this->fail($this->back('sms'), ['شماره معتبر وارد کنید؛ ایران: 09121234567، بین‌المللی: +4915112345678.']);
        }
        $d = NotificationService::driver($this->cid());
        if (!$d) {
            $this->fail($this->back('sms'), ['درایور پیامک غیرفعال است؛ ابتدا تنظیمات را ذخیره کنید.']);
        }
        $ok = NotificationService::sendOtp($d, $this->cid(), $mobile, 'کد آزمایشی', (string) random_int(100000, 999999), '');
        Audit::log('integrations.test_sms', 'company', $this->cid(), ['ok' => $ok, 'otp' => true]);
        $err = (string) \App\Core\Database::scalar("SELECT error_text FROM sms_messages WHERE company_id = ? AND recipient = ? AND msg_type = 'otp' ORDER BY id DESC LIMIT 1", [$this->cid(), $mobile]);
        $ok ? $this->flash('success', 'کد آزمایشی ارسال شد؛ نتیجه در «گزارش ارسال» ثبت شد.') : $this->flash('error', 'ارسال ناموفق: ' . ($err !== '' ? $err : 'خطای ارسال') . ' — پترن و نام متغیر را بررسی کنید.');
        $this->redirect($this->back('sms'));
    }

    public function testEmail(): void
    {
        $to = trim($this->input('test_email'));
        if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->fail($this->back('email'), ['آدرس ایمیل معتبر وارد کنید.']);
        }
        if (!class_exists(\App\Services\EmailService::class)) {
            $this->fail($this->back('email'), ['سرویس ایمیل هنوز نصب نشده است.']);
        }
        $r = \App\Services\EmailService::sendTest($this->cid(), $to);
        Audit::log('integrations.test_email', 'company', $this->cid(), ['ok' => $r['ok']]);
        $r['ok'] ? $this->flash('success', 'ایمیل آزمایشی ارسال شد.') : $this->flash('error', 'ارسال ناموفق: ' . $r['error']);
        $this->redirect($this->back('email'));
    }

    public function testNavatel(): void
    {
        [$ok, $msg] = \App\Services\Voice\NavatelService::testToken($this->cid());
        Audit::log('integrations.test_navatel', 'company', $this->cid(), ['ok' => $ok]);
        $this->flash($ok ? 'success' : 'error', $msg);
        $this->redirect($this->back('voice'));
    }

    public function testVoice(): void
    {
        if (!class_exists(\App\Services\Voice\VoiceService::class)) {
            $this->fail($this->back('voice'), ['سرویس تلفن هنوز نصب نشده است.']);
        }
        $r = \App\Services\Voice\VoiceService::selfTest($this->cid());
        Audit::log('integrations.test_voice', 'company', $this->cid(), ['ok' => $r['ok']]);
        $this->flash($r['ok'] ? 'success' : 'error', $r['message']);
        $this->redirect($this->back('voice'));
    }

    public function testGateway(): void
    {
        $g = Gateways::active($this->cid());
        if (!$g) {
            $this->fail($this->back('gateway'), ['درگاه فعال نیست؛ تنظیمات را ذخیره کنید.']);
        }
        $base = rtrim((string) Env::get('APP_URL', ''), '/');
        if ($base === '') {
            $this->fail($this->back('gateway'), ['برای آزمون درگاه، APP_URL را در فایل .env تنظیم کنید.']);
        }
        try {
            $r = $g->request(['amount' => 10000, 'id' => 0], $base . '/pay/return?t=test', 'آزمون اتصال درگاه');
            $ok = !empty($r['authority']);
        } catch (\Throwable) {
            $ok = false;
        }
        Audit::log('integrations.test_gateway', 'company', $this->cid(), ['ok' => $ok, 'gateway' => $g->name()]);
        $this->flash($ok ? 'success' : 'error', $ok ? 'اتصال به درگاه برقرار است (درخواست آزمایشی ساخته شد؛ مبلغی کسر نمی‌شود).' : 'اتصال به درگاه برقرار نشد؛ کلیدها و APP_URL را بررسی کنید.');
        $this->redirect($this->back('gateway'));
    }

    public function testMessenger(): void
    {
        $ch = MessengerService::channels($this->cid());
        if (!$ch) {
            $this->fail($this->back('messengers'), ['هیچ پیام‌رسانی کامل تنظیم نشده است (توکن و شناسه‌ی چت هر دو لازم است).']);
        }
        $ok = [];
        $bad = [];
        foreach ($ch as $name => [$t, $c]) {
            $r = MessengerService::send($name, $t, $c, 'پیام آزمایشی هشدار از سامانه');
            $r['ok'] ? $ok[] = MessengerService::CHANNELS[$name] ?? $name : $bad[] = MessengerService::CHANNELS[$name] ?? $name;
        }
        Audit::log('integrations.test_messenger', 'company', $this->cid(), ['ok' => $ok, 'failed' => $bad]);
        $ok && $this->flash('success', 'ارسال شد: ' . implode('، ', $ok));
        $bad && $this->flash('error', 'ناموفق: ' . implode('، ', $bad) . ' (جزئیات در storage/logs/gateway.log)');
        $this->redirect($this->back('messengers'));
    }

    public function testAi(): void
    {
        try {
            $r = AiService::generate($this->cid(), Auth::id(), 'test', 'write', ['instruction' => 'یک جمله‌ی خوش‌آمدگویی کوتاه']);
            Audit::log('integrations.test_ai', 'company', $this->cid(), ['ok' => true]);
            $this->flash('success', 'اتصال برقرار است. نمونه‌ی پاسخ: ' . $r['text']);
        } catch (\App\Core\UserError $e) {
            Audit::log('integrations.test_ai', 'company', $this->cid(), ['ok' => false]);
            $this->flash('error', $e->getMessage());
        }
        $this->redirect($this->back('ai'));
    }
}
