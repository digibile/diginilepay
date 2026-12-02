<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;

/** میز وصول: ساخت پرونده برای مشتریان دارای قسط معوق، ارزیابی قول‌های پرداخت و خلاصه‌ی بدهی. */
final class CollectionCaseService
{
    public const STAGES = ['soft' => 'یادآوری ملایم', 'hard' => 'پیگیری جدی', 'legal' => 'ارجاع حقوقی'];
    public const CLOSE_REASONS = ['paid' => 'تسویه شد', 'restructured' => 'تقسیط مجدد', 'unreachable' => 'غیرقابل‌دسترس', 'legal' => 'ارجاع بیرونی', 'other' => 'سایر'];

    /** برای هر مشتری دارای قسط معوق فعال که پرونده‌ی باز ندارد، پرونده می‌سازد. @return int تعداد پرونده‌ی جدید */
    public static function generate(int $companyId, int $userId, ?string $today = null): int
    {
        $today ??= date('Y-m-d');
        $rows = DB::all(
            "SELECT DISTINCT l.customer_id FROM installments i JOIN loans l ON l.id = i.loan_id
             WHERE i.company_id = ? AND l.status = 'active' AND i.status <> 'paid' AND i.due_date < ?
               AND NOT EXISTS (SELECT 1 FROM collection_cases c WHERE c.company_id = i.company_id AND c.customer_id = l.customer_id AND c.status = 'open')",
            [$companyId, $today]
        );
        $n = 0;
        foreach ($rows as $r) {
            DB::insert(
                "INSERT INTO collection_cases (company_id, customer_id, stage, status, created_by, created_at) VALUES (?, ?, 'soft', 'open', ?, ?)",
                [$companyId, $r['customer_id'], $userId, date('Y-m-d H:i:s')]
            );
            $n++;
        }
        if ($n > 0) {
            Audit::log('collection.cases_generated', 'company', $companyId, ['count' => $n], $companyId);
        }
        return $n;
    }

    /** قول‌های پرداخت سررسیدگذشته را «ادا شده» یا «شکسته» می‌کند؛ ایدمپوتنت. */
    public static function evaluatePromises(int $companyId, ?string $today = null): void
    {
        $today ??= date('Y-m-d');
        $base = "company_id = ? AND promise_date IS NOT NULL AND promise_date < ? AND (promise_status IS NULL OR promise_status = 'open')";
        DB::exec("UPDATE collection_notes SET promise_status = 'kept' WHERE $base AND installment_id IN (SELECT id FROM installments WHERE status = 'paid')", [$companyId, $today]);
        DB::exec("UPDATE collection_notes SET promise_status = 'broken' WHERE $base", [$companyId, $today]);
    }

    /** اقساط پرداخت‌نشده‌ی سررسیدگذشته‌ی یک مشتری (تسهیلات فعال) */
    public static function overdueFor(int $companyId, int $customerId, ?string $today = null): array
    {
        return DB::all(
            "SELECT i.id, i.seq, i.due_date, i.amount, i.paid_amount, (i.amount - i.paid_amount) AS remaining, l.id AS loan_id, l.months
             FROM installments i JOIN loans l ON l.id = i.loan_id
             WHERE i.company_id = ? AND l.customer_id = ? AND l.status = 'active' AND i.status <> 'paid' AND i.due_date < ?
             ORDER BY i.due_date, i.id",
            [$companyId, $customerId, $today ?? date('Y-m-d')]
        );
    }

    public static function daysLate(string $due, ?string $today = null): int
    {
        return max(0, (int) floor((strtotime($today ?? date('Y-m-d')) - strtotime($due)) / 86400));
    }
}
