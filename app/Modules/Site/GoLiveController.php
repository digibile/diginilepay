<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Env;
use App\Services\Integrations;

/** چک‌لیست راه‌اندازی: فقط می‌خواند و هیچ چیز را تغییر نمی‌دهد؛ هر مورد با پیوند به محل رفع. */
final class GoLiveController extends Controller
{
    /** @return list<array{group:string,label:string,state:string,note:string,link:?string}> state: ok|warn|bad */
    public static function checks(int $cid): array
    {
        $base = dirname(__DIR__, 3);
        $out = [];
        $add = static function (string $g, string $label, string $state, string $note, ?string $link = null) use (&$out): void {
            $out[] = ['group' => $g, 'label' => $label, 'state' => $state, 'note' => $note, 'link' => $link];
        };
        $url = (string) Env::get('APP_URL', '');
        $add('سرور', 'آدرس سایت (APP_URL) با https', str_starts_with($url, 'https://') ? 'ok' : 'bad', $url !== '' ? $url : 'تنظیم نشده؛ لینک پرداخت، وب‌هوک‌ها و پیامک نظرسنجی به آن نیاز دارند.');
        $add('سرور', 'حالت اشکال‌زدایی خاموش', Env::get('APP_DEBUG', '0') === '1' ? 'bad' : 'ok', 'APP_DEBUG در .env باید ۰ باشد.');
        $add('سرور', 'نصب‌کننده‌ی وب حذف شده', is_file($base . '/public/install.php') ? 'bad' : 'ok', 'فایل public/install.php را پاک کنید.');
        $notify = $base . '/storage/logs/notify.last';
        $age = is_file($notify) ? time() - (int) filemtime($notify) : null;
        $add('سرور', 'کرون ارسال پیامک/اعلان (bin/notify.php) فعال است', $age !== null && $age < 90000 ? 'ok' : 'bad', $age === null ? 'تا حالا اجرا نشده؛ کرون روزانه بسازید (DEPLOY.md).' : 'آخرین اجرا ' . intdiv($age, 3600) . ' ساعت پیش.');
        $bk = glob($base . '/storage/backups/backup-*.sql.gz') ?: [];
        $last = $bk ? max(array_map('filemtime', $bk)) : 0;
        $add('سرور', 'پشتیبان‌گیری خودکار', $last > time() - 3 * 86400 ? 'ok' : 'warn', $last ? 'آخرین پشتیبان ' . intdiv(time() - $last, 3600) . ' ساعت پیش.' : 'هنوز پشتیبانی گرفته نشده (bin/backup.php).');
        $add('سرور', 'به‌روزرسانی از پنل با کلید امضا', Env::get('UPDATE_ENABLED') === '1' ? (strlen((string) Env::get('UPDATE_SIGNING_KEY', '')) >= 32 ? 'ok' : 'bad') : 'ok', Env::get('UPDATE_ENABLED') === '1' ? 'فعال است؛ کلید امضا باید حداقل ۳۲ نویسه باشد.' : 'غیرفعال (امن‌ترین حالت).', '/updates');

        $sms = Integrations::get('sms_driver', $cid);
        $smsOk = $sms === 'log' ? 'warn' : ($sms !== 'off' && Integrations::secretIsSet('kavenegar_api_key', $cid) || !in_array($sms, ['off', 'kavenegar', 'log'], true));
        $add('ارتباطات', 'درایور پیامک', $smsOk === true ? 'ok' : ($smsOk === 'warn' ? 'warn' : 'bad'), $sms === 'off' ? 'خاموش؛ هیچ پیامکی ارسال نمی‌شود.' : ($sms === 'log' ? 'فقط ثبت در لاگ (آزمایشی).' : 'درایور: ' . $sms), '/integrations?tab=sms');
        $gw = Integrations::get('payment_gateway', $cid);
        $add('ارتباطات', 'درگاه پرداخت', $gw === 'zarinpal' && Integrations::secretIsSet('zarinpal_merchant_id', $cid) ? 'ok' : ($gw === 'none' ? 'warn' : 'bad'), $gw === 'none' ? 'غیرفعال؛ پرداخت آنلاین ممکن نیست.' : ($gw === 'sandbox' ? 'درگاه آزمایشی در تولید ممنوع است.' : 'درگاه: ' . $gw), '/integrations?tab=gateway');
        $add('ارتباطات', 'ایمیل (SMTP) تنظیم شده', Integrations::get('email_driver', $cid) !== 'off' ? 'ok' : 'warn', 'برای ارسال ایمیل لازم است.', '/integrations?tab=email');
        $add('ارتباطات', 'پاسخگوی صوتی / مرکز تلفن', Integrations::get('voice_enabled', $cid) === '1' || Integrations::get('navatel_enabled', $cid) === '1' ? 'ok' : 'warn', 'اختیاری؛ نیاز به کارهای سمت مرکز تلفن دارد (راهنمای /voice-calls/setup).', '/integrations?tab=voice');

        $weak = (int) DB::scalar('SELECT COUNT(*) FROM users WHERE company_id = ? AND status = ? AND last_login_at IS NULL', [$cid, 'active']);
        $add('حساب‌ها', 'کاربران فعالی که هنوز وارد نشده‌اند', $weak === 0 ? 'ok' : 'warn', $weak === 0 ? 'همه وارد شده‌اند.' : $weak . ' کاربر؛ اگر رمز اولیه‌ی seed هنوز عوض نشده، همین حالا عوض کنید.', '/users');
        $add('حساب‌ها', 'پایگاه‌داده‌ی مهاجرت‌ها به‌روز', (int) DB::scalar('SELECT COUNT(*) FROM schema_migrations') > 0 ? 'ok' : 'bad', 'تعداد مهاجرت اعمال‌شده: ' . (int) DB::scalar('SELECT COUNT(*) FROM schema_migrations'));
        return $out;
    }

    public function index(): void
    {
        $checks = self::checks($this->cid());
        $n = ['ok' => 0, 'warn' => 0, 'bad' => 0];
        foreach ($checks as $c) {
            $n[$c['state']]++;
        }
        $this->view('golive/index', ['custom' => \App\Services\ChecklistService::forRef($this->cid(), 'general', 0), 'title' => 'چک‌لیست راه‌اندازی', 'checks' => $checks, 'n' => $n], 'golive');
    }
}
