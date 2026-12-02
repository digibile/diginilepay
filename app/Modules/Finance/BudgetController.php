<?php
declare(strict_types=1);

namespace App\Modules\Finance;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Jalali;
use App\Core\Validator;

/** بودجه: ورود بودجه‌ی ماهانه و گزارش بودجه در برابر عملکرد (فقط اسناد قطعی) */
final class BudgetController extends Controller
{
    public function index(): void
    {
        $fy = $this->fy();
        $accounts = $this->accounts();
        $budget = $this->budgetMap($fy['id']);
        $actual = $this->actualMap($fy);
        $rows = [];
        $tot = ['revenue' => [0, 0], 'expense' => [0, 0]];
        foreach ($accounts as $a) {
            $b = array_sum($budget[$a['id']] ?? []);
            $x = array_sum($actual[$a['id']] ?? []);
            if ($b === 0 && $x === 0) {
                continue;
            }
            $rows[] = ['a' => $a, 'budget' => $b, 'actual' => $x, 'b' => $budget[$a['id']] ?? [], 'x' => $actual[$a['id']] ?? []];
            $tot[$a['type']][0] += $b;
            $tot[$a['type']][1] += $x;
        }
        $this->view('budget/index', ['title' => 'بودجه و عملکرد', 'fy' => $fy, 'years' => $this->years(), 'rows' => $rows, 'tot' => $tot], 'accounting');
    }

    public function edit(): void
    {
        $fy = $this->fy();
        $this->view('budget/form', ['title' => 'ورود بودجه', 'fy' => $fy, 'years' => $this->years(), 'accounts' => $this->accounts(), 'budget' => $this->budgetMap($fy['id'])], 'accounting');
    }

    public function save(): void
    {
        $fy = $this->fy();
        $back = '/budget/edit?fy=' . $fy['id'];
        if ($fy['status'] !== 'open') {
            $this->fail($back, ['سال مالی بسته است و بودجه‌ی آن قابل ویرایش نیست.']);
        }
        $valid = array_column($this->accounts(), 'id');
        $in = $_POST['b'] ?? [];
        $errors = [];
        $set = [];
        if (is_array($in)) {
            foreach ($in as $aid => $months) {
                if (!in_array((int) $aid, array_map('intval', $valid), true) || !is_array($months)) {
                    continue;
                }
                for ($m = 1; $m <= 12; $m++) {
                    $raw = trim((string) ($months[$m] ?? ''));
                    if ($raw === '') {
                        continue;
                    }
                    $v = Validator::amount($raw);
                    if ($v === null) {
                        $errors[] = 'مبلغ نامعتبر برای حساب ' . (int) $aid . ' ماه ' . $m;
                        continue;
                    }
                    $set[] = [(int) $aid, $m, $v];
                }
            }
        }
        if ($errors) {
            $this->fail($back, array_slice($errors, 0, 5));
        }
        DB::tx(function () use ($fy, $set) {
            DB::exec('DELETE FROM budget_lines WHERE company_id = ? AND fiscal_year_id = ?', [$this->cid(), $fy['id']]);
            foreach ($set as [$aid, $m, $v]) {
                if ($v > 0) {
                    DB::exec('INSERT INTO budget_lines (company_id, fiscal_year_id, account_id, month_no, amount) VALUES (?, ?, ?, ?, ?)', [$this->cid(), $fy['id'], $aid, $m, $v]);
                }
            }
            Audit::log('budget.save', 'fiscal_year', (int) $fy['id'], ['lines' => count($set)]);
        });
        $this->flash('success', 'بودجه ذخیره شد.');
        $this->redirect('/budget?fy=' . $fy['id']);
    }

    /** @return list<array<string,mixed>> */
    private function years(): array
    {
        return DB::all('SELECT id, title, start_date, end_date, status FROM fiscal_years WHERE company_id = ? ORDER BY start_date DESC', [$this->cid()]);
    }

    private function fy(): array
    {
        $years = $this->years();
        $want = (int) $this->input('fy', '0');
        foreach ($years as $y) {
            if ((int) $y['id'] === $want) {
                return $y;
            }
        }
        foreach ($years as $y) {
            if ($y['start_date'] <= date('Y-m-d') && $y['end_date'] >= date('Y-m-d')) {
                return $y;
            }
        }
        return $years[0] ?? $this->notFound();
    }

    /** حساب‌های سطح آخر درآمد و هزینه */
    private function accounts(): array
    {
        return DB::all("SELECT a.id, a.code, a.name, a.type FROM accounts a WHERE a.company_id = ? AND a.is_active = 1 AND a.type IN ('revenue','expense') AND NOT EXISTS (SELECT 1 FROM accounts c WHERE c.parent_id = a.id) ORDER BY a.type DESC, a.code", [$this->cid()]);
    }

    /** @return array<int,array<int,int>> account => month => amount */
    private function budgetMap(int $fyId): array
    {
        $m = [];
        foreach (DB::all('SELECT account_id, month_no, amount FROM budget_lines WHERE company_id = ? AND fiscal_year_id = ?', [$this->cid(), $fyId]) as $r) {
            $m[(int) $r['account_id']][(int) $r['month_no']] = (int) $r['amount'];
        }
        return $m;
    }

    /** عملکرد ماهانه: درآمد = بستانکار−بدهکار، هزینه = بدهکار−بستانکار؛ ماه نسبت به شروع سال مالی */
    private function actualMap(array $fy): array
    {
        $rows = DB::all("SELECT l.account_id, e.entry_date, a.type, SUM(l.debit) d, SUM(l.credit) c FROM journal_lines l JOIN journal_entries e ON e.id = l.entry_id JOIN accounts a ON a.id = l.account_id WHERE e.company_id = ? AND e.status = 'final' AND e.entry_date BETWEEN ? AND ? AND a.type IN ('revenue','expense') GROUP BY l.account_id, e.entry_date, a.type", [$this->cid(), $fy['start_date'], $fy['end_date']]);
        [$sy, $sm] = Jalali::yearMonth($fy['start_date']);
        $out = [];
        foreach ($rows as $r) {
            [$jy, $jm] = Jalali::yearMonth($r['entry_date']);
            $idx = ($jy - $sy) * 12 + ($jm - $sm) + 1;
            $idx = max(1, min(12, $idx));
            $v = $r['type'] === 'revenue' ? (int) $r['c'] - (int) $r['d'] : (int) $r['d'] - (int) $r['c'];
            $out[(int) $r['account_id']][$idx] = ($out[(int) $r['account_id']][$idx] ?? 0) + $v;
        }
        return $out;
    }
}
