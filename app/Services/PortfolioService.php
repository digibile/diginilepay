<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;

/**
 * شاخص‌های ریسک سبد: PAR (سهم مانده‌ی تسهیلات دارای تأخیر بیش از N روز)، NPL (PAR90) و کارایی وصول.
 * مبنا: مانده‌ی قابل‌پرداخت اقساط تسهیلات فعال؛ یک تسهیلات با قسط معوق به‌طور کامل در PAR می‌آید (تعریف رایج).
 */
final class PortfolioService
{
    public const PAR_DAYS = [1, 7, 30, 90];

    /** @return array{outstanding:int,loans:int,par:array<int,array{amount:int,loans:int,pct:float}>,npl_pct:float,efficiency_pct:?float,due_month:int,paid_month:int,top:array} */
    public static function kpis(int $companyId, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $loans = [];
        foreach (DB::all(
            "SELECT l.id, l.customer_id, cu.full_name, (i.amount - i.paid_amount) AS rem, i.due_date, i.status
             FROM installments i JOIN loans l ON l.id = i.loan_id JOIN customers cu ON cu.id = l.customer_id
             WHERE i.company_id = ? AND l.status = 'active' AND i.status <> 'paid'",
            [$companyId]
        ) as $r) {
            $id = (int) $r['id'];
            $loans[$id] ??= ['rem' => 0, 'max_late' => 0, 'name' => $r['full_name'], 'customer_id' => (int) $r['customer_id']];
            $loans[$id]['rem'] += (int) $r['rem'];
            $loans[$id]['max_late'] = max($loans[$id]['max_late'], CollectionCaseService::daysLate($r['due_date'], $today));
        }
        $outstanding = array_sum(array_column($loans, 'rem'));
        $par = [];
        foreach (self::PAR_DAYS as $d) {
            $amt = 0;
            $cnt = 0;
            foreach ($loans as $l) {
                if ($l['max_late'] >= $d) {
                    $amt += $l['rem'];
                    $cnt++;
                }
            }
            $par[$d] = ['amount' => $amt, 'loans' => $cnt, 'pct' => $outstanding > 0 ? round($amt / $outstanding * 100, 1) : 0.0];
        }
        // کارایی وصول ماه جاری: پرداخت‌شده ÷ سررسید‌شده در همین ماه میلادی
        $from = date('Y-m-01', strtotime($today));
        $to = $today;
        $due = (int) DB::scalar("SELECT COALESCE(SUM(i.amount), 0) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE i.company_id = ? AND l.status IN ('active','closed') AND i.due_date BETWEEN ? AND ?", [$companyId, $from, $to]);
        $paid = (int) DB::scalar("SELECT COALESCE(SUM(CASE WHEN i.paid_amount > i.amount THEN i.amount ELSE i.paid_amount END), 0) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE i.company_id = ? AND l.status IN ('active','closed') AND i.due_date BETWEEN ? AND ?", [$companyId, $from, $to]);
        uasort($loans, static fn ($a, $b) => $b['max_late'] <=> $a['max_late'] ?: $b['rem'] <=> $a['rem']);
        $top = [];
        foreach (array_slice($loans, 0, 8, true) as $id => $l) {
            if ($l['max_late'] > 0) {
                $top[] = ['loan_id' => $id] + $l;
            }
        }
        return [
            'outstanding' => $outstanding, 'loans' => count($loans), 'par' => $par, 'npl_pct' => $par[90]['pct'],
            'efficiency_pct' => $due > 0 ? round($paid / $due * 100, 1) : null, 'due_month' => $due, 'paid_month' => $paid, 'top' => $top,
        ];
    }

    /** ثبت (یا به‌روزرسانی) اسنپ‌شات یک روز؛ با bin/snapshot.php هر شب اجرا می‌شود. */
    public static function snapshot(int $companyId, ?string $date = null): void
    {
        $date ??= date('Y-m-d');
        $k = self::kpis($companyId, $date);
        $vals = [
            (int) $k['outstanding'], (int) $k['loans'],
            $k['par'][1]['amount'], $k['par'][7]['amount'], $k['par'][30]['amount'], $k['par'][90]['amount'],
            $k['par'][1]['loans'], $k['par'][30]['loans'], $k['par'][90]['loans'],
        ];
        $exists = DB::scalar('SELECT id FROM portfolio_snapshots WHERE company_id = ? AND snap_date = ?', [$companyId, $date]);
        if ($exists) {
            DB::exec('UPDATE portfolio_snapshots SET outstanding = ?, loans_count = ?, par1_amount = ?, par7_amount = ?, par30_amount = ?, par90_amount = ?, par1_loans = ?, par30_loans = ?, par90_loans = ? WHERE id = ?', [...$vals, $exists]);
            return;
        }
        DB::exec(
            'INSERT INTO portfolio_snapshots (company_id, snap_date, outstanding, loans_count, par1_amount, par7_amount, par30_amount, par90_amount, par1_loans, par30_loans, par90_loans, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$companyId, $date, ...$vals, date('Y-m-d H:i:s')]
        );
    }

    /** @return list<array<string,mixed>> قدیمی‌ترین به جدیدترین، با درصدهای محاسبه‌شده */
    public static function trend(int $companyId, int $limit = 30): array
    {
        $rows = array_reverse(DB::all('SELECT * FROM portfolio_snapshots WHERE company_id = ? ORDER BY snap_date DESC LIMIT ' . (int) $limit, [$companyId]));
        foreach ($rows as &$r) {
            $o = (int) $r['outstanding'];
            foreach ([1, 7, 30, 90] as $d) {
                $r['par' . $d . '_pct'] = $o > 0 ? round((int) $r['par' . $d . '_amount'] / $o * 100, 1) : 0.0;
            }
        }
        return $rows;
    }
}
