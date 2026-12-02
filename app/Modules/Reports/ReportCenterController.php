<?php
declare(strict_types=1);

namespace App\Modules\Reports;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\Database as DB;
use App\Core\Jalali;
use App\Core\ListFilter;

/**
 * مرکز گزارش‌ها: هر گزارش یک تعریف ثابت (SQL فقط‌خواندنی، محدود به شرکت جاری) با بازه‌ی تاریخ شمسی و خروجی CSV/Excel.
 * نوع ستون‌ها: text | money | num | date | datetime | status | loanstatus | wtype
 */
final class ReportCenterController extends Controller
{
    private const LOAN_STATUS = ['pending' => 'در انتظار تأیید', 'active' => 'فعال', 'rejected' => 'ردشده', 'closed' => 'تسویه‌شده', 'cancelled' => 'لغوشده'];
    private const INST_STATUS = ['due' => 'پرداخت‌نشده', 'partial' => 'پرداخت جزئی', 'paid' => 'پرداخت‌شده'];
    private const WTYPE = ['topup' => 'شارژ', 'withdraw' => 'برداشت', 'refund' => 'بازگشت وجه', 'installment' => 'پرداخت قسط', 'order' => 'خرید'];

    /** @return array<string, array{title:string, icon:string, date:?string, from:string, select:string, cols:array<string,array{0:string,1:string}>, order:string, hint?:string}> */
    private static function defs(): array
    {
        $loanJoin = 'FROM loans l JOIN customers c ON c.id = l.customer_id JOIN loan_plans p ON p.id = l.plan_id';
        return [
            'loans' => ['title' => 'تسهیلات مشتریان بر اساس تاریخ', 'icon' => 'file-text', 'date' => 'l.created_at',
                'from' => $loanJoin . ' WHERE l.company_id = ?', 'order' => 'l.id DESC',
                'select' => 'l.id AS c0, c.full_name AS c1, p.name AS c2, l.principal AS c3, l.months AS c4, l.status AS c5, l.created_at AS c6',
                'cols' => ['c0' => ['شماره', 'num'], 'c1' => ['مشتری', 'text'], 'c2' => ['طرح', 'text'], 'c3' => ['مبلغ (ریال)', 'money'], 'c4' => ['اقساط', 'num'], 'c5' => ['وضعیت', 'loanstatus'], 'c6' => ['تاریخ ثبت', 'datetime']]],
            'due' => ['title' => 'سررسید اقساط بر اساس تاریخ', 'icon' => 'calendar', 'date' => 'i.due_date',
                'from' => "FROM installments i JOIN loans l ON l.id = i.loan_id JOIN customers c ON c.id = l.customer_id WHERE i.company_id = ? AND l.status IN ('active','closed')", 'order' => 'i.due_date, i.id',
                'select' => 'c.full_name AS c0, l.id AS c1, i.seq AS c2, i.due_date AS c3, i.amount AS c4, i.paid_amount AS c5, (i.amount - i.paid_amount) AS c6, i.status AS c7',
                'cols' => ['c0' => ['مشتری', 'text'], 'c1' => ['شماره تسهیلات', 'num'], 'c2' => ['قسط', 'num'], 'c3' => ['سررسید', 'date'], 'c4' => ['مبلغ قسط', 'money'], 'c5' => ['پرداخت‌شده', 'money'], 'c6' => ['مانده', 'money'], 'c7' => ['وضعیت', 'status']]],
            'org-due' => ['title' => 'سررسیدهای سازمانی (مشتریان حقوقی)', 'icon' => 'building', 'date' => 'i.due_date',
                'from' => "FROM installments i JOIN loans l ON l.id = i.loan_id JOIN customers c ON c.id = l.customer_id WHERE i.company_id = ? AND l.status = 'active' AND c.customer_type = 'legal' AND i.status <> 'paid'", 'order' => 'i.due_date, i.id',
                'select' => 'c.full_name AS c0, c.national_code AS c1, l.id AS c2, i.seq AS c3, i.due_date AS c4, (i.amount - i.paid_amount) AS c5, i.status AS c6',
                'cols' => ['c0' => ['شرکت/سازمان', 'text'], 'c1' => ['شناسه/کد ملی', 'text'], 'c2' => ['شماره تسهیلات', 'num'], 'c3' => ['قسط', 'num'], 'c4' => ['سررسید', 'date'], 'c5' => ['مانده', 'money'], 'c6' => ['وضعیت', 'status']],
                'hint' => 'فقط اقساط پرداخت‌نشده‌ی تسهیلات فعالِ مشتریان حقوقی.'],
            'payments' => ['title' => 'واریزها (وصولی‌ها) بر اساس تاریخ', 'icon' => 'banknote', 'date' => 'pa.created_at',
                'from' => 'FROM payments pa JOIN loans l ON l.id = pa.loan_id JOIN installments i ON i.id = pa.installment_id JOIN customers c ON c.id = l.customer_id LEFT JOIN users u ON u.id = pa.created_by WHERE pa.company_id = ?', 'order' => 'pa.id DESC',
                'select' => 'c.full_name AS c0, l.id AS c1, i.seq AS c2, pa.amount AS c3, pa.method AS c4, u.full_name AS c5, pa.created_at AS c6',
                'cols' => ['c0' => ['مشتری', 'text'], 'c1' => ['شماره تسهیلات', 'num'], 'c2' => ['قسط', 'num'], 'c3' => ['مبلغ (ریال)', 'money'], 'c4' => ['روش', 'method'], 'c5' => ['ثبت توسط', 'text'], 'c6' => ['زمان', 'datetime']]],
            'settled' => ['title' => 'مشتریانی که تسهیلات خود را تسویه کرده‌اند', 'icon' => 'check', 'date' => '(SELECT MAX(i.paid_at) FROM installments i WHERE i.loan_id = l.id)',
                'from' => $loanJoin . " WHERE l.company_id = ? AND l.status = 'closed'", 'order' => 'l.id DESC',
                'select' => 'c.full_name AS c0, c.national_code AS c1, l.id AS c2, p.name AS c3, l.principal AS c4, (SELECT MAX(i.paid_at) FROM installments i WHERE i.loan_id = l.id) AS c5',
                'cols' => ['c0' => ['مشتری', 'text'], 'c1' => ['کد ملی', 'text'], 'c2' => ['شماره تسهیلات', 'num'], 'c3' => ['طرح', 'text'], 'c4' => ['مبلغ (ریال)', 'money'], 'c5' => ['تاریخ تسویه', 'datetime']]],
            'customers' => ['title' => 'صورت وضعیت مشتریان (بدهی و کیف پول)', 'icon' => 'users', 'date' => null,
                'from' => "FROM customers c WHERE c.company_id = ?", 'order' => 'c.full_name',
                'select' => "c.full_name AS c0, c.national_code AS c1, c.mobile AS c2, c.credit_limit AS c3, c.wallet_balance AS c4, (SELECT COALESCE(SUM(i.amount - i.paid_amount), 0) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE l.customer_id = c.id AND l.status = 'active') AS c5",
                'cols' => ['c0' => ['مشتری', 'text'], 'c1' => ['کد ملی', 'text'], 'c2' => ['موبایل', 'text'], 'c3' => ['سقف اعتبار', 'money'], 'c4' => ['کیف پول', 'money'], 'c5' => ['بدهی جاری', 'money']],
                'hint' => 'تصویر لحظه‌ای؛ بازه‌ی تاریخ ندارد.'],
            'wallet' => ['title' => 'واریز و برداشت کیف پول', 'icon' => 'wallet', 'date' => 'w.created_at',
                'from' => 'FROM wallet_transactions w JOIN customers c ON c.id = w.customer_id WHERE w.company_id = ?', 'order' => 'w.id DESC',
                'select' => 'c.full_name AS c0, w.type AS c1, w.amount AS c2, w.balance_after AS c3, w.created_at AS c4',
                'cols' => ['c0' => ['مشتری', 'text'], 'c1' => ['نوع', 'wtype'], 'c2' => ['مبلغ (ریال)', 'signed'], 'c3' => ['مانده پس از تراکنش', 'money'], 'c4' => ['زمان', 'datetime']]],
            'guarantees' => ['title' => 'تضامین (ضامن‌های تسهیلات)', 'icon' => 'shield', 'date' => 'g.created_at',
                'from' => 'FROM loan_guarantors g JOIN loans l ON l.id = g.loan_id JOIN customers c ON c.id = l.customer_id WHERE g.company_id = ?', 'order' => 'g.id DESC',
                'select' => 'g.full_name AS c0, g.national_code AS c1, g.mobile AS c2, g.relation AS c3, l.id AS c4, c.full_name AS c5, l.principal AS c6, g.created_at AS c7',
                'cols' => ['c0' => ['ضامن', 'text'], 'c1' => ['کد ملی', 'text'], 'c2' => ['موبایل', 'text'], 'c3' => ['نسبت', 'text'], 'c4' => ['شماره تسهیلات', 'num'], 'c5' => ['وام‌گیرنده', 'text'], 'c6' => ['مبلغ تسهیلات', 'money'], 'c7' => ['تاریخ ثبت', 'datetime']]],
            'agents' => ['title' => 'صورت وضعیت نمایندگان و بازاریابان', 'icon' => 'user', 'date' => null,
                'from' => 'FROM agents a WHERE a.company_id = ?', 'order' => 'a.name',
                'select' => "a.name AS c0, a.mobile AS c1, (SELECT COUNT(*) FROM customers cu WHERE cu.agent_id = a.id) AS c2, (SELECT COUNT(*) FROM loans l JOIN customers cu ON cu.id = l.customer_id WHERE cu.agent_id = a.id AND l.status IN ('active','closed')) AS c3, (SELECT COALESCE(SUM(l.principal), 0) FROM loans l JOIN customers cu ON cu.id = l.customer_id WHERE cu.agent_id = a.id AND l.status IN ('active','closed')) AS c4",
                'cols' => ['c0' => ['نماینده', 'text'], 'c1' => ['موبایل', 'text'], 'c2' => ['تعداد مشتری', 'num'], 'c3' => ['تسهیلات فعال و تسویه‌شده', 'num'], 'c4' => ['جمع مبلغ تسهیلات', 'money']],
                'hint' => 'تصویر لحظه‌ای؛ بازه‌ی تاریخ ندارد.'],
            'plans' => ['title' => 'آمار طرح‌های تسهیلاتی', 'icon' => 'tag', 'date' => null,
                'from' => 'FROM loan_plans p WHERE p.company_id = ?', 'order' => 'p.name',
                'select' => "p.name AS c0, p.months AS c1, p.annual_rate_percent AS c2, (SELECT COUNT(*) FROM loans l WHERE l.plan_id = p.id) AS c3, (SELECT COUNT(*) FROM loans l WHERE l.plan_id = p.id AND l.status = 'active') AS c4, (SELECT COUNT(*) FROM loans l WHERE l.plan_id = p.id AND l.status = 'closed') AS c5, (SELECT COALESCE(SUM(l.principal), 0) FROM loans l WHERE l.plan_id = p.id AND l.status IN ('active','closed')) AS c6",
                'cols' => ['c0' => ['طرح', 'text'], 'c1' => ['اقساط', 'num'], 'c2' => ['نرخ سالانه (٪)', 'text'], 'c3' => ['کل درخواست‌ها', 'num'], 'c4' => ['فعال', 'num'], 'c5' => ['تسویه‌شده', 'num'], 'c6' => ['جمع مبلغ (فعال و تسویه‌شده)', 'money']],
                'hint' => 'تصویر لحظه‌ای؛ بازه‌ی تاریخ ندارد.'],
            'contracts' => ['title' => 'قراردادهای صادرشده (دیجیتال)', 'icon' => 'note', 'date' => 'lc.issued_at',
                'from' => 'FROM loan_contracts lc JOIN loans l ON l.id = lc.loan_id JOIN customers c ON c.id = l.customer_id LEFT JOIN users u ON u.id = lc.issued_by WHERE lc.company_id = ?', 'order' => 'lc.id DESC',
                'select' => 'l.id AS c0, c.full_name AS c1, l.principal AS c2, u.full_name AS c3, lc.issued_at AS c4',
                'cols' => ['c0' => ['شماره تسهیلات', 'num'], 'c1' => ['مشتری', 'text'], 'c2' => ['مبلغ (ریال)', 'money'], 'c3' => ['صادرکننده', 'text'], 'c4' => ['تاریخ صدور', 'datetime']],
                'hint' => 'قرارداد صادرشده و قابل چاپ؛ امضای دیجیتال/الکترونیکی مشتری در این نسخه وجود ندارد.'],
        ];
    }

