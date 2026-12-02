<?php
declare(strict_types=1);

namespace App\Core;

final class Auth
{
    private const IDLE_SECONDS = 1800;
    public const MAX_FAILS = 5;
    public const MAX_FAILS_PER_IP = 30;
    public const WINDOW_SECONDS = 900;
    public const MFA_PENDING = '__mfa__';
    private const MFA_TTL = 300;

    private static ?array $user = null;
    private static bool $loaded = false;
    private static array $perms = [];

    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        $uid = $_SESSION['uid'] ?? null;
        if (!$uid) {
            return null;
        }
        if ((time() - (int) ($_SESSION['last'] ?? 0)) > self::IDLE_SECONDS
            || ($_SESSION['ua'] ?? '') !== self::fingerprint()) {
            self::logout();
            return null;
        }
        $_SESSION['last'] = time();
        $row = Database::one(
            "SELECT u.id, u.company_id, u.role_id, u.username, u.full_name, r.name AS role_name,
                    c.name AS company_name, c.brand_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             JOIN companies c ON c.id = u.company_id
             WHERE u.id = ? AND u.status = 'active' AND c.status = 'active'",
            [(int) $uid]
        );
        if (!$row) {
            self::logout();
            return null;
        }
        self::$user = $row;
        self::$perms = array_column(
            Database::all('SELECT permission FROM role_permissions WHERE role_id = ?', [(int) $row['role_id']]),
            'permission'
        );
        return self::$user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): int
    {
        return (int) (self::user()['id'] ?? 0);
    }

    public static function companyId(): int
    {
        return (int) (self::user()['company_id'] ?? 0);
    }

    public static function can(string $permission): bool
    {
        self::user();
        return in_array($permission, self::$perms, true);
    }

    public static function permissions(): array
    {
        self::user();
        return self::$perms;
    }

    /**
     * بررسی نام کاربری (یا موبایل یکتا) و رمز بدون ساخت نشست؛ با محدودیت تلاش و ثبت در login_attempts.
     * @return array{id:int,mfa:bool,username:string}|string رشته = پیام خطا
     */
    public static function checkPassword(string $ident, string $password, bool $quiet = false): array|string
    {
        $ident = mb_strtolower(trim($ident));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $since = date('Y-m-d H:i:s', time() - self::WINDOW_SECONDS);
        $userFails = (int) Database::scalar(
            'SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND attempted_at >= ? AND username = ?',
            [$since, $ident]
        );
        // سقف IP بالاتر است تا کاربران پشت یک NAT مشترک قفل یکدیگر نشوند
        $ipFails = (int) Database::scalar(
            'SELECT COUNT(*) FROM login_attempts WHERE success = 0 AND attempted_at >= ? AND ip = ?',
            [$since, $ip]
        );
        if ($userFails >= self::MAX_FAILS || $ipFails >= self::MAX_FAILS_PER_IP) {
            return 'تعداد تلاش‌های ناموفق زیاد است. چند دقیقه بعد دوباره تلاش کنید.';
        }

        $sql = "SELECT u.id, u.username, u.password_hash, u.mfa_enabled FROM users u JOIN companies c ON c.id = u.company_id
                WHERE u.status = 'active' AND c.status = 'active'";
        $mob = strtr($ident, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9']);
        if (preg_match('/^09\d{9}$/', $mob)) {
            $rows = Database::all($sql . ' AND u.mobile = ? LIMIT 2', [$mob]);
            $row = count($rows) === 1 ? $rows[0] : null;
        } else {
            $row = Database::one($sql . ' AND u.username = ?', [$ident]);
        }
        // مقایسه با هش ثابت برای یکسان‌سازی زمان پاسخ در صورت نبود کاربر
        $hash = $row['password_hash'] ?? password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT);
        $ok = password_verify($password, $hash) && $row !== null;

        // quiet: وقتی شناسه ممکن است موبایل مشتری باشد، نبودِ کارمند شکست ثبت نمی‌شود (شکست را ورود مشتری ثبت می‌کند)
        if (!($quiet && $row === null)) {
            Database::exec(
                'INSERT INTO login_attempts (username, ip, success, attempted_at) VALUES (?, ?, ?, ?)',
                [$ident, $ip, $ok ? 1 : 0, date('Y-m-d H:i:s')]
            );
        }
        if (!$ok) {
            return 'نام کاربری یا رمز عبور صحیح نیست.';
        }
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            Database::exec('UPDATE users SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), (int) $row['id']]);
        }
        return ['id' => (int) $row['id'], 'mfa' => (int) $row['mfa_enabled'] === 1, 'username' => (string) $row['username']];
    }

    /** @return string|null پیام خطا؛ null یعنی موفق */
    public static function attempt(string $username, string $password): ?string
    {
        $r = self::checkPassword($username, $password);
        if (is_string($r)) {
            return $r;
        }
        if ($r['mfa']) {
            session_regenerate_id(true);
            $_SESSION['mfa_uid'] = $r['id'];
            $_SESSION['mfa_user'] = $r['username'];
            $_SESSION['mfa_at'] = time();
            return self::MFA_PENDING;
        }
        self::completeLogin($r['id']);
        return null;
    }

    // ---------- ورود یکپارچه: هویت کارمند بدون دسترسی به پنل (تا ورود مجدد با رمز) ----------

    /** پس از ورود یکپارچه: کارمند شناخته می‌شود ولی هنوز به پنل مدیریت وارد نشده است. */
    public static function rememberStaff(int $userId, string $name, string $username): void
    {
        $_SESSION['staff_uid'] = $userId;
        $_SESSION['staff_name'] = $name;
        $_SESSION['staff_user'] = $username;
        $_SESSION['staff_at'] = time();
    }

    /** @return array{id:int,name:string,username:string}|null کارمندِ در انتظار ورود به پنل (اعتبار ۴ ساعت) */
    public static function pendingStaff(): ?array
    {
        $uid = (int) ($_SESSION['staff_uid'] ?? 0);
        if ($uid === 0) {
            return null;
        }
        if ((time() - (int) ($_SESSION['staff_at'] ?? 0)) > 14400) {
            unset($_SESSION['staff_uid'], $_SESSION['staff_name'], $_SESSION['staff_user'], $_SESSION['staff_at']);
            return null;
        }
        return ['id' => $uid, 'name' => (string) ($_SESSION['staff_name'] ?? ''), 'username' => (string) ($_SESSION['staff_user'] ?? '')];
    }

    /** ورود یک‌کلیکی به پنل برای کارمندِ شناخته‌شده در ورود یکپارچه (بدون رمز دوباره؛ تأیید دومرحله‌ای در صورت فعال‌بودن همچنان لازم است). @return string|null 'ok' | MFA_PENDING | null (کارمند شناخته‌شده نیست) */
    public static function enterPanel(): ?string
    {
        $st = self::pendingStaff();
        if (!$st) {
            return null;
        }
        $row = Database::one("SELECT u.id, u.username, u.mfa_enabled FROM users u JOIN companies c ON c.id = u.company_id WHERE u.id = ? AND u.status = 'active' AND c.status = 'active'", [$st['id']]);
        if (!$row) {
            unset($_SESSION['staff_uid'], $_SESSION['staff_name'], $_SESSION['staff_user'], $_SESSION['staff_at']);
            return null;
        }
        if ((int) $row['mfa_enabled'] === 1) {
            session_regenerate_id(true);
            $_SESSION['mfa_uid'] = (int) $row['id'];
            $_SESSION['mfa_user'] = (string) $row['username'];
            $_SESSION['mfa_at'] = time();
            return self::MFA_PENDING;
        }
        $keep = array_intersect_key($_SESSION, array_flip(['portal_cid', 'portal_co', 'portal_at', 'display_name', 'staff_uid', 'staff_name', 'staff_user', 'staff_at']));
        self::completeLogin((int) $row['id']);
        $_SESSION = array_merge($_SESSION, $keep);
        return 'ok';
    }

    /** نشست مشتری (پرتال) و نام نمایشی کنار پروفایل. */
    public static function portalLogin(int $customerId, int $companyId, string $name = ''): void
    {
        $_SESSION['portal_cid'] = $customerId;
        $_SESSION['portal_co'] = $companyId;
        $_SESSION['portal_at'] = time();
        if ($name === '') {
            $name = (string) Database::scalar('SELECT full_name FROM customers WHERE id = ? AND company_id = ?', [$customerId, $companyId]);
        }
        $_SESSION['display_name'] = $name;
    }

    /** ورود پس از تأیید کد پیامکی؛ اگر کاربر تأیید دومرحله‌ای دارد همچنان کد برنامه‌ی احراز هویت لازم است. @return string|null MFA_PENDING یا null */
    public static function loginByOtp(int $userId, string $username): ?string
    {
        if ((int) Database::scalar('SELECT mfa_enabled FROM users WHERE id = ?', [$userId]) === 1) {
            session_regenerate_id(true);
            $_SESSION['mfa_uid'] = $userId;
            $_SESSION['mfa_user'] = $username;
            $_SESSION['mfa_at'] = time();
            return self::MFA_PENDING;
        }
        self::completeLogin($userId);
        return null;
    }

    /** پس از موفقیت رمز (و در صورت فعال‌بودن، کد دومرحله‌ای) نشست کاربر را می‌سازد */
    public static function completeLogin(int $userId): void
    {
        session_regenerate_id(true);
        unset($_SESSION['mfa_uid'], $_SESSION['mfa_user'], $_SESSION['mfa_at']);
        $_SESSION['uid'] = $userId;
        $_SESSION['last'] = time();
        $_SESSION['ua'] = self::fingerprint();
        unset($_SESSION['_csrf']);
        Database::exec('UPDATE users SET last_login_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $userId]);
        self::$loaded = false;
        self::user();
        Audit::log('auth.login', 'user', $userId);
    }

    /** شناسه‌ی کاربری که رمزش درست بوده و منتظر کد دومرحله‌ای است (بدون انقضا) */
    public static function pendingMfaUser(): ?array
    {
        $uid = (int) ($_SESSION['mfa_uid'] ?? 0);
        if ($uid === 0 || (time() - (int) ($_SESSION['mfa_at'] ?? 0)) > self::MFA_TTL) {
            unset($_SESSION['mfa_uid'], $_SESSION['mfa_user'], $_SESSION['mfa_at']);
            return null;
        }
        return ['id' => $uid, 'username' => (string) ($_SESSION['mfa_user'] ?? '')];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        self::$user = null;
        self::$loaded = true;
        self::$perms = [];
    }

    private static function fingerprint(): string
    {
        return hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    }
}
