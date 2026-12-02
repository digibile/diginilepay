<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\UserError;

/** تسویه‌ی سفارش‌های تأییدشده‌ی فروشنده؛ هم تسویه‌ی مستقیم و هم اجرای پس از تأیید دوم از همین‌جا می‌گذرد. */
final class SettlementService
{
    /** @return array{count:int, gross:int, comm:int, net:int} */
    public static function preview(int $companyId, int $merchantId): array
    {
        $r = DB::one("SELECT COUNT(*) AS c, COALESCE(SUM(total),0) AS g, COALESCE(SUM(commission_amount),0) AS m FROM orders WHERE company_id = ? AND merchant_id = ? AND status = 'confirmed' AND settlement_id IS NULL", [$companyId, $merchantId]);
        return ['count' => (int) $r['c'], 'gross' => (int) $r['g'], 'comm' => (int) $r['m'], 'net' => (int) $r['g'] - (int) $r['m']];
    }

    /** @return int مبلغ خالص @throws UserError */
    public static function settle(int $companyId, array $m, int $userId): int
    {
        return (int) DB::tx(function () use ($companyId, $m, $userId) {
            $orders = DB::all("SELECT id, total, commission_amount FROM orders WHERE company_id = ? AND merchant_id = ? AND status = 'confirmed' AND settlement_id IS NULL", [$companyId, $m['id']]);
            if (!$orders) {
                throw new UserError('سفارش تسویه‌نشده‌ای برای این فروشنده وجود ندارد.');
            }
            $gross = (int) array_sum(array_column($orders, 'total'));
            $comm = (int) array_sum(array_column($orders, 'commission_amount'));
            $net = $gross - $comm;
            if ($net <= 0) {
                throw new UserError('مبلغ خالص تسویه صفر است.');
            }
            $sid = DB::insert(
                'INSERT INTO settlements (company_id, merchant_id, gross_amount, commission_amount, net_amount, orders_count, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$companyId, $m['id'], $gross, $comm, $net, count($orders), $userId, date('Y-m-d H:i:s')]
            );
            $ids = array_map('intval', array_column($orders, 'id'));
            $in = implode(',', array_fill(0, count($ids), '?'));
            if (DB::exec("UPDATE orders SET settlement_id = ? WHERE id IN ($in) AND settlement_id IS NULL AND status = 'confirmed'", [$sid, ...$ids]) !== count($ids)) {
                throw new UserError('تسویه هم‌زمان شناسایی شد؛ دوباره تلاش کنید.');
            }
            Accounting::post($companyId, 'تسویه فروشنده ' . $m['name'], [[Accounting::MERCHANT, $net, 0], [Accounting::CASH, 0, $net]], 'settlement', $sid, $userId);
            Audit::log('merchant.settle', 'merchant', (int) $m['id'], ['settlement' => $sid, 'net' => $net, 'orders' => count($ids)], $companyId);
            return $net;
        });
    }
}
