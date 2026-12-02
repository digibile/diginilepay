<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\Env;
use App\Core\Fields;
use App\Core\UserError;
use App\Core\Validator;

/**
 * ثبت‌نام خودکار مشتری روی سایت عمومی: مشخصات + رمز ← کد پیامکی ← ساخت حساب (سقف اعتبار صفر).
 * مشخصات تا تأیید موبایل فقط در نشست می‌مانند. برای جلوگیری از شناسایی مشتریان موجود، پاسخ مرحله‌ی اول همیشه یکسان است
 * و برای شماره/کد ملی تکراری پیامکی ارسال نمی‌شود (کد هیچ‌گاه درست نخواهد بود).
 */
final class RegistrationService
{
    public const TTL = 300;
    public const MAX_ATTEMPTS = 5;
    public const MAX_PER_HOUR = 5;
    public const RESEND_WAIT = 60;
    /** فیلدهایی که برای ثبت درخواست خدمات باید در پروفایل کامل باشند (نام، کدملی و موبایل از ثبت‌نام پر است) */
    public const REQUIRED_PROFILE = ['province', 'city', 'postal_code', 'address', 'employment_type', 'monthly_income', 'bank_name', 'iban', 'emergency_name', 'emergency_mobile', 'emergency_relation'];
    private const PROFILE_LABELS = ['province' => 'استان', 'city' => 'شهر', 'postal_code' => 'کد پستی', 'address' => 'نشانی', 'employment_type' => 'نوع اشتغال', 'monthly_income' => 'درآمد ماهانه', 'bank_name' => 'بانک', 'iban' => 'شماره شبا', 'emergency_name' => 'نام فرد معرف', 'emergency_mobile' => 'موبایل فرد معرف', 'emergency_relation' => 'نسبت فرد معرف'];

