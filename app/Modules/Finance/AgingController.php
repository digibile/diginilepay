<?php
declare(strict_types=1);

namespace App\Modules\Finance;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Jalali;

/** سن مطالبات و بدهی‌ها به تفکیک طرف‌حساب: اقساط تسهیلات فعال (مشتری) و چک‌های در جریان (دریافتنی/پرداختنی) */
final class AgingController extends Controller
{
    public const BUCKETS = ['current' => 'سررسید نشده', 'd30' => '1 تا 30 روز', 'd60' => '31 تا 60 روز', 'd90' => '61 تا 90 روز', 'd90p' => 'بیش از 90 روز'];

    public function index(): void
    {
        $asOf = Jalali::parse($this->input('as_of')) ?? date('Y-m-d');
        $recv = [];
        $pay = [];
        $rows = DB::all("SELECT c.id AS cid, c.full_name AS party, i.due_date, (i.amount - i.paid_amount) AS rest FROM installments i JOIN loans l ON l.id = i.loan_id JOIN customers c ON c.id = l.customer_id WHERE i.company_id = ? AND l.status = 'active' AND i.status <> 'paid' AND i.amount > i.paid_amount", [$this->cid()]);
        foreach ($rows as $r) {
            $this->add($recv, 'c' . $r['cid'], $r['party'], '/customers/' . $r['cid'], $r['due_date'], (int) $r['rest'], $asOf);
        }
        foreach (DB::all("SELECT party, direction, due_date, amount FROM cheques WHERE company_id = ? AND status IN ('in_hand', 'deposited', 'issued')", [$this->cid()]) as $r) {
            if ($r['direction'] === 'received') {
                $this->add($recv, 'p' . $r['party'], $r['party'] . ' (چک)', null, $r['due_date'], (int) $r['amount'], $asOf);
            } else {
                $this->add($pay, 'p' . $r['party'], $r['party'] . ' (چک)', null, $r['due_date'], (int) $r['amount'], $asOf);
            }
        }
        foreach ([&$recv, &$pay] as &$list) {
            uasort($list, static fn ($a, $b) => $b['total'] <=> $a['total']);
        }
        unset($list);
        $this->view('aging/index', ['title' => 'سن مطالبات و بدهی‌ها', 'asOf' => $asOf, 'recv' => $recv, 'pay' => $pay, 'totR' => $this->totals($recv), 'totP' => $this->totals($pay)], 'accounting');
    }

    private function add(array &$list, string $key, string $party, ?string $url, string $due, int $amount, string $asOf): void
    {
        $days = (int) floor((strtotime($asOf) - strtotime($due)) / 86400);
        $b = $days <= 0 ? 'current' : ($days <= 30 ? 'd30' : ($days <= 60 ? 'd60' : ($days <= 90 ? 'd90' : 'd90p')));
        $list[$key] ??= ['party' => $party, 'url' => $url, 'total' => 0] + array_fill_keys(array_keys(self::BUCKETS), 0);
        $list[$key][$b] += $amount;
        $list[$key]['total'] += $amount;
    }

    private function totals(array $list): array
    {
        $t = ['total' => 0] + array_fill_keys(array_keys(self::BUCKETS), 0);
        foreach ($list as $r) {
            foreach ($t as $k => $_) {
                $t[$k] += $r[$k];
            }
        }
        return $t;
    }
}
