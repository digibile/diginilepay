<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Auth;
use App\Core\Captcha;
use App\Core\Controller;
use App\Core\UserError;
use App\Services\RegistrationService;

/** ثبت‌نام مشتری روی سایت عمومی (/register) با تأیید موبایل. */
final class RegisterController extends Controller
{
    public function form(): void
    {
        header('Cache-Control: no-store');
        if (Auth::check() || !empty($_SESSION['portal_cid'])) {
            $this->redirect('/');
        }
        $this->view('register/form', ['title' => 'ثبت‌نام', 'enabled' => RegistrationService::enabled()], 'portal-login', 'auth');
    }

    public function start(): void
    {
        $old = ['full_name' => $this->input('full_name'), 'national_code' => \App\Core\Fields::digits($this->input('national_code')), 'mobile' => \App\Core\Fields::digits($this->input('mobile'))];
        $pw = (string) ($_POST['password'] ?? '');
        $bad = [];
        $name = trim((string) preg_replace('/\s+/u', ' ', $old['full_name']));
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            $bad['full_name'] = 'نام و نام خانوادگی را کامل وارد کنید.';
        }
        if (!\App\Core\Validator::nationalCode($old['national_code'])) {
            $bad['national_code'] = $old['national_code'] === '' ? 'کد ملی را وارد کنید.' : 'کد ملی معتبر نیست (۱۰ رقم، فقط عدد).';
        }
        if (!\App\Core\Validator::mobile($old['mobile'])) {
            $bad['mobile'] = $old['mobile'] === '' ? 'شماره‌ی موبایل را وارد کنید.' : 'شماره‌ی موبایل معتبر نیست (مثال: 09121234567).';
        }
        if ($e = \App\Services\PortalService::passwordError($pw)) {
            $bad['password'] = $e;
        } elseif ($pw !== (string) ($_POST['password2'] ?? '')) {
            $bad['password2'] = 'رمز عبور و تکرار آن یکسان نیست.';
        }
        if ($this->input('consent') !== '1') {
            $bad['consent'] = 'پذیرش قوانین و شرایط استفاده لازم است.';
        }
        if (!Captcha::verify('register', $this->input('captcha'))) {
            $bad['captcha'] = 'کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.';
        }
        if ($bad) {
            $_SESSION['_old'] = $old;
            $this->failFields('/register', $bad);
        }
        try {
            RegistrationService::start($old['full_name'], $old['national_code'], $old['mobile'], $pw, $_SERVER['REMOTE_ADDR'] ?? '');
        } catch (UserError $e) {
            $this->fail('/register', [$e->getMessage()]);
        }
        $this->flash('success', 'اگر مشخصات قابل ثبت‌نام باشد، کد تأیید به موبایل شما پیامک شد.');
        $this->redirect('/register/verify');
    }

    public function resend(): void
    {
        try {
            RegistrationService::resend($_SERVER['REMOTE_ADDR'] ?? '');
            $this->flash('success', 'کد جدید ارسال شد.');
        } catch (UserError $e) {
            if (RegistrationService::pending() === null) {
                $this->fail('/register', [$e->getMessage()]);
            }
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/register/verify');
    }

    public function verifyForm(): void
    {
        header('Cache-Control: no-store');
        $p = RegistrationService::pending();
        if ($p === null) {
            $this->redirect('/register');
        }
        $this->view('register/verify', [
            'title' => 'تأیید موبایل', 'mobile' => $p['mobile'],
            'left' => max(0, (int) $p['exp'] - time()), 'wait' => max(0, RegistrationService::RESEND_WAIT - (time() - (int) $p['at'])),
        ], 'portal-login', 'auth');
    }

    public function verify(): void
    {
        if (RegistrationService::pending() === null) {
            $this->fail('/register', ['زمان ثبت‌نام به پایان رسید؛ دوباره شروع کنید.']);
        }
        $expired = RegistrationService::codeExpired();
        $c = RegistrationService::verify($this->input('code'));
        if ($c === null) {
            if (RegistrationService::pending() === null) {
                $this->fail('/register', ['ثبت‌نام انجام نشد. اگر قبلاً ثبت‌نام کرده‌اید وارد شوید یا رمز را بازیابی کنید.']);
            }
            $_SESSION['_ferr'] = ['code' => $expired ? 'کد منقضی شده است؛ «ارسال دوباره‌ی کد» را بزنید.' : 'کد اشتباه است.'];
            $this->fail('/register/verify', [$expired ? 'کد منقضی شده است.' : 'کد اشتباه است؛ دوباره بررسی کنید.']);
        }
        session_regenerate_id(true);
        Auth::portalLogin($c['id'], $c['company_id'], $c['name']);
        $this->flash('success', 'ثبت‌نام انجام شد؛ خوش آمدید.');
        $this->redirect('/');
    }
}
