<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\UserError;

/**
 * توکن API فقط‌خواندنی: توکن تصادفی «dbp_…» فقط یک‌بار نمایش داده می‌شود و در دیتابیس فقط SHA-256 آن است.
 * هر توکن به یک شرکت و چند «دامنه‌ی دسترسی» محدود است؛ سقف 120 درخواست در دقیقه.
 */
final class ApiService
{
    public const SCOPES = [
        'customers:read' => 'خواندن مشتریان',
        'loans:read' => 'خواندن تسهیلات',
        'installments:read' => 'خواندن اقساط',
        'pii:read' => 'نمایش کامل موبایل و کد ملی (بدون آن ماسک می‌شود)',
    ];
    public const RATE_PER_MIN = 120;

    /** @return array{token:string,id:int} توکن خام فقط همین‌جا برمی‌گردد */
    public static function create(int $companyId, string $name, array $scopes, int $expireDays, int $userId): array
    {
        $name = trim($name);
        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            throw new UserError('نام توکن باید 2 تا 80 نویسه باشد.');
        }
        $scopes = array_values(array_intersect(array_keys(self::SCOPES), $scopes));
        if (!$scopes) {
            throw new UserError('دست‌کم یک دامنه‌ی دسترسی انتخاب کنید.');
        }
        if ($expireDays < 0 || $expireDays > 730) {
            throw new UserError('اعتبار توکن حداکثر 730 روز است (0 = بدون انقضا).');
        }
        if ((int) DB::scalar('SELECT COUNT(*) FROM api_tokens WHERE company_id = ? AND revoked_at IS NULL', [$companyId]) >= 20) {
            throw new UserError('حداکثر 20 توکن فعال مجاز است؛ توکن‌های بلااستفاده را باطل کنید.');
        }
        $raw = 'dbp_' . bin2hex(random_bytes(20));
        $id = DB::insert(
            'INSERT INTO api_tokens (company_id, name, token_hash, prefix, scopes, created_by, expires_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$companyId, $name, hash('sha256', $raw), substr($raw, 0, 8), implode(',', $scopes), $userId, $expireDays > 0 ? date('Y-m-d H:i:s', time() + $expireDays * 86400) : null, date('Y-m-d H:i:s')]
        );
        Audit::log('api_token.create', 'api_token', $id, ['name' => $name, 'scopes' => $scopes], $companyId);
        return ['token' => $raw, 'id' => $id];
    }

    public static function revoke(int $companyId, int $id): bool
    {
        $n = DB::exec('UPDATE api_tokens SET revoked_at = ? WHERE id = ? AND company_id = ? AND revoked_at IS NULL', [date('Y-m-d H:i:s'), $id, $companyId]);
        if ($n === 1) {
            Audit::log('api_token.revoke', 'api_token', $id, [], $companyId);
        }
        return $n === 1;
    }

    /** @return array{0:?array,1:int,2:string} [توکن، کد HTTP خطا، پیام] */
    public static function authenticate(string $header): array
    {
        if (!preg_match('/^Bearer\s+(dbp_[a-f0-9]{40})$/i', trim($header), $m)) {
            return [null, 401, 'توکن ارسال نشده یا قالبش معتبر نیست (Authorization: Bearer dbp_…).'];
        }
        $t = DB::one('SELECT * FROM api_tokens WHERE token_hash = ?', [hash('sha256', strtolower($m[1]))]);
        if (!$t || $t['revoked_at'] !== null || ($t['expires_at'] !== null && $t['expires_at'] < date('Y-m-d H:i:s'))) {
            return [null, 401, 'توکن نامعتبر، باطل‌شده یا منقضی است.'];
        }
        if (!DB::scalar("SELECT 1 FROM companies WHERE id = ? AND status = 'active'", [$t['company_id']])) {
            return [null, 403, 'شرکت غیرفعال است.'];
        }
        $bucket = date('YmdHi');
        $n = DB::exec('UPDATE api_rate SET n = n + 1 WHERE token_id = ? AND bucket = ?', [$t['id'], $bucket]);
        if ($n === 0) {
            DB::exec('DELETE FROM api_rate WHERE token_id = ? AND bucket < ?', [$t['id'], $bucket]);
            try {
                DB::exec('INSERT INTO api_rate (token_id, bucket, n) VALUES (?, ?, 1)', [$t['id'], $bucket]);
            } catch (\Throwable) {
                DB::exec('UPDATE api_rate SET n = n + 1 WHERE token_id = ? AND bucket = ?', [$t['id'], $bucket]);
            }
        }
        if ((int) DB::scalar('SELECT n FROM api_rate WHERE token_id = ? AND bucket = ?', [$t['id'], $bucket]) > self::RATE_PER_MIN) {
            return [null, 429, 'سقف ' . self::RATE_PER_MIN . ' درخواست در دقیقه تمام شد.'];
        }
        if ($t['last_used_at'] === null || $t['last_used_at'] < date('Y-m-d H:i:s', time() - 60)) {
            DB::exec('UPDATE api_tokens SET last_used_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $t['id']]);
        }
        return [$t, 200, ''];
    }

    public static function has(array $token, string $scope): bool
    {
        return in_array($scope, explode(',', (string) $token['scopes']), true);
    }

    public static function maskMobile(string $m): string
    {
        return strlen($m) === 11 ? substr($m, 0, 4) . '***' . substr($m, -4) : '***';
    }

    public static function maskNational(string $n): string
    {
        return strlen($n) === 10 ? substr($n, 0, 3) . '****' . substr($n, -3) : '***';
    }
}
