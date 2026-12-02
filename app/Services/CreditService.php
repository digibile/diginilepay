<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;

final class CreditService
{
    /** اعتبار مصرف‌شده = اصل درخواست‌های در انتظار + اصل اقساط پرداخت‌نشده تسهیلات فعال */
    public static function used(int $companyId, int $customerId, int $excludeLoanId = 0): int
    {
        $pending = (int) DB::scalar(
            "SELECT COALESCE(SUM(principal), 0) FROM loans
             WHERE company_id = ? AND customer_id = ? AND status = 'pending' AND id <> ?",
            [$companyId, $customerId, $excludeLoanId]
        );
        $active = (int) DB::scalar(
            "SELECT COALESCE(SUM(i.principal_part), 0) FROM installments i
             JOIN loans l ON l.id = i.loan_id
             WHERE l.company_id = ? AND l.customer_id = ? AND l.status = 'active' AND i.status <> 'paid' AND l.id <> ?",
            [$companyId, $customerId, $excludeLoanId]
        );
        return $pending + $active;
    }

    public static function available(int $companyId, int $customerId, int $limit, int $excludeLoanId = 0): int
    {
        return max(0, $limit - self::used($companyId, $customerId, $excludeLoanId));
    }

    public static function policy(int $companyId): array
    {
        $p = DB::one('SELECT * FROM credit_policies WHERE company_id = ?', [$companyId]);
        return $p ?: ['max_active_loans' => 0, 'block_overdue_days' => 0, 'max_pct_of_limit' => 100, 'guarantor_above' => 0, 'limit_approval_above' => 0, 'require_docs' => 0, 'required_docs' => 'national_card'];
    }

    /**
     * بررسی سیاست اعتباری شرکت برای یک درخواست؛ فهرست پیام‌های خطا (خالی = مجاز).
     * ضامن در ثبت درخواست بررسی نمی‌شود (هنوز ثبت نشده)؛ هنگام تأیید با guarantorMissing() بررسی می‌شود.
     * @return list<string>
     */
    public static function checkPolicy(int $companyId, int $customerId, int $amount, int $limit, int $excludeLoanId = 0): array
    {
        $p = self::policy($companyId);
        $errors = [];
        if ((int) $p['max_active_loans'] > 0) {
            $n = (int) DB::scalar("SELECT COUNT(*) FROM loans WHERE company_id = ? AND customer_id = ? AND status IN ('active','pending') AND id <> ?", [$companyId, $customerId, $excludeLoanId]);
            if ($n >= (int) $p['max_active_loans']) {
                $errors[] = 'سیاست اعتباری: حداکثر ' . fa((string) $p['max_active_loans']) . ' تسهیلات هم‌زمان برای هر مشتری مجاز است.';
            }
        }
        if ((int) $p['block_overdue_days'] > 0) {
            $oldest = DB::scalar("SELECT MIN(i.due_date) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE l.company_id = ? AND l.customer_id = ? AND l.status = 'active' AND i.status <> 'paid' AND i.due_date < ?", [$companyId, $customerId, date('Y-m-d')]);
            if ($oldest && CollectionCaseService::daysLate((string) $oldest, date('Y-m-d')) >= (int) $p['block_overdue_days']) {
                $errors[] = 'سیاست اعتباری: مشتری قسط معوق بیش از ' . fa((string) $p['block_overdue_days']) . ' روز دارد.';
            }
        }
        if ((int) $p['max_pct_of_limit'] < 100 && $limit > 0 && $amount > intdiv($limit * (int) $p['max_pct_of_limit'], 100)) {
            $errors[] = 'سیاست اعتباری: مبلغ هر تسهیلات حداکثر ' . fa((string) $p['max_pct_of_limit']) . '٪ سقف اعتبار مشتری است.';
        }
        return $errors;
    }

    /** آیا برای این تسهیلات ضامن لازم است و ثبت نشده؟ */
    public static function guarantorMissing(int $companyId, int $loanId, int $principal): bool
    {
        $above = (int) self::policy($companyId)['guarantor_above'];
        return $above > 0 && $principal > $above
            && (int) DB::scalar('SELECT COUNT(*) FROM loan_guarantors WHERE company_id = ? AND loan_id = ?', [$companyId, $loanId]) === 0;
    }
}
