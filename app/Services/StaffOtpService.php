<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\Env;
use App\Core\UserError;

/** کد یک‌بارمصرف پیامکی برای ورود کاربران پنل (purpose=login) و بازیابی رمز (purpose=reset). */
final class StaffOtpService
{
    public const TTL = 300;
    public const RESEND_SECONDS = 60;
    public const MAX_PER_HOUR = 5;
    public const MAX_ATTEMPTS = 5;

    public static function digits(string $s): string
    {
        return preg_replace('/\D/', '', strtr($s, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9', '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9'])) ?? '';
    }

    private static function hash(int $userId, string $purpose, string $code): string
    {
        return hash_hmac('sha256', $userId . ':' . $purpose . ':' . $code, (string) (Env::get('APP_KEY') ?: 'dbp-staff'));
    }

    /** کاربر فعال با نام کاربری یا موبایل (موبایل فقط اگر یکتا باشد) */
    public static function findUser(string $ident): ?array
    {
        $ident = mb_strtolower(trim($ident));
        if ($ident === '') {
            return null;
        }
        $sql = "SELECT u.id, u.company_id, u.username, u.mobile, u.full_name FROM users u JOIN companies c ON c.id = u.company_id WHERE u.status = 'active' AND c.status = 'active'";
        $mob = self::digits($ident);
        if (preg_match('/^09\d{9}$/', $mob)) {
            $rows = DB::all($sql . ' AND u.mobile = ? LIMIT 2', [$mob]);
            return count($rows) === 1 ? $rows[0] : null;
        }
        return DB::one($sql . ' AND u.username = ?', [$ident]);
    }

    /** ثانیه‌های باقی‌مانده تا مجاز شدن ارسال دوباره */
    public static function waitSeconds(int $userId, string $purpose): int
    {
        $last = DB::scalar('SELECT MAX(created_at) FROM user_otps WHERE user_id = ? AND purpose = ?', [$userId, $purpose]);
        return $last ? max(0, self::RESEND_SECONDS - (time() - strtotime((string) $last))) : 0;
    }

    /**
     * ارسال کد. برای جلوگیری از شناسایی نام‌های کاربری، نبودن کاربر/موبایل بی‌صدا نادیده گرفته می‌شود
     * (پاسخ عمومی یکسان)؛ فقط خرابی کلی پیامک خطا می‌دهد.
     */
    public static function request(string $ident, string $purpose, string $ip): void
    {
        $u = self::findUser($ident);
        $driver = $u ? NotificationService::driver((int) $u['company_id']) : NotificationService::driver();
        if ($driver === null) {
            throw new UserError('ارسال پیامک فعال نیست؛ با مدیر سامانه تماس بگیرید یا با رمز عبور وارد شوید.');
        }
        if (!$u || !preg_match('/^09\d{9}$/', (string) $u['mobile'])) {
            return;
        }
        if (self::waitSeconds((int) $u['id'], $purpose) > 0) {
            return;
        }
        $now = time();
        if ((int) DB::scalar('SELECT COUNT(*) FROM user_otps WHERE user_id = ? AND created_at >= ?', [$u['id'], date('Y-m-d H:i:s', $now - 3600)]) >= self::MAX_PER_HOUR) {
            return;
        }
        $code = (string) random_int(100000, 999999);
        DB::exec('INSERT INTO user_otps (user_id, purpose, code_hash, expires_at, ip, created_at) VALUES (?, ?, ?, ?, ?, ?)',
            [$u['id'], $purpose, self::hash((int) $u['id'], $purpose, $code), date('Y-m-d H:i:s', $now + self::TTL), $ip, date('Y-m-d H:i:s', $now)]);
        $label = $purpose === 'reset' ? 'کد بازیابی رمز' : 'کد ورود';
        NotificationService::sendOtp($driver, (int) $u['company_id'], (string) $u['mobile'], $label, $code, '', $purpose === 'reset' ? 'reset' : 'login');
        Audit::log('auth.otp_sent', 'user', (int) $u['id'], ['purpose' => $purpose], (int) $u['company_id']);
    }

    /** @return ?array کاربر در صورت درست‌بودن کد (کد مصرف می‌شود) */
    public static function verify(string $ident, string $purpose, string $code): ?array
    {
        $u = self::findUser($ident);
        $code = self::digits($code);
        if (!$u || strlen($code) !== 6) {
            return null;
        }
        if ((int) DB::scalar('SELECT COALESCE(SUM(attempts), 0) FROM user_otps WHERE user_id = ? AND created_at >= ?', [$u['id'], date('Y-m-d H:i:s', time() - 3600)]) >= self::MAX_ATTEMPTS * 2) {
            return null;
        }
        $otp = DB::one('SELECT * FROM user_otps WHERE user_id = ? AND purpose = ? AND used = 0 ORDER BY id DESC LIMIT 1', [$u['id'], $purpose]);
        if (!$otp || $otp['expires_at'] < date('Y-m-d H:i:s') || (int) $otp['attempts'] >= self::MAX_ATTEMPTS) {
            return null;
        }
        DB::exec('UPDATE user_otps SET attempts = attempts + 1 WHERE id = ?', [$otp['id']]);
        if (!hash_equals((string) $otp['code_hash'], self::hash((int) $u['id'], $purpose, $code))) {
            return null;
        }
        if (DB::exec('UPDATE user_otps SET used = 1 WHERE id = ? AND used = 0', [$otp['id']]) !== 1) {
            return null;
        }
        return $u;
    }
}
