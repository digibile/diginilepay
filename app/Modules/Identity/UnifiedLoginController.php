<?php
declare(strict_types=1);

namespace App\Modules\Identity;

use App\Core\Auth;
use App\Core\Captcha;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\PortalService;
use App\Services\SiteService;

/**
 * ورود یکپارچه: همه از /login وارد می‌شوند. پیش‌فرض «حساب مشتری» (/portal) است؛
 * کارمندانِ دارای نقش فقط «هویتشان» شناخته می‌شود و برای ورود به پنل مدیریت باید در /manage/login رمز را دوباره وارد کنند.
 */
final class UnifiedLoginController extends Controller
{
    public function showLogin(): void
    {
        header('Cache-Control: no-store');
        if (Auth::check() || !empty($_SESSION['portal_cid']) || Auth::pendingStaff()) {
            $this->redirect('/');
        }
        $this->view('auth/unified', ['title' => 'ورود به سامانه'], 'login', 'auth');
    }

    public function login(): void
    {
        $ident = trim($this->input('ident'));
        $password = (string) ($_POST['password'] ?? '');
        if ($ident === '' || $password === '') {
            $this->fail('/login', ['موبایل یا نام کاربری و رمز عبور را وارد کنید.']);
        }
        if (!Captcha::verify('login', $this->input('captcha'))) {
            $_SESSION['_old'] = ['ident' => $ident];
            $this->fail('/login', ['کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.']);
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $mobile = PortalService::digitsOnly($ident);
        $isMobile = (bool) preg_match('/^09\d{9}$/', $mobile);

        // ابتدا کارمند (دارای محدودیت تلاش مشترک)، سپس مشتری؛ پیام خطا هرگز نمی‌گوید کدام نوع حساب وجود دارد
        $staff = Auth::checkPassword($isMobile ? $mobile : $ident, $password, $isMobile);
        $limited = is_string($staff) && str_starts_with($staff, 'تعداد');
        if ($limited) {
            $this->fail('/login', [$staff]);
        }
        $customer = null;
        if ($isMobile && !PortalService::tooManyPasswordFails($mobile, $ip)) {
            $customer = PortalService::loginByPassword($mobile, $password, $ip);
        }
        if (is_string($staff) && $customer === null) {
            $_SESSION['_old'] = ['ident' => $ident];
            $this->fail('/login', ['مشخصات یا رمز عبور صحیح نیست. اگر مشتری هستید و رمز ثابت ندارید، با «کد پیامکی» وارد شوید.']);
        }

        session_regenerate_id(true);
        unset($_SESSION['_csrf']);
        if (!is_string($staff)) {
            $u = DB::one('SELECT id, full_name, username, mobile, company_id FROM users WHERE id = ?', [$staff['id']]);
            Auth::rememberStaff((int) $staff['id'], (string) $u['full_name'], (string) $u['username']);
            $_SESSION['display_name'] = (string) $u['full_name'];
            // اگر همین شخص مشتری هم باشد (موبایل یکسان در شرکت سایت عمومی)، حساب مشتری هم باز می‌شود
            if ($customer === null && preg_match('/^09\d{9}$/', (string) $u['mobile'])) {
                $co = SiteService::company();
                $row = $co ? DB::one("SELECT id, company_id, full_name FROM customers WHERE company_id = ? AND mobile = ? AND status = 'active' ORDER BY id LIMIT 1", [$co['id'], $u['mobile']]) : null;
                if ($row) {
                    $customer = ['id' => (int) $row['id'], 'company_id' => (int) $row['company_id']];
                }
            }
            \App\Core\Audit::log('auth.identify', 'user', (int) $staff['id'], [], (int) $u['company_id']);
        }
        if ($customer !== null) {
            $name = is_string($staff) ? '' : (string) $_SESSION['display_name'];
            Auth::portalLogin($customer['id'], $customer['company_id'], $name);
        }
        $this->redirect('/'); // پس از ورود همه به صفحه‌ی اصلی سایت می‌روند؛ هدر دکمه‌ی حساب/مدیریت را نشان می‌دهد
    }

    /** صفحه‌ی خانه برای کارمندی که حساب مشتری ندارد: نام، نقش و دکمه‌ی ورود به پنل مدیریت. */
    public function me(): void
    {
        header('Cache-Control: no-store');
        $staff = Auth::pendingStaff();
        if (!$staff && Auth::check()) {
            $this->redirect('/dashboard');
        }
        if (!$staff) {
            $this->redirect(!empty($_SESSION['portal_cid']) ? '/portal' : '/login');
        }
        $u = DB::one("SELECT u.full_name, u.username, r.name AS role_name, c.name AS company_name FROM users u JOIN roles r ON r.id = u.role_id JOIN companies c ON c.id = u.company_id WHERE u.id = ? AND u.status = 'active'", [$staff['id']]);
        if (!$u) {
            Auth::logout();
            $this->redirect('/login');
        }
        $this->view('auth/me', ['title' => 'حساب من', 'u' => $u, 'hasPortal' => !empty($_SESSION['portal_cid'])], 'login', 'auth');
    }
}
