<?php
declare(strict_types=1);

namespace App\Modules\Identity;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Captcha;
use App\Core\Controller;
use App\Core\UserError;
use App\Core\Validator;
use App\Core\Database as DB;
use App\Services\MfaService;
use App\Services\StaffOtpService as Otp;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        // کارمندی که با ورود یکپارچه شناخته شده، بدون رمز دوباره وارد پنل می‌شود
        $r = Auth::enterPanel();
        if ($r === Auth::MFA_PENDING) {
            $this->redirect('/login/mfa');
        }
        if ($r === 'ok') {
            $this->redirect('/dashboard');
        }
        $mode = $this->input('mode') === 'otp' ? 'otp' : 'password';
        $this->view('auth/login', ['title' => 'ورود به پنل مدیریت', 'mode' => $mode, 'staff' => Auth::pendingStaff()], 'login', 'auth');
    }

    public function login(): void
    {
        $username = mb_strtolower($this->input('username'));
        $password = (string) ($_POST['password'] ?? '');
        if ($username === '' || $password === '') {
            $this->fail('/manage/login', ['نام کاربری و رمز عبور را وارد کنید.']);
        }
        if (!Captcha::verify('login', $this->input('captcha'))) {
            $_SESSION['_old'] = ['username' => $username];
            $this->flash('error', 'کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.');
            $this->redirect('/manage/login');
        }
        $error = Auth::attempt($username, $password);
        if ($error === Auth::MFA_PENDING) {
            $this->redirect('/login/mfa');
        }
        if ($error !== null) {
            $_SESSION['_old'] = ['username' => $username];
            $this->flash('error', $error);
            $this->redirect('/manage/login');
        }
        $this->redirect('/dashboard');
    }

    public function showMfa(): void
    {
        if (Auth::check()) {
            $this->redirect('/dashboard');
        }
        if (Auth::pendingMfaUser() === null) {
            $this->redirect('/manage/login');
        }
        $this->view('auth/mfa', ['title' => 'تأیید دومرحله‌ای'], 'login', 'auth');
    }

    public function verifyMfa(): void
    {
        $p = Auth::pendingMfaUser();
        if ($p === null) {
            $this->flash('error', 'زمان تأیید به پایان رسید؛ دوباره وارد شوید.');
            $this->redirect('/manage/login');
        }
        if (MfaService::failedRecently($p['username']) >= MfaService::MAX_FAILS) {
            unset($_SESSION['mfa_uid'], $_SESSION['mfa_user'], $_SESSION['mfa_at']);
            $this->flash('error', 'تعداد تلاش‌های ناموفق زیاد است. چند دقیقه بعد دوباره تلاش کنید.');
            $this->redirect('/manage/login');
        }
        if (!MfaService::verifyLogin($p['id'], $this->input('code'))) {
            MfaService::recordFail($p['username']);
            $this->flash('error', 'کد تأیید یا کد بازیابی صحیح نیست.');
            $this->redirect('/login/mfa');
        }
        Auth::completeLogin($p['id']);
        $this->redirect('/dashboard');
    }

    public function logout(): void
    {
        Audit::log('auth.logout', 'user', Auth::id());
        Auth::logout();
        $this->redirect('/login');
    }

    // ---------- ورود با کد پیامکی ----------

    public function otpSend(): void
    {
        $ident = trim($this->input('ident'));
        if ($ident === '') {
            $this->fail('/manage/login?mode=otp', ['نام کاربری یا شماره‌ی موبایل را وارد کنید.']);
        }
        if (!Captcha::verify('otp', $this->input('captcha'))) {
            $_SESSION['_old'] = ['ident' => $ident];
            $this->fail('/manage/login?mode=otp', ['کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.']);
        }
        $this->sendOtp($ident, 'login', '/manage/login?mode=otp', '/login/otp');
    }

    public function otpForm(): void
    {
        $s = $this->otpSession('login');
        $this->view('auth/otp', ['title' => 'ورود با کد پیامکی', 'purpose' => 'login', 'ident' => $s['ident'], 'wait' => $s['wait'], 'masked' => $s['masked']], 'login', 'auth');
    }

    public function otpVerify(): void
    {
        $s = $this->otpSession('login');
        if ($this->tooManyFails($s['ident'])) {
            $this->fail('/manage/login?mode=otp', ['تعداد تلاش‌های ناموفق زیاد است. چند دقیقه بعد دوباره تلاش کنید.']);
        }
        $u = Otp::verify($s['ident'], 'login', $this->input('code'));
        if (!$u) {
            DB::exec('INSERT INTO login_attempts (username, ip, success, attempted_at) VALUES (?, ?, 0, ?)', [mb_strtolower($s['ident']), $_SERVER['REMOTE_ADDR'] ?? '', date('Y-m-d H:i:s')]);
            $this->fail('/login/otp', ['کد وارد‌شده صحیح نیست یا منقضی شده است.']);
        }
        unset($_SESSION['_otp']);
        $r = Auth::loginByOtp((int) $u['id'], (string) $u['username']);
        $this->redirect($r === Auth::MFA_PENDING ? '/login/mfa' : '/dashboard');
    }

    // ---------- بازیابی رمز عبور ----------

    public function forgotForm(): void
    {
        $this->view('auth/forgot', ['title' => 'بازیابی رمز عبور'], 'login', 'auth');
    }

    public function forgotSend(): void
    {
        $ident = trim($this->input('ident'));
        if ($ident === '') {
            $this->fail('/forgot', ['نام کاربری یا شماره‌ی موبایل را وارد کنید.']);
        }
        if (!Captcha::verify('forgot', $this->input('captcha'))) {
            $_SESSION['_old'] = ['ident' => $ident];
            $this->fail('/forgot', ['کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.']);
        }
        $this->sendOtp($ident, 'reset', '/forgot', '/forgot/verify');
    }

    public function resetForm(): void
    {
        $s = $this->otpSession('reset');
        $this->view('auth/otp', ['title' => 'تعیین رمز جدید', 'purpose' => 'reset', 'ident' => $s['ident'], 'wait' => $s['wait'], 'masked' => $s['masked']], 'login', 'auth');
    }

    public function resetApply(): void
    {
        $s = $this->otpSession('reset');
        $pass = (string) ($_POST['password'] ?? '');
        if ($pass !== (string) ($_POST['password2'] ?? '')) {
            $this->fail('/forgot/verify', ['رمز جدید و تکرار آن یکسان نیست.']);
        }
        if ($e = Validator::password($pass)) {
            $this->fail('/forgot/verify', [$e]);
        }
        if ($this->tooManyFails($s['ident'])) {
            $this->fail('/forgot', ['تعداد تلاش‌های ناموفق زیاد است. چند دقیقه بعد دوباره تلاش کنید.']);
        }
        $u = Otp::verify($s['ident'], 'reset', $this->input('code'));
        if (!$u) {
            DB::exec('INSERT INTO login_attempts (username, ip, success, attempted_at) VALUES (?, ?, 0, ?)', [mb_strtolower($s['ident']), $_SERVER['REMOTE_ADDR'] ?? '', date('Y-m-d H:i:s')]);
            $this->fail('/forgot/verify', ['کد وارد‌شده صحیح نیست یا منقضی شده است.']);
        }
        DB::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($pass, PASSWORD_DEFAULT), $u['id']]);
        Audit::log('auth.password_reset', 'user', (int) $u['id'], [], (int) $u['company_id']);
        unset($_SESSION['_otp']);
        $this->flash('success', 'رمز عبور تغییر کرد؛ با رمز جدید وارد شوید.');
        $this->redirect('/manage/login');
    }

    /** ارسال دوباره (فقط با CSRF و محدودیت ۶۰ ثانیه‌ای سمت سرور) */
    public function otpResend(): void
    {
        $purpose = $this->input('purpose') === 'reset' ? 'reset' : 'login';
        $s = $this->otpSession($purpose);
        $back = $purpose === 'reset' ? '/forgot/verify' : '/login/otp';
        $this->sendOtp($s['ident'], $purpose, $back, $back);
    }

    private function sendOtp(string $ident, string $purpose, string $failTo, string $next): never
    {
        try {
            Otp::request($ident, $purpose, $_SERVER['REMOTE_ADDR'] ?? '');
        } catch (UserError $e) {
            $this->fail($failTo, [$e->getMessage()]);
        }
        $_SESSION['_otp'] = ['ident' => $ident, 'purpose' => $purpose, 'at' => time()];
        $this->flash('success', 'اگر حساب فعالی با این مشخصات وجود داشته باشد، کد پیامکی ارسال شد.');
        $this->redirect($next);
    }

    /** @return array{ident:string,wait:int,masked:string} */
    private function otpSession(string $purpose): array
    {
        $s = $_SESSION['_otp'] ?? null;
        if (!$s || ($s['purpose'] ?? '') !== $purpose || time() - (int) $s['at'] > 1800) {
            unset($_SESSION['_otp']);
            $this->redirect($purpose === 'reset' ? '/forgot' : '/manage/login?mode=otp');
        }
        $u = Otp::findUser((string) $s['ident']);
        $m = $u ? (string) $u['mobile'] : '';
        return ['ident' => (string) $s['ident'], 'wait' => $u ? Otp::waitSeconds((int) $u['id'], $purpose) : 0, 'masked' => strlen($m) === 11 ? substr($m, 0, 4) . '***' . substr($m, 7) : '09*********'];
    }

    private function tooManyFails(string $ident): bool
    {
        $since = date('Y-m-d H:i:s', time() - Auth::WINDOW_SECONDS);
        $byUser = (int) DB::scalar('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND attempted_at >= ? AND username = ?', [$since, mb_strtolower($ident)]);
        $byIp = (int) DB::scalar('SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND attempted_at >= ? AND ip = ?', [$since, $_SERVER['REMOTE_ADDR'] ?? '']);
        return $byUser >= Auth::MAX_FAILS || $byIp >= Auth::MAX_FAILS_PER_IP;
    }
}
