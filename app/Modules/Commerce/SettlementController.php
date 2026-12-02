<?php
declare(strict_types=1);

namespace App\Modules\Commerce;

use App\Core\Controller;
use App\Core\Csv;
use App\Core\Database as DB;
use App\Core\Jalali;
use App\Core\Paginator;

/** فهرست تسویه‌ها و صورتحساب قابل چاپ/CSV هر تسویه. */
final class SettlementController extends Controller
{
    public function index(): void
    {
        $merchant = (int) $this->input('merchant', '0');
        $where = 's.company_id = ?';
        $par = [$this->cid()];
        if ($merchant > 0) {
            $where .= ' AND s.merchant_id = ?';
            $par[] = $merchant;
        }
        $total = (int) DB::scalar("SELECT COUNT(*) FROM settlements s WHERE $where", $par);
        $pg = Paginator::make($total, (int) $this->input('page', '1'), 20);
        $rows = DB::all("SELECT s.*, m.name AS merchant_name FROM settlements s JOIN merchants m ON m.id = s.merchant_id WHERE $where ORDER BY s.id DESC LIMIT " . (int) $pg['per'] . ' OFFSET ' . (int) $pg['offset'], $par);
        $sum = DB::one("SELECT COALESCE(SUM(net_amount),0) AS net, COALESCE(SUM(commission_amount),0) AS comm, COALESCE(SUM(gross_amount),0) AS gross FROM settlements s WHERE $where", $par);
        $merchants = DB::all('SELECT id, name FROM merchants WHERE company_id = ? ORDER BY name', [$this->cid()]);
        $this->view('settlements/index', ['title' => 'تسویه فروشندگان', 'rows' => $rows, 'pg' => $pg, 'sum' => $sum, 'merchants' => $merchants, 'merchant' => $merchant], 'settlements');
    }

    private function find(int $id): array
    {
        return DB::one('SELECT s.*, m.name AS merchant_name, m.contact_name, m.mobile, m.commission_percent, u.full_name AS creator FROM settlements s JOIN merchants m ON m.id = s.merchant_id JOIN users u ON u.id = s.created_by WHERE s.id = ? AND s.company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }

    private function orders(int $sid): array
    {
        return DB::all('SELECT o.id, o.total, o.commission_amount, o.created_at, cu.full_name FROM orders o JOIN customers cu ON cu.id = o.customer_id WHERE o.settlement_id = ? AND o.company_id = ? ORDER BY o.id', [$sid, $this->cid()]);
    }

    public function show(array $p): void
    {
        $s = $this->find((int) $p['id']);
        $company = DB::one('SELECT name FROM companies WHERE id = ?', [$this->cid()]);
        $this->view('settlements/show', ['title' => 'صورتحساب تسویه #' . $s['id'], 's' => $s, 'orders' => $this->orders((int) $s['id']), 'company' => $company['name'] ?? ''], 'settlements');
    }

    public function export(array $p): void
    {
        $s = $this->find((int) $p['id']);
        $rows = array_map(static fn ($o) => [$o['id'], Jalali::format(substr($o['created_at'], 0, 10)), $o['full_name'], $o['total'], $o['commission_amount'], $o['total'] - $o['commission_amount']], $this->orders((int) $s['id']));
        Csv::send('settlement-' . $s['id'] . '.csv', ['سفارش', 'تاریخ', 'مشتری', 'ناخالص', 'کارمزد', 'خالص'], $rows);
    }
}
