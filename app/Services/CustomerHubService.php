<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\UserError;

/** منطق پرونده‌ی ۳۶۰ درجه‌ی مشتری: وضعیت خوش‌حسابی، شمارنده‌ها، تخفیف جریمه، پیامک اقساط */
final class CustomerHubService
{
    /** @return array{key:string,label:string,days:int} بر پایه‌ی قدیمی‌ترین قسط معوق وام‌های فعال */
    public static function goodPayer(int $companyId, int $customerId, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $hasLoan = (int) DB::scalar("SELECT COUNT(*) FROM loans WHERE company_id = ? AND customer_id = ? AND status IN ('active','closed')", [$companyId, $customerId]);
        $oldest = DB::scalar("SELECT MIN(i.due_date) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE i.company_id = ? AND l.customer_id = ? AND l.status = 'active' AND i.status <> 'paid' AND i.due_date < ?", [$companyId, $customerId, $today]);
        return self::classify($hasLoan, $oldest ? (string) $oldest : null, $today);
    }

    /** بدون وام: نامشخص؛ بدون معوقه: خوش‌حساب؛ تا 30 روز معوقه: متوسط؛ بیشتر: بدحساب */
    public static function classify(int $loanCount, ?string $oldestOverdueDue, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        if ($loanCount === 0) {
            return ['key' => 'unknown', 'label' => 'نامشخص', 'days' => 0];
        }
        if (!$oldestOverdueDue) {
            return ['key' => 'good', 'label' => 'خوش‌حساب', 'days' => 0];
        }
        $days = (int) floor((strtotime($today) - strtotime($oldestOverdueDue)) / 86400);
        return $days > 30 ? ['key' => 'bad', 'label' => 'بدحساب', 'days' => $days] : ['key' => 'mid', 'label' => 'متوسط', 'days' => $days];
    }

    public static function smsCount(int $companyId, int $customerId): int
    {
        return (int) DB::scalar("SELECT COUNT(*) FROM notifications WHERE company_id = ? AND customer_id = ? AND channel = 'sms'", [$companyId, $customerId]);
    }

    /** تعداد وام‌هایی که این مشتری (با کد ملی) در آن‌ها ضامن است */
    public static function guaranteedCount(int $companyId, string $nationalCode): int
    {
        return (int) DB::scalar('SELECT COUNT(*) FROM loan_guarantors WHERE company_id = ? AND national_code = ?', [$companyId, $nationalCode]);
    }

    /** @return array<int,array{s:bool,o:bool,p:bool}> چیپ‌های پیامک هر قسط: س=سررسید، م=معوقه، پ=پرداخت */
    public static function installmentSms(int $companyId, int $customerId, array $installmentIds): array
    {
        $out = [];
        foreach ($installmentIds as $id) {
            $out[(int) $id] = ['s' => false, 'o' => false, 'p' => false];
        }
        if (!$out) {
            return [];
        }
        foreach (DB::all("SELECT dedupe_key FROM notifications WHERE company_id = ? AND customer_id = ? AND (dedupe_key LIKE 'due:%' OR dedupe_key LIKE 'over:%')", [$companyId, $customerId]) as $n) {
            $parts = explode(':', (string) $n['dedupe_key']);
            $iid = (int) ($parts[1] ?? 0);
            if (!isset($out[$iid])) {
                continue;
            }
            $k = $parts[0] === 'due' ? 's' : 'o';
            $out[$iid][$k] = true;
        }
        foreach (DB::all("SELECT pr.installment_id FROM payment_requests pr JOIN notifications n ON n.company_id = pr.company_id AND n.dedupe_key = CONCAT('pay:', pr.id)
                          WHERE pr.company_id = ? AND pr.customer_id = ? AND pr.installment_id IS NOT NULL", [$companyId, $customerId]) as $n) {
            if (isset($out[(int) $n['installment_id']])) {
                $out[(int) $n['installment_id']]['p'] = true;
            }
        }
        return $out;
    }

    /**
     * تخفیف (بخشودگی) جریمه‌ی دیرکرد معوق؛ از قدیمی‌ترین قسط شروع می‌شود. فقط جریمه‌ی دریافت‌نشده کم می‌شود،
     * بنابراین سند حسابداری لازم نیست (درآمد جریمه هنگام دریافت ثبت می‌شود). داخل تراکنش اجرا شود.
     * @return int مبلغ اعمال‌شده
     */
    public static function waiveLateFee(int $companyId, int $loanId, ?int $installmentId, int $amount, int $userId, string $note = ''): int
    {
        if ($amount <= 0) {
            throw new UserError('مبلغ تخفیف معتبر نیست.');
        }
        $sql = "SELECT i.id, i.seq, i.late_fee_accrued, i.late_fee_paid FROM installments i JOIN loans l ON l.id = i.loan_id
                WHERE i.company_id = ? AND i.loan_id = ? AND l.status = 'active' AND i.late_fee_accrued > i.late_fee_paid";
        $params = [$companyId, $loanId];
        if ($installmentId !== null) {
            $sql .= ' AND i.id = ?';
            $params[] = $installmentId;
        }
        $rows = DB::all($sql . ' ORDER BY i.seq', $params);
        $open = 0;
        foreach ($rows as $r) {
            $open += (int) $r['late_fee_accrued'] - (int) $r['late_fee_paid'];
        }
        if ($open <= 0) {
            throw new UserError('جریمه‌ی دریافت‌نشده‌ای برای تخفیف وجود ندارد.');
        }
        if ($amount > $open) {
            throw new UserError('مبلغ تخفیف از جریمه‌ی باقی‌مانده (' . number_format($open) . ' ریال) بیشتر است.');
        }
        $left = $amount;
        foreach ($rows as $r) {
            if ($left <= 0) {
                break;
            }
            $take = min($left, (int) $r['late_fee_accrued'] - (int) $r['late_fee_paid']);
            $n = DB::exec(
                'UPDATE installments SET late_fee_accrued = late_fee_accrued - ?, fee_discount = fee_discount + ? WHERE id = ? AND company_id = ? AND late_fee_accrued - late_fee_paid >= ?',
                [$take, $take, $r['id'], $companyId, $take]
            );
            if ($n !== 1) {
                throw new UserError('تغییر هم‌زمان شناسایی شد؛ دوباره تلاش کنید.');
            }
            $left -= $take;
        }
        Audit::log('latefee.discount', 'loan', $loanId, ['amount' => $amount, 'installment_id' => $installmentId, 'note' => $note]);
        return $amount;
    }
}