    /** @return list<string> برچسب فیلدهای خالی پروفایل مشتری (خالی = پروفایل کامل است) */
    public static function profileMissing(int $customerId, int $companyId): array
    {
        $c = DB::one('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$customerId, $companyId]);
        if (!$c) {
            return ['پروفایل'];
        }
        $out = [];
        foreach (self::REQUIRED_PROFILE as $k) {
            $v = $c[$k] ?? null;
            if ($v === null || trim((string) $v) === '' || ($k === 'monthly_income' && (int) $v <= 0)) {
                $out[] = self::PROFILE_LABELS[$k];
            }
        }
        return $out;
    }

    /** وضعیت درخواست‌دهنده برای ثبت درخواست خدمات: guest | incomplete | ready (به‌همراه مشتری و فیلدهای ناقص) */
    public static function applyState(): array
    {
        $cid = (int) ($_SESSION['portal_cid'] ?? 0);
        $co = (int) ($_SESSION['portal_co'] ?? 0);
        $company = SiteService::company();
        if ($cid <= 0 || !$company || $co !== (int) $company['id']) {
            return ['state' => 'guest', 'customer' => null, 'missing' => []];
        }
        $c = DB::one("SELECT id, company_id, full_name, mobile, national_code FROM customers WHERE id = ? AND company_id = ? AND status = 'active'", [$cid, $co]);
        if (!$c) {
            return ['state' => 'guest', 'customer' => null, 'missing' => []];
        }
        $missing = self::profileMissing($cid, $co);
        return ['state' => $missing ? 'incomplete' : 'ready', 'customer' => $c, 'missing' => $missing];
    }

    public static function enabled(): bool
    {
        return PortalService::enabled();
    }

    private static function hash(string $mobile, string $code): string
    {
        return hash_hmac('sha256', 'reg:' . $mobile . ':' . $code, (string) (Env::get('APP_KEY') ?: 'dbp-reg'));
    }

    /** @throws UserError برای ورودی نامعتبر/سقف درخواست */
    public static function start(string $name, string $nc, string $mobile, string $password, string $ip): void
    {
        $name = trim(preg_replace('/\s+/u', ' ', $name) ?? '');
        $nc = Fields::digits($nc);
        $mobile = Fields::digits($mobile);
        if (mb_strlen($name) < 3 || mb_strlen($name) > 150) {
            throw new UserError('نام و نام خانوادگی را کامل وارد کنید.');
        }
        if (!Validator::nationalCode($nc)) {
            throw new UserError('کد ملی معتبر نیست.');
        }
        if (!Validator::mobile($mobile)) {
            throw new UserError('شماره‌ی موبایل معتبر نیست (مثال: 09121234567).');
        }
        if ($e = PortalService::passwordError($password)) {
            throw new UserError($e);
        }
        $company = SiteService::company() ?? throw new UserError('ثبت‌نام فعلاً در دسترس نیست.');
        $driver = NotificationService::driver() ?? throw new UserError('ارسال پیامک فعال نیست؛ ثبت‌نام آنلاین فعلاً در دسترس نیست.');
        // سقف درخواست در ساعت برای هر شبکه و هر موبایل
        $since = date('Y-m-d H:i:s', time() - 3600);
        $byIp = (int) DB::scalar("SELECT COUNT(*) FROM login_attempts WHERE attempted_at >= ? AND ip = ? AND username LIKE 'register:%'", [$since, $ip]);
        $byMobile = (int) DB::scalar('SELECT COUNT(*) FROM login_attempts WHERE attempted_at >= ? AND username = ?', [$since, 'register:' . $mobile]);
        if ($byIp >= self::MAX_PER_HOUR * 2 || $byMobile >= self::MAX_PER_HOUR) {
            throw new UserError('تعداد درخواست‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
        }
        DB::exec('INSERT INTO login_attempts (username, ip, success, attempted_at) VALUES (?, ?, 1, ?)', ['register:' . $mobile, $ip, date('Y-m-d H:i:s')]);

        $exists = (int) DB::scalar('SELECT COUNT(*) FROM customers WHERE company_id = ? AND (national_code = ? OR mobile = ?)', [$company['id'], $nc, $mobile]) > 0;
        $code = (string) random_int(100000, 999999);
        $_SESSION['_reg'] = [
            'name' => $name, 'nc' => $nc, 'mobile' => $mobile, 'ph' => password_hash($password, PASSWORD_DEFAULT),
            'code' => $exists ? '' : self::hash($mobile, $code), 'exp' => time() + self::TTL, 'tries' => 0, 'at' => time(),
        ];
        if (!$exists) {
            self::sendCode($driver, (int) $company['id'], $mobile, $code, (string) $company['name']);
        }
    }

    /** پیامک کد را می‌فرستد و در «پیامک‌ها» ثبت می‌کند (کد خود در متنِ ذخیره‌شده پوشانده می‌شود). */
    private static function sendCode(\App\Services\Sms\SmsDriver $driver, int $cid, string $mobile, string $code, string $company): void
    {
        if (!NotificationService::sendOtp($driver, $cid, $mobile, 'کد ثبت‌نام', $code, $company, 'register')) {
            unset($_SESSION['_reg']);
            throw new UserError('ارسال پیامک ناموفق بود؛ تنظیمات پیامک و پترن را بررسی کنید.');
        }
    }

    /** ارسال دوباره‌ی کد برای ثبت‌نام در حال انجام (بعد از ۶۰ ثانیه). @throws UserError */
    public static function resend(string $ip): void
    {
        $r = self::pending();
        if ($r === null) {
            throw new UserError('زمان ثبت‌نام به پایان رسید؛ دوباره شروع کنید.');
        }
        $wait = self::RESEND_WAIT - (time() - (int) $r['at']);
        if ($wait > 0) {
            throw new UserError('برای ارسال دوباره ' . $wait . ' ثانیه صبر کنید.');
        }
        $mobile = $r['mobile'];
        $since = date('Y-m-d H:i:s', time() - 3600);
        if ((int) DB::scalar('SELECT COUNT(*) FROM login_attempts WHERE attempted_at >= ? AND username = ?', [$since, 'register:' . $mobile]) >= self::MAX_PER_HOUR
            || (int) DB::scalar("SELECT COUNT(*) FROM login_attempts WHERE attempted_at >= ? AND ip = ? AND username LIKE 'register:%'", [$since, $ip]) >= self::MAX_PER_HOUR * 2) {
            throw new UserError('تعداد درخواست‌ها زیاد است. کمی بعد دوباره تلاش کنید.');
        }
        $company = SiteService::company() ?? throw new UserError('ثبت‌نام فعلاً در دسترس نیست.');
        $driver = NotificationService::driver() ?? throw new UserError('ارسال پیامک فعال نیست.');
        DB::exec('INSERT INTO login_attempts (username, ip, success, attempted_at) VALUES (?, ?, 1, ?)', ['register:' . $mobile, $ip, date('Y-m-d H:i:s')]);
        $exists = $r['code'] === '';
        $code = (string) random_int(100000, 999999);
        $_SESSION['_reg']['code'] = $exists ? '' : self::hash($mobile, $code);
        $_SESSION['_reg']['exp'] = time() + self::TTL;
        $_SESSION['_reg']['at'] = time();
        $_SESSION['_reg']['tries'] = 0;
        if (!$exists) {
            self::sendCode($driver, (int) $company['id'], $mobile, $code, (string) $company['name']);
        }
    }

    public static function pending(): ?array
    {
        $r = $_SESSION['_reg'] ?? null;
        if (!is_array($r) || ($r['exp'] ?? 0) + 1800 < time()) {
            unset($_SESSION['_reg']);
            return null;
        }
        return $r;
    }

    public static function codeExpired(): bool
    {
        $r = self::pending();
        return $r !== null && $r['exp'] < time();
    }

    /** @return array{id:int,company_id:int,name:string}|null null = کد اشتباه/منقضی یا ثبت‌نام ممکن نیست */
    public static function verify(string $code): ?array
    {
        $r = self::pending();
        $code = Fields::digits($code);
        if ($r !== null && $r['exp'] < time()) {
            return null;
        }
        if ($r === null || $r['code'] === '' || !preg_match('/^\d{6}$/', $code)) {
            if ($r !== null) {
                $_SESSION['_reg']['tries']++;
            }
            return null;
        }
        if ($r['tries'] >= self::MAX_ATTEMPTS) {
            unset($_SESSION['_reg']);
            return null;
        }
        $_SESSION['_reg']['tries']++;
        if (!hash_equals($r['code'], self::hash($r['mobile'], $code))) {
            return null;
        }
        $company = SiteService::company();
        if (!$company) {
            return null;
        }
        $id = DB::tx(function () use ($r, $company): int {
            if ((int) DB::scalar('SELECT COUNT(*) FROM customers WHERE company_id = ? AND (national_code = ? OR mobile = ?)', [$company['id'], $r['nc'], $r['mobile']]) > 0) {
                return 0;
            }
            return DB::insert("INSERT INTO customers (company_id, national_code, full_name, mobile, credit_limit, wallet_balance, status, created_at, portal_password_hash) VALUES (?, ?, ?, ?, 0, 0, 'active', ?, ?)",
                [$company['id'], $r['nc'], $r['name'], $r['mobile'], date('Y-m-d H:i:s'), $r['ph']]);
        });
        unset($_SESSION['_reg']);
        if ($id === 0) {
            return null;
        }
        Audit::log('portal.register', 'customer', $id, [], (int) $company['id']);
        return ['id' => $id, 'company_id' => (int) $company['id'], 'name' => $r['name']];
    }
}
