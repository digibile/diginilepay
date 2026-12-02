<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Services\RegistrationService;
use App\Core\Audit;
use App\Core\Captcha;
use App\Core\Controller;
use App\Core\UserError;
use App\Core\Validator;
use App\Services\PaymentLinkService;
use App\Services\PortalService;

/** پرتال مشتری (جدا از ورود کارکنان): نشست جدا با کلید portal_cid و ورود با پیامک. */
final class PortalController extends Controller
{
    private function me(): ?array
    {
        $cid = (int) ($_SESSION['portal_cid'] ?? 0);
        $co = (int) ($_SESSION['portal_co'] ?? 0);
        if ($cid <= 0 || ($_SESSION['portal_at'] ?? 0) < time() - 3600 * 4) {
            unset($_SESSION['portal_cid'], $_SESSION['portal_co'], $_SESSION['portal_at']);
            return null;
        }
        if (!\App\Core\Database::scalar("SELECT 1 FROM customers WHERE id = ? AND company_id = ? AND status = 'active'", [$cid, $co])) {
            unset($_SESSION['portal_cid'], $_SESSION['portal_co'], $_SESSION['portal_at']); // مشتری مسدود شده
            return null;
        }
        return ['id' => $cid, 'company_id' => $co];
    }

    private function guard(): array
    {
        header('Cache-Control: no-store');
        return $this->me() ?? $this->redirect('/login');
    }

    public function loginForm(): void
    {
        header('Cache-Control: no-store');
        if ($this->me()) {
            $this->redirect('/portal');
        }
        $mode = $this->input('mode') === 'otp' ? 'otp' : 'password';
        $this->view('portal/login', ['title' => 'ورود مشتریان', 'step' => 'mobile', 'mobile' => '', 'enabled' => PortalService::enabled(), 'mode' => $mode], 'portal-login', 'auth');
    }

