<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\SmsAccountService;
use App\Services\SmsManager;

/** حساب‌های پیامک پشتیبان برای failover امن. مجوز: integrations.manage (کلیدها محرمانه‌اند و دوباره نمایش داده نمی‌شوند). */
final class SmsAccountController extends Controller
{
    public function index(): void
    {
        $this->view('sms/accounts', [
            'title' => 'حساب‌های پیامک و failover', 'accounts' => SmsAccountService::list($this->cid()),
            'providers' => SmsAccountService::providers(), 'catalog' => \App\Services\Sms\SmsProviderRegistry::all(), 'fields' => SmsAccountService::FIELDS, 'common' => ['sms_otp_template' => 'کد/نام پترن کد تأیید', 'sms_otp_var' => 'نام متغیر کد'],
            'defaultDriver' => \App\Services\Integrations::get('sms_driver', $this->cid()),
            'health' => $this->health(),
        ], 'notifications');
    }

    /** @return array<string,array{state:string,stats:array}> کلید: 'default' یا شناسه‌ی حساب */
    private function health(): array
    {
        $cid = $this->cid();
        $out = [];
        $def = \App\Services\Integrations::get('sms_driver', $cid);
        if ($def !== '' && $def !== 'off') {
            $out['default'] = ['state' => \App\Services\SmsHealth::state($cid, null, $def), 'stats' => \App\Services\SmsHealth::stats($cid, null, $def)];
        }
        foreach (SmsAccountService::list($cid) as $a) {
            $out[(string) $a['id']] = ['state' => \App\Services\SmsHealth::state($cid, (int) $a['id'], (string) $a['provider']), 'stats' => \App\Services\SmsHealth::stats($cid, (int) $a['id'], (string) $a['provider'])];
        }
        return $out;
    }

    public function edit(array $p): void
    {
        $id = (int) $p['id'];
        $account = DB::one('SELECT id, provider, label, priority, allow_otp, is_active FROM sms_provider_accounts WHERE id = ? AND company_id = ?', [$id, $this->cid()]);
        if ($account === null) {
            $this->notFound();
        }
        $provider = (string) $account['provider'];
        $catalog = \App\Services\Sms\SmsProviderRegistry::all();
        $this->view('sms/account-form', [
            'title' => 'ویرایش حساب پیامک',
            'account' => $account,
            'providerLabel' => $catalog[$provider]['label'] ?? $provider,
            'fields' => SmsAccountService::fieldsFor($provider),
            'configured' => array_fill_keys(array_keys(SmsAccountService::settings($this->cid(), $id)), true),
        ], 'notifications');
    }

    public function update(array $p): void
    {
        $id = (int) $p['id'];
        try {
            SmsAccountService::update(
                $this->cid(),
                $id,
                $this->input('label'),
                (int) $this->input('priority', '10'),
                $this->input('allow_otp') === '1',
                $_POST
            );
        } catch (UserError $e) {
            $this->fail('/sms/accounts/' . $id . '/edit', [$e->getMessage()]);
        }
        Audit::log('sms.account_update', 'company', $this->cid(), ['id' => $id]);
        $this->flash('success', 'تنظیمات حساب پیامک ذخیره شد؛ کلیدهای قبلی فقط در صورت درخواست جایگزین یا پاک می‌شوند.');
        $this->redirect('/sms/accounts');
    }

    public function store(): void
    {
        try {
            SmsAccountService::create($this->cid(), (int) Auth::id(), $this->input('provider'), $this->input('label'), (int) $this->input('priority', '10'), $this->input('allow_otp') === '1', $_POST);
        } catch (UserError $e) {
            $this->fail('/sms/accounts', [$e->getMessage()]);
        }
        Audit::log('sms.account_create', 'company', $this->cid(), ['provider' => $this->input('provider')]);
        $this->flash('success', 'حساب افزوده شد. با «ارسال آزمایشی» همان حساب را بررسی کنید.');
        $this->redirect('/sms/accounts');
    }

    public function toggle(array $p): void
    {
        DB::exec('UPDATE sms_provider_accounts SET is_active = 1 - is_active WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]);
        Audit::log('sms.account_toggle', 'company', $this->cid(), ['id' => (int) $p['id']]);
        $this->redirect('/sms/accounts');
    }

    public function delete(array $p): void
    {
        DB::exec('DELETE FROM sms_provider_accounts WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]);
        Audit::log('sms.account_delete', 'company', $this->cid(), ['id' => (int) $p['id']]);
        $this->flash('success', 'حساب حذف شد (گزارش پیام‌های قبلی می‌ماند).');
        $this->redirect('/sms/accounts');
    }

    /** ارسال آزمایشی فقط از همین حساب (بدون failover) */
    public function test(array $p): void
    {
        $mobile = \App\Core\Fields::mobile($this->input('mobile'));
        if ($mobile === '') {
            $this->fail('/sms/accounts', ['شماره‌ی موبایل معتبر وارد کنید (مثال: 09121234567؛ با یا بدون صفر/‎+98 هم پذیرفته می‌شود).']);
        }
        if (!DB::scalar('SELECT 1 FROM sms_provider_accounts WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()])) {
            $this->notFound();
        }
        $o = SmsManager::send($this->cid(), $mobile, 'پیامک آزمایشی حساب پشتیبان', ['type' => 'test', 'user_id' => Auth::id(), 'only_account' => (int) $p['id']]);
        $o['ok'] ? $this->flash('success', 'حساب پیام را پذیرفت (شناسه‌ی گزارش #' . $o['id'] . ').') : $this->flash('error', 'ارسال ناموفق (' . (SmsManager::STATUS[$o['status']] ?? $o['status']) . '): ' . $o['error']);
        $this->redirect('/sms/accounts');
    }
}
