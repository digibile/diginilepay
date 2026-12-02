<?php
declare(strict_types=1);

namespace App\Modules\Print;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Fields;
use App\Services\Accounting;

/** نسخه‌های چاپی A4 (فاکتور، تسهیلات، سند، چک، مشتری، فروشنده، تسویه) با سربرگ شرکت */
final class PrintController extends Controller
{
    private function out(string $title, array $doc): void
    {
        $doc['heading'] = $doc['heading'] ?? $title;
        $this->view('print/doc', ['title' => $title, 'doc' => $doc], 'print', 'print');
    }

    public function order(array $p): void
    {
        $o = DB::one('SELECT o.*, m.name AS merchant_name, cu.full_name, cu.national_code, cu.mobile FROM orders o JOIN merchants m ON m.id = o.merchant_id JOIN customers cu ON cu.id = o.customer_id WHERE o.id = ? AND o.company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $items = DB::all('SELECT name, unit_price, qty FROM order_items WHERE order_id = ?', [$o['id']]);
        $rows = [];
        $sum = 0;
        foreach ($items as $i => $it) {
            $line = (int) $it['unit_price'] * (int) $it['qty'];
            $sum += $line;
            $rows[] = [$i + 1, $it['name'], num((int) $it['qty']), num((int) $it['unit_price']), num($line)];
        }
        $this->out('فاکتور فروش', ['number' => $o['id'], 'date' => substr((string) $o['created_at'], 0, 10), 'sections' => [
            ['title' => 'مشخصات خریدار و فروشنده', 'pairs' => [['خریدار', $o['full_name']], ['کد ملی', $o['national_code']], ['موبایل', $o['mobile']], ['فروشنده', $o['merchant_name']], ['نوع پرداخت', $o['payment_type'] === 'cash' ? 'نقدی' : 'اقساطی'], ['وضعیت', (string) $o['status']]]],
            ['title' => 'اقلام', 'table' => ['head' => ['ردیف', 'شرح کالا', 'تعداد', 'قیمت واحد (ریال)', 'مبلغ (ریال)'], 'rows' => $rows, 'foot' => ['', 'جمع کل', '', '', num((int) $o['total'])], 'num' => [0, 2, 3, 4]]],
        ], 'signs' => ['فروشنده', 'خریدار', 'مهر و امضا']]);
    }

    public function loan(array $p): void
    {
        $l = DB::one('SELECT l.*, cu.full_name, cu.national_code, cu.mobile, pl.name AS plan_name FROM loans l JOIN customers cu ON cu.id = l.customer_id LEFT JOIN loan_plans pl ON pl.id = l.plan_id WHERE l.id = ? AND l.company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $ins = DB::all('SELECT seq, due_date, principal_part, interest_part, amount, paid_amount, status FROM installments WHERE loan_id = ? AND company_id = ? ORDER BY seq', [$l['id'], $this->cid()]);
        if (!$ins) {
            $ins = \App\Services\LoanCalculator::schedule((int) $l['principal'], (int) $l['months'], (float) $l['annual_rate_percent'], date('Y-m-d'), (int) ($l['min_gap_days'] ?? 0));
        }
        $st = ['due' => 'سررسید نشده', 'partial' => 'پرداخت جزئی', 'paid' => 'پرداخت‌شده'];
        $rows = [];
        $tot = 0;
        foreach ($ins as $r) {
            $tot += (int) $r['amount'];
            $rows[] = [$r['seq'], jdate($r['due_date']), num((int) $r['principal_part']), num((int) $r['interest_part']), num((int) $r['amount']), $st[$r['status'] ?? 'due'] ?? 'پیش‌نمایش'];
        }
        $this->out('جدول اقساط تسهیلات', ['number' => $l['id'], 'date' => substr((string) $l['created_at'], 0, 10), 'sections' => [
            ['title' => 'مشخصات تسهیلات', 'pairs' => [['گیرنده', $l['full_name']], ['کد ملی', $l['national_code']], ['طرح', (string) $l['plan_name']], ['اصل تسهیلات', num((int) $l['principal']) . ' ریال'], ['تعداد اقساط', (string) $l['months']], ['نرخ سالانه', $l['annual_rate_percent'] . '٪'], ['وضعیت', (string) $l['status']], ['موبایل', $l['mobile']]]],
            ['title' => 'جدول اقساط', 'table' => ['head' => ['#', 'سررسید', 'اصل (ریال)', 'سود (ریال)', 'مبلغ قسط (ریال)', 'وضعیت'], 'rows' => $rows, 'foot' => ['', 'جمع', '', '', num($tot), ''], 'num' => [0, 2, 3, 4]]],
        ], 'signs' => ['گیرنده تسهیلات', 'ضامن', 'مهر و امضا شرکت']]);
    }

    public function journal(array $p): void
    {
        $e = DB::one('SELECT * FROM journal_entries WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $lines = DB::all('SELECT a.code, a.name, l.debit, l.credit, l.description FROM journal_lines l JOIN accounts a ON a.id = l.account_id WHERE l.entry_id = ? ORDER BY l.id', [$e['id']]);
        $d = $c = 0;
        $rows = [];
        foreach ($lines as $i => $l) {
            $d += (int) $l['debit'];
            $c += (int) $l['credit'];
            $rows[] = [$i + 1, $l['code'], $l['name'], (string) $l['description'], $l['debit'] ? num((int) $l['debit']) : '', $l['credit'] ? num((int) $l['credit']) : ''];
        }
        $this->out('سند حسابداری', ['number' => $e['entry_no'], 'date' => $e['entry_date'], 'sections' => [
            ['pairs' => [['شرح سند', $e['description']], ['مرجع', (string) ($e['reference'] ?? '—')], ['وضعیت', $e['status'] === 'final' ? 'قطعی' : 'موقت'], ['منبع', (string) $e['source_type']]]],
            ['title' => 'ردیف‌های سند', 'table' => ['head' => ['ردیف', 'کد', 'حساب', 'شرح', 'بدهکار', 'بستانکار'], 'rows' => $rows, 'foot' => ['', '', 'جمع', '', num($d), num($c)], 'num' => [0, 4, 5]]],
        ], 'signs' => ['تنظیم‌کننده', 'حسابدار', 'مدیر مالی']]);
    }

    public function treasury(array $p): void
    {
        $t = DB::one('SELECT t.*, a.name AS cash_name, c.name AS counter_name FROM treasury_docs t JOIN accounts a ON a.id = t.cash_account_id JOIN accounts c ON c.id = t.counter_account_id WHERE t.id = ? AND t.company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $recv = $t['kind'] === 'receipt';
        $this->out($recv ? 'رسید دریافت' : 'سند پرداخت', ['number' => $t['doc_no'], 'date' => $t['doc_date'], 'sections' => [
            ['title' => 'مشخصات', 'pairs' => [[$recv ? 'دریافت از' : 'پرداخت به', $t['party']], ['مبلغ', num((int) $t['amount']) . ' ریال'], ['روش', \App\Modules\Finance\TreasuryController::METHODS[$t['method']] ?? $t['method']], ['صندوق/بانک', $t['cash_name']], ['حساب مقابل', $t['counter_name']], ['مرجع', (string) ($t['reference'] ?? '—')], ['وضعیت', $t['status'] === 'posted' ? 'ثبت‌شده' : 'باطل']], 'note' => (string) ($t['description'] ?? '')],
        ], 'signs' => [$recv ? 'دریافت‌کننده' : 'پرداخت‌کننده', $recv ? 'پرداخت‌کننده' : 'دریافت‌کننده']]);
    }

    public function vat(array $p): void
    {
        $v = DB::one('SELECT v.*, b.name AS base_name FROM vat_invoices v JOIN accounts b ON b.id = v.base_account_id WHERE v.id = ? AND v.company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $sale = $v['kind'] === 'sale';
        $this->out($sale ? 'فاکتور فروش' : 'فاکتور خرید', ['number' => $v['inv_no'], 'date' => $v['inv_date'], 'sections' => [
            ['title' => $sale ? 'مشخصات خریدار' : 'مشخصات فروشنده', 'pairs' => [[$sale ? 'خریدار' : 'فروشنده', $v['party']], ['کد اقتصادی / شناسه ملی', (string) ($v['economic_code'] ?? '—')], ['وضعیت', $v['status'] === 'posted' ? 'ثبت‌شده' : 'باطل']], 'note' => (string) ($v['description'] ?? '')],
            ['title' => 'مبالغ', 'table' => ['head' => ['شرح', 'مبلغ (ریال)'], 'rows' => [[$v['base_name'], num((int) $v['base_amount'])], ['مالیات بر ارزش افزوده (' . (int) $v['rate_percent'] . '٪)', num((int) $v['vat_amount'])]], 'foot' => ['جمع کل', num((int) $v['total_amount'])], 'num' => [1]]],
        ], 'signs' => $sale ? ['فروشنده', 'خریدار', 'مهر و امضا'] : ['خریدار', 'فروشنده', 'مهر و امضا']]);
    }

    public function fixedAsset(array $p): void
    {
        $a = DB::one('SELECT * FROM fixed_assets WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $rows = [];
        $sum = 0;
        foreach (DB::all('SELECT period, amount FROM asset_depreciations WHERE asset_id = ? ORDER BY period', [$a['id']]) as $d) {
            $sum += (int) $d['amount'];
            $rows[] [] = \App\Core\Jalali::MONTHS[(int) $d['period'] % 12] . ' ' . intdiv((int) $d['period'], 12);
            $rows[count($rows) - 1][] = num((int) $d['amount']);
            $rows[count($rows) - 1][] = num((int) $a['cost'] - $sum);
        }
        $this->out('کارت دارایی ثابت', ['number' => $a['code'], 'date' => $a['acquire_date'], 'sections' => [
            ['title' => 'مشخصات', 'pairs' => [['نام', $a['name']], ['تاریخ تحصیل', jdate($a['acquire_date'])], ['بهای تمام‌شده', num((int) $a['cost']) . ' ریال'], ['ارزش باقیمانده', num((int) $a['salvage']) . ' ریال'], ['عمر مفید', (int) $a['life_months'] . ' ماه'], ['استهلاک انباشته', num($sum) . ' ریال'], ['ارزش دفتری', num((int) $a['cost'] - $sum) . ' ریال'], ['وضعیت', $a['status'] === 'active' ? 'فعال' : 'واگذارشده']]],
            ['title' => 'جدول استهلاک', 'table' => ['head' => ['دوره', 'استهلاک (ریال)', 'ارزش دفتری پس از آن (ریال)'], 'rows' => $rows, 'foot' => ['جمع', num($sum), ''], 'num' => [1, 2]]],
        ], 'signs' => ['تنظیم‌کننده', 'حسابدار', 'مدیر مالی']]);
    }

    public function cheque(array $p): void
    {
        $c = DB::one('SELECT * FROM cheques WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $this->out('برگه‌ی چک', ['number' => $c['cheque_no'], 'date' => $c['issue_date'], 'sections' => [
            ['title' => 'مشخصات چک', 'pairs' => [['جهت', $c['direction'] === 'received' ? 'دریافتی' : 'پرداختی'], ['شماره چک', $c['cheque_no']], ['بانک', $c['bank_name']], ['مبلغ', num((int) $c['amount']) . ' ریال'], ['تاریخ صدور', jdate($c['issue_date'])], ['سررسید', jdate($c['due_date'])], ['طرف حساب', $c['party']], ['وضعیت', (string) $c['status']]], 'note' => (string) $c['description']],
        ]]);
    }

    public function customer(array $p): void
    {
        $c = DB::one('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $sections = [['title' => 'مشخصات اصلی', 'pairs' => [['نام', $c['full_name']], ['کد ملی', $c['national_code']], ['موبایل', $c['mobile']], ['سقف اعتبار', num((int) $c['credit_limit']) . ' ریال'], ['کیف پول', num((int) $c['wallet_balance']) . ' ریال'], ['وضعیت', $c['status'] === 'active' ? 'فعال' : 'مسدود']]]];
        foreach (Fields::summary(\App\Services\ProfileSpecs::customer(), $c) as $title => $kv) {
            $pairs = [];
            foreach ($kv as $k => $v) {
                $pairs[] = [$k, $v];
            }
            $sections[] = ['title' => $title, 'pairs' => $pairs];
        }
        $this->out('پرونده‌ی مشتری', ['number' => $c['id'], 'date' => date('Y-m-d'), 'sections' => $sections, 'signs' => ['کارشناس', 'مدیر', 'مهر']]);
    }

    public function merchant(array $p): void
    {
        $m = DB::one('SELECT * FROM merchants WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $sections = [['title' => 'مشخصات اصلی', 'pairs' => [['نام', $m['name']], ['کمیسیون', ($m['commission_percent'] ?? '0') . '٪'], ['وضعیت', (string) $m['status']]]]];
        foreach (Fields::summary(\App\Services\ProfileSpecs::merchant(), $m) as $title => $kv) {
            $pairs = [];
            foreach ($kv as $k => $v) {
                $pairs[] = [$k, $v];
            }
            $sections[] = ['title' => $title, 'pairs' => $pairs];
        }
        $this->out('پرونده‌ی فروشنده', ['number' => $m['id'], 'date' => date('Y-m-d'), 'sections' => $sections]);
    }

    public function settlement(array $p): void
    {
        $s = DB::one('SELECT s.*, m.name AS merchant_name FROM settlements s JOIN merchants m ON m.id = s.merchant_id WHERE s.id = ? AND s.company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $this->out('صورت‌حساب تسویه فروشنده', ['number' => $s['id'], 'date' => substr((string) $s['created_at'], 0, 10), 'sections' => [
            ['title' => 'خلاصه‌ی تسویه', 'pairs' => [['فروشنده', $s['merchant_name']], ['تعداد سفارش', (string) $s['orders_count']], ['مبلغ ناخالص', num((int) $s['gross_amount']) . ' ریال'], ['کمیسیون', num((int) $s['commission_amount']) . ' ریال'], ['خالص پرداختی', num((int) $s['net_amount']) . ' ریال']]],
        ], 'signs' => ['مسئول مالی', 'فروشنده', 'مهر و امضا']]);
    }
}