    /** ورود با موبایل و رمز ثابت */
    public function passwordLogin(): void
    {
        $mobile = PortalService::digitsOnly($this->input('mobile'));
        if (!preg_match('/^09\d{9}$/', $mobile) || ($_POST['password'] ?? '') === '') {
            $this->fail('/portal/login', ['موبایل و رمز عبور را وارد کنید.']);
        }
        if (!Captcha::verify('portal', $this->input('captcha'))) {
            $_SESSION['_old'] = ['mobile' => $mobile];
            $this->fail('/portal/login', ['کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.']);
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        if (PortalService::tooManyPasswordFails($mobile, $ip)) {
            $this->fail('/portal/login', ['تعداد تلاش‌های ناموفق زیاد است. چند دقیقه بعد دوباره تلاش کنید.']);
        }
        $c = PortalService::loginByPassword($mobile, (string) $_POST['password'], $ip);
        if (!$c) {
            $_SESSION['_old'] = ['mobile' => $mobile];
            $this->fail('/portal/login', ['موبایل یا رمز عبور صحیح نیست. اگر رمز ثابت ندارید با «کد پیامکی» وارد شوید.']);
        }
        session_regenerate_id(true);
        \App\Core\Auth::portalLogin($c['id'], $c['company_id']);
        $this->redirect('/');
    }

    public function forgotForm(): void
    {
        header('Cache-Control: no-store');
        $this->view('portal/forgot', ['title' => 'بازیابی رمز عبور', 'enabled' => PortalService::enabled()], 'portal-login', 'auth');
    }

    public function forgotSend(): void
    {
        $mobile = $this->input('mobile');
        if (!Captcha::verify('portal', $this->input('captcha'))) {
            $this->fail('/portal/forgot', ['کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.']);
        }
        try {
            PortalService::requestCode($mobile, $_SERVER['REMOTE_ADDR'] ?? '', 'کد بازیابی رمز');
        } catch (UserError $e) {
            $this->fail('/portal/forgot', [$e->getMessage()]);
        }
        $_SESSION['portal_mobile'] = PortalService::digitsOnly($mobile);
        $_SESSION['portal_sent_at'] = time();
        $_SESSION['portal_flow'] = 'reset';
        $this->flash('success', 'اگر این شماره در سامانه ثبت باشد، کد بازیابی پیامک شد.');
        $this->redirect('/portal/reset');
    }

    public function resetForm(): void
    {
        header('Cache-Control: no-store');
        $mobile = (string) ($_SESSION['portal_mobile'] ?? '');
        if ($mobile === '' || ($_SESSION['portal_flow'] ?? '') !== 'reset') {
            $this->redirect('/portal/forgot');
        }
        $this->view('portal/reset', ['title' => 'تعیین رمز جدید', 'mobile' => $mobile, 'wait' => max(0, PortalService::RESEND_SECONDS - (time() - (int) ($_SESSION['portal_sent_at'] ?? 0)))], 'portal-login', 'auth');
    }

    public function resetApply(): void
    {
        $mobile = (string) ($_SESSION['portal_mobile'] ?? '');
        if ($mobile === '' || ($_SESSION['portal_flow'] ?? '') !== 'reset') {
            $this->redirect('/portal/forgot');
        }
        $pass = (string) ($_POST['password'] ?? '');
        if ($pass !== (string) ($_POST['password2'] ?? '')) {
            $this->fail('/portal/reset', ['رمز جدید و تکرار آن یکسان نیست.']);
        }
        if ($e = PortalService::passwordError($pass)) {
            $this->fail('/portal/reset', [$e]);
        }
        $c = PortalService::verify($mobile, $this->input('code'));
        if (!$c) {
            $this->fail('/portal/reset', ['کد اشتباه یا منقضی است.']);
        }
        PortalService::setPassword($c['company_id'], $c['id'], $pass);
        unset($_SESSION['portal_mobile'], $_SESSION['portal_flow']);
        $this->flash('success', 'رمز عبور تغییر کرد؛ با رمز جدید وارد شوید.');
        $this->redirect('/portal/login');
    }

    /** تعیین یا تغییر رمز ثابت از داخل پروفایل (پس از ورود) */
    public function passwordSave(): void
    {
        $me = $this->guard();
        $hash = \App\Core\Database::scalar('SELECT portal_password_hash FROM customers WHERE id = ? AND company_id = ?', [$me['id'], $me['company_id']]);
        if ($hash && !password_verify((string) ($_POST['current'] ?? ''), (string) $hash)) {
            $this->fail('/portal/profile', ['رمز فعلی صحیح نیست.']);
        }
        $pass = (string) ($_POST['password'] ?? '');
        if ($pass !== (string) ($_POST['password2'] ?? '')) {
            $this->fail('/portal/profile', ['رمز جدید و تکرار آن یکسان نیست.']);
        }
        if ($e = PortalService::passwordError($pass)) {
            $this->fail('/portal/profile', [$e]);
        }
        PortalService::setPassword($me['company_id'], $me['id'], $pass);
        $this->flash('success', $hash ? 'رمز عبور تغییر کرد.' : 'رمز عبور ثابت تعیین شد؛ از این پس می‌توانید با موبایل و رمز هم وارد شوید.');
        $this->redirect('/portal/profile');
    }

    public function sendCode(): void
    {
        $mobile = $this->input('mobile');
        if (!Captcha::verify('portal', $this->input('captcha'))) {
            $this->fail('/portal/login', ['کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.']);
        }
        try {
            PortalService::requestCode($mobile, $_SERVER['REMOTE_ADDR'] ?? '');
        } catch (UserError $e) {
            $this->fail('/portal/login', [$e->getMessage()]);
        }
        $_SESSION['portal_mobile'] = preg_replace('/\D/', '', strtr($mobile, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']));
        $_SESSION['portal_sent_at'] = time();
        unset($_SESSION['portal_flow']);
        $this->flash('success', 'اگر این شماره در سامانه ثبت باشد، کد ورود پیامک شد.');
        $this->redirect('/portal/code');
    }

    public function codeForm(): void
    {
        header('Cache-Control: no-store');
        $mobile = (string) ($_SESSION['portal_mobile'] ?? '');
        if ($mobile === '') {
            $this->redirect('/portal/login');
        }
        $this->view('portal/login', ['title' => 'کد ورود', 'step' => 'code', 'mobile' => $mobile, 'enabled' => true, 'wait' => max(0, PortalService::RESEND_SECONDS - (time() - (int) ($_SESSION['portal_sent_at'] ?? 0)))], 'portal-login', 'auth');
    }

    public function verify(): void
    {
        $mobile = (string) ($_SESSION['portal_mobile'] ?? '');
        $c = $mobile !== '' ? PortalService::verify($mobile, $this->input('code')) : null;
        if (!$c) {
            $this->fail('/portal/code', ['کد اشتباه یا منقضی است.']);
        }
        session_regenerate_id(true);
        unset($_SESSION['portal_mobile']);
        \App\Core\Auth::portalLogin($c['id'], $c['company_id']);
        $this->redirect('/');
    }

    public function home(): void
    {
        $me = $this->guard();
        $d = PortalService::overview($me['company_id'], $me['id']);
        $this->view('portal/home', ['title' => 'حساب من', 'logo' => \App\Services\MediaService::url($me['company_id'], 'logo')] + $d, 'portal', 'portal');
    }

    /** پروفایل من: مشتری فقط اطلاعات تماس، شغلی، بانکی و فرد معرف خود را ویرایش می‌کند (نام، کد ملی و موبایل فقط توسط کارکنان). */
    private const SELF_EDIT = ['email', 'phone', 'province', 'city', 'postal_code', 'address', 'employment_type', 'job_title', 'employer', 'monthly_income', 'bank_name', 'iban', 'emergency_name', 'emergency_mobile', 'emergency_relation'];

    private static function selfSpec(): array
    {
        $full = \App\Services\ProfileSpecs::customer();
        $out = [];
        foreach ($full as $title => $fields) {
            $keep = array_values(array_map(static function ($f) {
                if (in_array($f[0], RegistrationService::REQUIRED_PROFILE, true)) {
                    $f[3] = ($f[3] ?? []) + ['req' => true];
                    unset($f[3]['default']);
                }
                return $f;
            }, array_filter($fields, static fn ($f) => in_array($f[0], self::SELF_EDIT, true))));
            if ($keep) {
                $out[$title] = $keep;
            }
        }
        return $out;
    }

    public function profile(): void
    {
        $me = $this->guard();
        $c = \App\Core\Database::one('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$me['id'], $me['company_id']]) ?? $this->notFound();
        $this->view('portal/profile', ['title' => 'پروفایل من', 'c' => $c, 'spec' => self::selfSpec(), 'logo' => \App\Services\MediaService::url($me['company_id'], 'logo')], 'portal', 'portal');
    }

    public function profileSave(): void
    {
        $me = $this->guard();
        $c = \App\Core\Database::one('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$me['id'], $me['company_id']]) ?? $this->notFound();
        [$errors, $data] = \App\Core\Fields::collect(self::selfSpec(), $_POST);
        if (!empty($data['emergency_mobile']) && $data['emergency_mobile'] === $c['mobile']) {
            $errors['emergency_mobile'] = 'موبایل فرد معرف نباید با موبایل خودتان یکسان باشد.';
        }
        if ($errors) {
            $this->failFields('/portal/profile', $errors);
        }
        $sets = [];
        $vals = [];
        foreach ($data as $k => $v) {
            $sets[] = "$k = ?";
            $vals[] = $v;
        }
        \App\Core\Database::exec('UPDATE customers SET ' . implode(', ', $sets) . ', updated_at = ? WHERE id = ? AND company_id = ?', [...$vals, date('Y-m-d H:i:s'), $me['id'], $me['company_id']]);
        \App\Core\Audit::log('customer.self_update', 'customer', (int) $me['id'], ['changes' => array_keys(\App\Core\Audit::diff($c, $data, array_keys($data))), 'source' => 'portal'], $me['company_id']);
        $this->flash('success', 'اطلاعات شما ذخیره شد.');
        $this->redirect(isset($_GET['next']) && $_GET['next'] === 'apply' && RegistrationService::profileMissing((int) $me['id'], (int) $me['company_id']) === [] ? '/#apply' : '/portal/profile');
    }

    public function loan(array $p): void
    {
        $me = $this->guard();
        $l = \App\Core\Database::one('SELECT l.*, pl.name AS plan_name FROM loans l JOIN loan_plans pl ON pl.id = l.plan_id WHERE l.id = ? AND l.company_id = ? AND l.customer_id = ?', [$p['id'], $me['company_id'], $me['id']]) ?? $this->notFound();
        $sched = \App\Core\Database::all('SELECT seq, due_date, principal_part, interest_part, amount, paid_amount, status FROM installments WHERE loan_id = ? AND company_id = ? ORDER BY seq', [$l['id'], $me['company_id']]);
        $this->view('portal/loan', ['title' => 'تسهیلات #' . fa((string) $l['id']), 'l' => $l, 'sched' => $sched, 'logo' => \App\Services\MediaService::url($me['company_id'], 'logo')], 'portal', 'portal');
    }

    public function history(): void
    {
        $me = $this->guard();
        $db = \App\Core\Database::class;
        $this->view('portal/history', [
            'title' => 'گردش حساب و پرداخت‌ها',
            'wallet' => $db::all('SELECT type, amount, balance_after, created_at FROM wallet_transactions WHERE company_id = ? AND customer_id = ? ORDER BY id DESC LIMIT 100', [$me['company_id'], $me['id']]),
            'payments' => $db::all('SELECT kind, amount, status, ref_id, paid_at, created_at FROM payment_requests WHERE company_id = ? AND customer_id = ? ORDER BY id DESC LIMIT 100', [$me['company_id'], $me['id']]),
            'logo' => \App\Services\MediaService::url($me['company_id'], 'logo'),
        ], 'portal', 'portal');
    }

    /** ساخت لینک پرداخت برای قسط یا شارژ توسط خود مشتری و هدایت به صفحه‌ی پرداخت */
    public function pay(): void
    {
        $me = $this->guard();
        $kind = $this->input('kind') === 'topup' ? 'topup' : 'installment';
        $amount = Validator::amount($this->input('amount')) ?? 0;
        try {
            $sys = PortalService::systemUserId($me['company_id']);
            $instId = $kind === 'installment' ? (int) $this->input('installment_id') : null;
            if ($kind === 'topup' && ($amount < 100000 || $amount > 500000000)) {
                throw new UserError('مبلغ شارژ باید بین 100٬000 و 500٬000٬000 ریال باشد.');
            }
            $r = PaymentLinkService::create($me['company_id'], $kind, $me['id'], $instId, $amount, $sys, 'ایجادشده توسط مشتری از پرتال');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/portal');
        }
        $this->redirect('/pay?t=' . $r['token']);
    }

    private const T_CATS = ['general' => 'عمومی', 'loan' => 'تسهیلات', 'payment' => 'پرداخت', 'order' => 'سفارش', 'complaint' => 'شکایت'];

    private function myTicket(array $me, int $id): array
    {
        return \App\Core\Database::one('SELECT * FROM tickets WHERE id = ? AND company_id = ? AND customer_id = ?', [$id, $me['company_id'], $me['id']]) ?? $this->notFound();
    }

    public function documents(): void
    {
        $me = $this->guard();
        $rows = \App\Core\Database::all('SELECT doc_type, original, status, reject_reason, created_at FROM customer_documents WHERE company_id = ? AND customer_id = ? ORDER BY id DESC LIMIT 50', [$me['company_id'], $me['id']]);
        $this->view('portal/documents', ['title' => 'مدارک من', 'rows' => $rows, 'missing' => \App\Services\DocumentService::missing((int) $me['company_id'], (int) $me['id']), 'logo' => \App\Services\MediaService::url($me['company_id'], 'logo')], 'portal', 'portal');
    }

    public function documentStore(): void
    {
        $me = $this->guard();
        $cid = (int) $me['company_id'];
        if ((int) \App\Core\Database::scalar("SELECT COUNT(*) FROM customer_documents WHERE company_id = ? AND customer_id = ? AND source = 'portal' AND created_at >= ?", [$cid, $me['id'], date('Y-m-d 00:00:00')]) >= 10) {
            $this->fail('/portal/documents', ['سقف بارگذاری مدرک در روز (10 فایل) تمام شده است.']);
        }
        try {
            $files = \App\Services\TicketFileService::validate($_FILES['files'] ?? null);
            $n = \App\Services\DocumentService::store($cid, (int) $me['id'], $this->input('doc_type'), $files, 0, 'portal');
            \App\Services\MessengerService::alert($cid, 'ticket', 'مدرک جدید از پرتال مشتری در انتظار بررسی است — /documents');
            $this->flash('success', 'مدرک شما ثبت شد و پس از بررسی نتیجه همین‌جا نمایش داده می‌شود.');
        } catch (\App\Core\UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/portal/documents');
    }

    public function tickets(): void
    {
        $me = $this->guard();
        $rows = \App\Core\Database::all('SELECT id, subject, category, status, updated_at FROM tickets WHERE company_id = ? AND customer_id = ? ORDER BY updated_at DESC LIMIT 50', [$me['company_id'], $me['id']]);
        $cb = \App\Core\Database::all("SELECT id, status, due_at, created_at FROM callbacks WHERE company_id = ? AND customer_id = ? AND reason LIKE ? ORDER BY id DESC LIMIT 5", [$me['company_id'], $me['id'], self::CB_PREFIX . '%']);
        $this->view('portal/tickets', ['title' => 'پشتیبانی', 'cb' => $cb, 'cbWin' => self::CB_WINDOWS, 'rows' => $rows, 'cats' => self::T_CATS, 'logo' => \App\Services\MediaService::url($me['company_id'], 'logo')], 'portal', 'portal');
    }

    private const CB_PREFIX = 'درخواست تماس از پورتال مشتری';
    private const CB_WINDOWS = ['2' => 'تا ۲ ساعت آینده', '24' => 'تا فردا', '72' => 'ظرف ۳ روز'];

    /** مشتری درخواست تماس می‌دهد؛ در همان «صف پیگیری تماس» کارکنان می‌نشیند. یک درخواست باز در هر زمان و سقف ۳ در روز. */
    public function callbackStore(): void
    {
        $me = $this->guard();
        $win = $this->input('window', '24');
        $note = mb_substr($this->input('note'), 0, 300);
        $db = \App\Core\Database::class;
        $cust = $db::one('SELECT mobile FROM customers WHERE id = ? AND company_id = ?', [$me['id'], $me['company_id']]);
        $phone = preg_replace('/\D/', '', (string) ($cust['mobile'] ?? '')) ?? '';
        $errors = [];
        if (!isset(self::CB_WINDOWS[$win])) {
            $errors[] = 'بازه‌ی تماس نامعتبر است.';
        }
        if ($phone === '') {
            $errors[] = 'شماره‌ی موبایل شما ثبت نشده است؛ از پروفایل تکمیل کنید.';
        }
        if ($db::scalar("SELECT 1 FROM callbacks WHERE company_id = ? AND customer_id = ? AND status = 'open' AND reason LIKE ?", [$me['company_id'], $me['id'], self::CB_PREFIX . '%'])) {
            $errors[] = 'درخواست تماس باز دارید؛ پس از تماس همکاران می‌توانید دوباره درخواست دهید.';
        }
        if ((int) $db::scalar('SELECT COUNT(*) FROM callbacks WHERE company_id = ? AND customer_id = ? AND reason LIKE ? AND created_at >= ?', [$me['company_id'], $me['id'], self::CB_PREFIX . '%', date('Y-m-d 00:00:00')]) >= 3) {
            $errors[] = 'سقف درخواست تماس در روز (۳ مورد) تمام شده است.';
        }
        if ($errors) {
            $this->fail('/portal/tickets', $errors);
        }
        $now = date('Y-m-d H:i:s');
        $db::insert('INSERT INTO callbacks (company_id, call_id, customer_id, phone, reason, assignee_id, due_at, status, created_by, created_at) VALUES (?, NULL, ?, ?, ?, NULL, ?, ?, NULL, ?)', [$me['company_id'], $me['id'], $phone, mb_substr(self::CB_PREFIX . ' (' . self::CB_WINDOWS[$win] . ')' . ($note !== '' ? ': ' . $note : ''), 0, 500), date('Y-m-d H:i:s', time() + (int) $win * 3600), 'open', $now]);
        $this->flash('success', 'درخواست تماس ثبت شد؛ همکاران ما با شما تماس می‌گیرند.');
        $this->redirect('/portal/tickets');
    }

    public function ticketStore(): void
    {
        $me = $this->guard();
        $subject = mb_substr($this->input('subject'), 0, 160);
        $body = mb_substr($this->input('body'), 0, 2000);
        $cat = array_key_exists($this->input('category'), self::T_CATS) ? $this->input('category') : 'general';
        $errors = [];
        if (mb_strlen($subject) < 3) {
            $errors[] = 'موضوع را وارد کنید.';
        }
        if (mb_strlen($body) < 5) {
            $errors[] = 'شرح مشکل را بنویسید.';
        }
        if ((int) \App\Core\Database::scalar("SELECT COUNT(*) FROM tickets WHERE company_id = ? AND customer_id = ? AND source = 'portal' AND created_at >= ?", [$me['company_id'], $me['id'], date('Y-m-d 00:00:00')]) >= 5) {
            $errors[] = 'سقف ثبت تیکت در روز (5 مورد) تمام شده است.';
        }
        $files = [];
        try {
            $files = \App\Services\TicketFileService::validate($_FILES['files'] ?? null);
        } catch (\App\Core\UserError $e) {
            $errors[] = $e->getMessage();
        }
        if ($errors) {
            $this->fail('/portal/tickets', $errors);
        }
        $now = date('Y-m-d H:i:s');
        $id = \App\Core\Database::insert(
            "INSERT INTO tickets (company_id, customer_id, subject, category, priority, status, assigned_to, created_by, source, created_at, updated_at) VALUES (?, ?, ?, ?, 'normal', 'open', NULL, 0, 'portal', ?, ?)",
            [$me['company_id'], $me['id'], $subject, $cat, $now, $now]
        );
        $mid = \App\Core\Database::insert("INSERT INTO ticket_messages (company_id, ticket_id, user_id, body, is_internal, author, created_at) VALUES (?, ?, 0, ?, 0, 'customer', ?)", [$me['company_id'], $id, $body, $now]);
        $this->portalFiles((int) $me['company_id'], $id, $mid, $files);
        \App\Core\Audit::log('ticket.create', 'ticket', $id, ['source' => 'portal'], $me['company_id']);
        \App\Services\WebhookService::emit((int) $me['company_id'], 'ticket.created', ['ticket_id' => $id, 'customer_id' => (int) $me['id'], 'category' => $cat, 'source' => 'portal']);
        \App\Services\MessengerService::alert((int) $me['company_id'], 'ticket', 'تیکت جدید #' . $id . ' از پرتال مشتری — دسته: ' . (self::T_CATS[$cat] ?? $cat) . ' — /tickets/' . $id);
        $this->flash('success', 'درخواست شما ثبت شد؛ پاسخ را همین‌جا ببینید.');
        $this->redirect('/portal/tickets/' . $id);
    }

    public function ticketShow(array $p): void
    {
        $me = $this->guard();
        $t = $this->myTicket($me, (int) $p['id']);
        $msgs = \App\Core\Database::all('SELECT id, body, author, created_at FROM ticket_messages WHERE ticket_id = ? AND company_id = ? AND is_internal = 0 ORDER BY id', [$t['id'], $me['company_id']]);
        $this->view('portal/ticket', ['title' => 'تیکت #' . $t['id'], 't' => $t, 'msgs' => $msgs, 'files' => \App\Services\TicketFileService::forMessages((int) $me['company_id'], array_map(static fn ($m) => (int) $m['id'], $msgs)), 'logo' => \App\Services\MediaService::url($me['company_id'], 'logo')], 'portal', 'portal');
    }

    private function portalFiles(int $cid, int $ticketId, int $messageId, array $files): void
    {
        try {
            \App\Services\TicketFileService::save($cid, $ticketId, $messageId, $files);
        } catch (\App\Core\UserError $e) {
            $this->flash('error', $e->getMessage());
        }
    }

    /** دانلود پیوست: فقط پیوست پیام‌های غیرداخلی تیکت‌های خود مشتری */
    public function ticketFile(): void
    {
        $me = $this->guard();
        $a = \App\Core\Database::one(
            'SELECT a.* FROM ticket_attachments a JOIN ticket_messages m ON m.id = a.message_id JOIN tickets t ON t.id = a.ticket_id
             WHERE a.id = ? AND a.company_id = ? AND t.customer_id = ? AND m.is_internal = 0',
            [(int) $this->input('id', '0'), $me['company_id'], $me['id']]
        ) ?? $this->notFound();
        \App\Services\TicketFileService::send($a);
    }

    public function ticketReply(array $p): void
    {
        $me = $this->guard();
        $t = $this->myTicket($me, (int) $p['id']);
        $body = mb_substr($this->input('body'), 0, 2000);
        $back = '/portal/tickets/' . $t['id'];
        if ($t['status'] === 'closed') {
            $this->fail($back, ['این تیکت بسته شده است؛ تیکت جدید ثبت کنید.']);
        }
        if (mb_strlen($body) < 2) {
            $this->fail($back, ['متن پیام را بنویسید.']);
        }
        if ((int) \App\Core\Database::scalar("SELECT COUNT(*) FROM ticket_messages WHERE ticket_id = ? AND author = 'customer' AND created_at >= ?", [$t['id'], date('Y-m-d H:i:s', time() - 3600)]) >= 10) {
            $this->fail($back, ['تعداد پیام‌ها در یک ساعت زیاد است؛ کمی بعد تلاش کنید.']);
        }
        try {
            $files = \App\Services\TicketFileService::validate($_FILES['files'] ?? null);
        } catch (\App\Core\UserError $e) {
            $this->fail($back, [$e->getMessage()]);
        }
        $now = date('Y-m-d H:i:s');
        $mid = \App\Core\Database::insert("INSERT INTO ticket_messages (company_id, ticket_id, user_id, body, is_internal, author, created_at) VALUES (?, ?, 0, ?, 0, 'customer', ?)", [$me['company_id'], $t['id'], $body, $now]);
        $this->portalFiles((int) $me['company_id'], (int) $t['id'], $mid, $files);
        \App\Core\Database::exec("UPDATE tickets SET status = 'open', updated_at = ? WHERE id = ? AND company_id = ?", [$now, $t['id'], $me['company_id']]);
        \App\Services\MessengerService::alert((int) $me['company_id'], 'ticket', 'پاسخ جدید مشتری در تیکت #' . $t['id'] . ' — /tickets/' . $t['id']);
        $this->flash('success', 'پیام شما ثبت شد.');
        $this->redirect($back);
    }

    public function logout(): void
    {
        \App\Core\Auth::logout(); // خروج کامل: مشتری و هویت کارمندی/پنل
        $this->redirect('/login');
    }
}
