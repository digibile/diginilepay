<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database as DB;
use App\Core\UserError;

/**
 * لغو/بازپرداخت سفارش. فقط دو حالت امن پشتیبانی می‌شود:
 *  - سفارش نقدی تأییدشده‌ی تسویه‌نشده: بازگشت مبلغ به کیف پول + سند معکوس + برگشت موجودی؛
 *  - سفارش اقساطی در انتظار: رد درخواست تسهیلات (سفارش لغو و موجودی برگردانده می‌شود).
 * سفارش تسویه‌شده یا اقساطی فعال به‌دلیل اثر مالی پیچیده (برگشت سند تسویه/جدول اقساط) از این مسیر مجاز نیست.
 */
final class RefundService
{
    /** @throws UserError */
    public static function cancel(int $companyId, int $orderId, string $reason): string
    {
        $reason = mb_substr(trim($reason), 0, 250);
        if ($reason === '') {
            throw new UserError('دلیل لغو را بنویسید.');
        }
        return DB::tx(function () use ($companyId, $orderId, $reason) {
            $o = DB::one('SELECT * FROM orders WHERE id = ? AND company_id = ?', [$orderId, $companyId]);
            if (!$o) {
                throw new UserError('سفارش یافت نشد.');
            }
            $uid = Auth::id();
            $now = date('Y-m-d H:i:s');
            if ($o['payment_type'] === 'cash') {
                if ($o['status'] !== 'confirmed') {
                    throw new UserError('فقط سفارش تأییدشده قابل بازپرداخت است.');
                }
                if ($o['settlement_id'] !== null) {
                    throw new UserError('سفارش در تسویه‌ی فروشنده لحاظ شده و از این مسیر قابل بازپرداخت نیست.');
                }
                if (DB::exec("UPDATE orders SET status = 'cancelled' WHERE id = ? AND company_id = ? AND status = 'confirmed' AND settlement_id IS NULL", [$orderId, $companyId]) !== 1) {
                    throw new UserError('وضعیت سفارش هم‌زمان تغییر کرد.');
                }
                $total = (int) $o['total'];
                $comm = (int) $o['commission_amount'];
                DB::exec('UPDATE customers SET wallet_balance = wallet_balance + ? WHERE id = ? AND company_id = ?', [$total, $o['customer_id'], $companyId]);
                $bal = (int) DB::scalar('SELECT wallet_balance FROM customers WHERE id = ?', [$o['customer_id']]);
                DB::exec(
                    "INSERT INTO wallet_transactions (company_id, customer_id, type, amount, balance_after, ref_id, created_by, created_at) VALUES (?, ?, 'order', ?, ?, ?, ?, ?)",
                    [$companyId, $o['customer_id'], $total, $bal, $orderId, $uid, $now]
                );
                Accounting::post($companyId, 'بازپرداخت سفارش نقدی #' . $orderId, [
                    [Accounting::MERCHANT, $total - $comm, 0],
                    [Accounting::COMMISSION, $comm, 0],
                    [Accounting::WALLET, 0, $total],
                ], 'order_refund', $orderId, $uid);
                $kind = 'refund';
                $msg = 'سفارش لغو و مبلغ به کیف پول مشتری برگشت.';
            } else {
                if ($o['status'] !== 'pending' || !$o['loan_id']) {
                    throw new UserError('سفارش اقساطی فقط تا پیش از تأیید تسهیلات قابل لغو است.');
                }
                $loan = DB::one('SELECT * FROM loans WHERE id = ? AND company_id = ?', [$o['loan_id'], $companyId]);
                if (!$loan || !LoanService::reject($loan, $uid, 'لغو سفارش: ' . $reason)) {
                    throw new UserError('تسهیلات این سفارش دیگر در انتظار نیست.');
                }
                $total = 0;
                $kind = 'cancel';
                $msg = 'سفارش لغو و درخواست تسهیلات رد شد.';
            }
            foreach (DB::all('SELECT product_id, qty FROM order_items WHERE order_id = ?', [$orderId]) as $it) {
                if ($kind === 'refund') {
                    DB::exec('UPDATE products SET stock = stock + ? WHERE id = ? AND company_id = ?', [$it['qty'], $it['product_id'], $companyId]);
                    StockService::log($companyId, (int) $it['product_id'], (int) $it['qty'], null, 'return', $reason, $orderId);
                }
            }
            DB::exec(
                'INSERT INTO order_returns (company_id, order_id, kind, amount, reason, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$companyId, $orderId, $kind, $total, $reason, $uid, $now]
            );
            Audit::log('order.' . $kind, 'order', $orderId, ['amount' => $total, 'reason' => $reason]);
            return $msg;
        });
    }
}