    public function index(): void
    {
        $this->view('reports/center', ['title' => 'مرکز گزارش‌ها', 'defs' => self::defs()], 'report-center');
    }

    public function show(array $p): void
    {
        $defs = self::defs();
        $key = (string) $p['slug'];
        $d = $defs[$key] ?? $this->notFound();
        [$fromPart, $base] = explode(' WHERE ', $d['from'], 2);
        $lf = new ListFilter($_GET, $base, [$this->cid()]);
        if ($d['date'] !== null) {
            $lf->dateRange('from', 'to', $d['date']);
        }
        $sql = 'SELECT ' . $d['select'] . ' ' . $fromPart . ' WHERE ' . $lf->where . ' ORDER BY ' . $d['order'];
        if ($lf->isCsv()) {
            Audit::log('report.export', 'report', null, ['name' => 'center:' . $key]);
            $header = array_map(static fn ($c) => $c[0], array_values($d['cols']));
            Csv::send('report-' . $key . '.csv', $header, array_map(fn ($r) => $this->plain($r, $d['cols']), DB::all($sql, $lf->params)));
        }
        $total = (int) DB::scalar('SELECT COUNT(*) ' . $fromPart . ' WHERE ' . $lf->where, $lf->params);
        $rows = DB::all($sql . ' LIMIT 500', $lf->params);
        $this->view('reports/show', ['title' => $d['title'], 'key' => $key, 'd' => $d, 'lf' => $lf, 'rows' => $rows, 'total' => $total,
            'fields' => $d['date'] !== null ? [['key' => 'from', 'label' => 'از تاریخ', 'type' => 'date'], ['key' => 'to', 'label' => 'تا تاریخ', 'type' => 'date']] : [],
            'labels' => ['loanstatus' => self::LOAN_STATUS, 'status' => self::INST_STATUS, 'wtype' => self::WTYPE, 'method' => ['cash' => 'نقد', 'wallet' => 'کیف پول', 'online' => 'درگاه آنلاین']]], 'report-center');
    }

    /** مقدار ساده برای CSV */
    private function plain(array $r, array $cols): array
    {
        $out = [];
        foreach ($cols as $k => [, $type]) {
            $v = $r[$k] ?? '';
            $out[] = match ($type) {
                'loanstatus' => self::LOAN_STATUS[$v] ?? $v,
                'status' => self::INST_STATUS[$v] ?? $v,
                'wtype' => self::WTYPE[$v] ?? $v,
                'method' => ['cash' => 'نقد', 'wallet' => 'کیف پول', 'online' => 'درگاه آنلاین'][$v] ?? $v,
                'date' => $v ? Jalali::format((string) $v) : '',
                'datetime' => $v ? Jalali::format((string) $v, true) : '',
                default => $v,
            };
        }
        return $out;
    }
}
