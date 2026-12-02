<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\UserError;

/**
 * سقف اعتبار: افزایش بیشتر از «آستانه‌ی تأیید» در سیاست اعتباری، درخواست در انتظار می‌سازد و فقط با تأیید کاربر دیگر
 * (مجوز credit.approve) اعمال می‌شود. کاهش سقف و افزایش کوچک فوری است. آستانه‌ی 0 یعنی بدون تأیید.
 */
final class LimitRequestService
{
    public static function threshold(int $companyId): int
    {
        return (int) (DB::scalar('SELECT limit_approval_above FROM credit_policies WHERE company_id = ?', [$companyId]) ?: 0);
    }

    public static function needsApproval(int $companyId, int $old, int $new): bool
    {
        $t = self::threshold($companyId);
        return $t > 0 && ($new - $old) > $t;
    }

    /**
     * @return 'applied'|'pending'
     * برای مشتری موجود: اگر نیاز به تأیید بود سقف تغییر نمی‌کند و درخواست ثبت می‌شود.
     */
    public static function change(int $companyId, int $customerId, int $old, int $new, int $userId): string
    {
        if (!self::needsApproval($companyId, $old, $new)) {
            DB::exec('UPDATE customers SET credit_limit = ? WHERE id = ? AND company_id = ?', [$new, $customerId, $companyId]);
            return 'applied';
        }
        // درخواست در انتظار قبلی همین مشتری جایگزین می‌شود (فقط یکی باز)
        DB::exec("UPDATE limit_requests SET status = 'cancelled', decided_at = ? WHERE company_id = ? AND customer_id = ? AND status = 'pending'", [date('Y-m-d H:i:s'), $companyId, $customerId]);
        $id = DB::insert(
            "INSERT INTO limit_requests (company_id, customer_id, old_limit, new_limit, status, requested_by, created_at) VALUES (?, ?, ?, ?, 'pending', ?, ?)",
            [$companyId, $customerId, $old, $new, $userId, date('Y-m-d H:i:s')]
        );
        Audit::log('credit_limit.request', 'customer', $customerId, ['request' => $id, 'from' => $old, 'to' => $new]);
        MessengerService::alert($companyId, 'limit', 'درخواست تغییر سقف اعتبار #' . $id . ' در انتظار تأیید — /credit-requests');
        return 'pending';
    }

    /** @throws UserError */
    public static function decide(int $companyId, int $requestId, bool $approve, int $userId, string $note): void
    {
        DB::tx(function () use ($companyId, $requestId, $approve, $userId, $note) {
            $r = DB::one('SELECT * FROM limit_requests WHERE id = ? AND company_id = ?', [$requestId, $companyId]);
            if (!$r) {
                throw new UserError('درخواست یافت نشد.');
            }
            if ((int) $r['requested_by'] === $userId) {
                throw new UserError('ثبت‌کننده نمی‌تواند درخواست خودش را تأیید یا رد کند.');
            }
            if (!$approve && trim($note) === '') {
                throw new UserError('دلیل رد را بنویسید.');
            }
            $n = DB::exec(
                "UPDATE limit_requests SET status = ?, decided_by = ?, decision_note = ?, decided_at = ? WHERE id = ? AND company_id = ? AND status = 'pending'",
                [$approve ? 'approved' : 'rejected', $userId, mb_substr(trim($note), 0, 250) ?: null, date('Y-m-d H:i:s'), $requestId, $companyId]
            );
            if ($n !== 1) {
                throw new UserError('این درخواست دیگر در انتظار نیست.');
            }
            if ($approve) {
                DB::exec('UPDATE customers SET credit_limit = ? WHERE id = ? AND company_id = ?', [$r['new_limit'], $r['customer_id'], $companyId]);
            }
            Audit::log($approve ? 'credit_limit.approve' : 'credit_limit.reject', 'customer', (int) $r['customer_id'], ['request' => $requestId, 'from' => (int) $r['old_limit'], 'to' => (int) $r['new_limit']]);
        });
    }
}
