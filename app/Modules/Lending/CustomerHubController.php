<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Core\Validator;
use App\Services\CreditService;
use App\Services\CustomerHubService as Hub;
use App\Services\LateFeeService;
use App\Services\LoanService;

/** پنجره‌های ۳۶۰ درجه‌ی مشتری: مشخصات، مدیریت وام، دفترچه‌ی اقساط، مبلغ تسویه‌ی آتی */
final class CustomerHubController extends Controller
{
    private const TABS = ['loans' => 'پرونده وام‌ها', 'requests' => 'درخواست وام‌ها', 'transactions' => 'تراکنش‌ها', 'sms' => 'پیامک‌ها', 'tickets' => 'تیکت‌ها', 'guarantees' => 'تضامین'];

    public function profile(array $p): void
    {
        $c = $this->customer($p['id']);
        $cid = $this->cid();
        $this->view('customers/profile', [
            'title' => 'مشخصات مشتری', 'customer' => $c,
            'accounts' => DB::all('SELECT * FROM customer_accounts WHERE company_id = ? AND customer_id = ? ORDER BY id', [$cid, $c['id']]),
            'good' => Hub::goodPayer($cid, (int) $c['id']), 'sms' => Hub::smsCount($cid, (int) $c['id']),
            'guaranteed' => Hub::guaranteedCount($cid, (string) $c['national_code']),
            'agentName' => $c['agent_id'] ? (string) DB::scalar('SELECT name FROM agents WHERE id = ? AND company_id = ?', [$c['agent_id'], $cid]) : '',
        ], 'customers');
    }

    public function addAccount(array $p): void
    {
        $c = $this->customer($p['id']);
        $bank = trim($this->input('bank_name'));
        $no = preg_replace('/\D/', '', $this->input('account_no'));
        $iban = strtoupper(preg_replace('/\s/', '', $this->input('iban')));
        if ($bank === '' || mb_strlen($bank) > 60) {
            $this->flash('error', 'نام بانک را وارد کنید.');
        } elseif ($no === '' && $iban === '') {
            $this->flash('error', 'شماره حساب یا شبا را وارد کنید.');
        } elseif ($iban !== '' && !preg_match('/^IR\d{24}$/', $iban)) {
            $this->flash('error', 'شماره شبا باید به‌شکل IR و 24 رقم باشد.');
        } else {
            $id = DB::insert('INSERT INTO customer_accounts (company_id, customer_id, bank_name, account_no, iban, holder_name, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [$this->cid(), $c['id'], $bank, $no ?: null, $iban ?: null, trim($this->input('holder_name')) ?: $c['full_name'], Auth::id(), date('Y-m-d H:i:s')]);
            Audit::log('customer.account_add', 'customer', (int) $c['id'], ['account_id' => $id, 'bank' => $bank]);
            $this->flash('success', 'شماره حساب افزوده شد.');
        }
        $this->redirect('/customers/' . $c['id'] . '/profile');
    }

    public function deleteAccount(array $p): void
    {
        $c = $this->customer($p['id']);
        $n = DB::exec('DELETE FROM customer_accounts WHERE id = ? AND customer_id = ? AND company_id = ?', [$p['aid'], $c['id'], $this->cid()]);
        if ($n === 1) {
            Audit::log('customer.account_delete', 'customer', (int) $c['id'], ['account_id' => (int) $p['aid']]);
            $this->flash('success', 'شماره حساب حذف شد.');
        }
        $this->redirect('/customers/' . $c['id'] . '/profile');
    }

    public function loans(array $p): void
    {
        $c = $this->customer($p['id']);
        $cid = $this->cid();
        $tab = isset(self::TABS[$this->input('tab')]) ? $this->input('tab') : 'loans';
        $data = ['title' => 'مدیریت وام', 'c' => $c, 'tab' => $tab, 'tabs' => self::TABS, 'today' => date('Y-m-d')];
        $data['good'] = Hub::goodPayer($cid, (int) $c['id']);
        $data['counts'] = [
            'loans' => (int) DB::scalar("SELECT COUNT(*) FROM loans WHERE company_id = ? AND customer_id = ? AND status IN ('active','closed')", [$cid, $c['id']]),
            'requests' => (int) DB::scalar("SELECT COUNT(*) FROM loans WHERE company_id = ? AND customer_id = ? AND status IN ('pending','rejected')", [$cid, $c['id']]),
            'sms' => Hub::smsCount($cid, (int) $c['id']),
            'tickets' => (int) DB::scalar('SELECT COUNT(*) FROM tickets WHERE company_id = ? AND customer_id = ?', [$cid, $c['id']]),
            'guarantees' => (int) DB::scalar('SELECT COUNT(*) FROM loan_guarantors g JOIN loans l ON l.id = g.loan_id WHERE g.company_id = ? AND l.customer_id = ?', [$cid, $c['id']]),
        ];
        if ($tab === 'loans') {
            $loans = DB::all("SELECT l.*, p.name AS plan_name FROM loans l JOIN loan_plans p ON p.id = l.plan_id WHERE l.company_id = ? AND l.customer_id = ? AND l.status IN ('active','closed') ORDER BY l.id DESC", [$cid, $c['id']]);
            foreach ($loans as &$l) {
                $l['stat'] = DB::one(
                    "SELECT COUNT(*) AS n, COALESCE(SUM(status = 'paid'), 0) AS paid_n, COALESCE(SUM(amount - paid_amount), 0) AS remaining, COALESCE(SUM(paid_amount), 0) AS paid_sum,
                            COALESCE(SUM(late_fee_accrued - late_fee_paid), 0) AS fee_open, COALESCE(SUM(fee_discount), 0) AS discount, COALESCE(SUM(late_fee_paid), 0) AS fee_paid,
                            COALESCE(SUM(CASE WHEN status <> 'paid' AND due_date < ? THEN 1 ELSE 0 END), 0) AS overdue_n
                     FROM installments WHERE company_id = ? AND loan_id = ?", [$data['today'], $cid, $l['id']]);
                $l['guarantors'] = (int) DB::scalar('SELECT COUNT(*) FROM loan_guarantors WHERE loan_id = ? AND company_id = ?', [$l['id'], $cid]);
                $l['locked'] = \App\Services\EditLock::check($cid, 'loan', $l) !== null;
            }
            unset($l);
            $data['loans'] = $loans;
        } elseif ($tab === 'requests') {
            $data['rows'] = DB::all("SELECT l.id, l.principal, l.months, l.status, l.decision_note, l.created_at, p.name AS plan_name FROM loans l JOIN loan_plans p ON p.id = l.plan_id WHERE l.company_id = ? AND l.customer_id = ? AND l.status IN ('pending','rejected') ORDER BY l.id DESC", [$cid, $c['id']]);
            $data['limits'] = DB::all('SELECT old_limit, new_limit, status, created_at FROM limit_requests WHERE company_id = ? AND customer_id = ? ORDER BY id DESC LIMIT 20', [$cid, $c['id']]);
        } elseif ($tab === 'transactions') {
            $data['wallet'] = DB::all('SELECT w.type, w.amount, w.balance_after, w.created_at, u.full_name AS by_name FROM wallet_transactions w LEFT JOIN users u ON u.id = w.created_by WHERE w.company_id = ? AND w.customer_id = ? ORDER BY w.id DESC LIMIT 60', [$cid, $c['id']]);
            $data['pays'] = DB::all('SELECT pm.amount, pm.method, pm.created_at, i.seq, l.id AS loan_id, u.full_name AS by_name FROM payments pm JOIN installments i ON i.id = pm.installment_id JOIN loans l ON l.id = pm.loan_id LEFT JOIN users u ON u.id = pm.created_by WHERE pm.company_id = ? AND l.customer_id = ? ORDER BY pm.id DESC LIMIT 60', [$cid, $c['id']]);
        } elseif ($tab === 'sms') {
            $data['rows'] = DB::all("SELECT template, body, status, created_at, sent_at FROM notifications WHERE company_id = ? AND customer_id = ? AND channel = 'sms' ORDER BY id DESC LIMIT 80", [$cid, $c['id']]);
        } elseif ($tab === 'tickets') {
            $data['rows'] = DB::all('SELECT id, subject, category, priority, status, created_at FROM tickets WHERE company_id = ? AND customer_id = ? ORDER BY id DESC LIMIT 50', [$cid, $c['id']]);
        } else {
            $data['rows'] = DB::all('SELECT g.full_name, g.national_code, g.mobile, g.relation, l.id AS loan_id, l.principal FROM loan_guarantors g JOIN loans l ON l.id = g.loan_id WHERE g.company_id = ? AND l.customer_id = ? ORDER BY g.id DESC', [$cid, $c['id']]);
            $data['asGuarantor'] = DB::all('SELECT l.id AS loan_id, l.principal, l.status, cu.full_name FROM loan_guarantors g JOIN loans l ON l.id = g.loan_id JOIN customers cu ON cu.id = l.customer_id WHERE g.company_id = ? AND g.national_code = ? ORDER BY l.id DESC', [$cid, $c['national_code']]);
        }
        $this->view('customers/loans-modal', $data, 'customers');
    }

    public function booklet(array $p): void
    {
        $loan = $this->loan($p['id']);
        $cid = $this->cid();
        $rows = DB::all('SELECT * FROM installments WHERE company_id = ? AND loan_id = ? ORDER BY seq', [$cid, $loan['id']]);
        $pays = [];
        foreach (DB::all('SELECT pm.installment_id, pm.amount, pm.method, pm.created_at, u.full_name AS by_name FROM payments pm LEFT JOIN users u ON u.id = pm.created_by WHERE pm.company_id = ? AND pm.loan_id = ? ORDER BY pm.id', [$cid, $loan['id']]) as $x) {
            $k = (int) $x['installment_id'];
            $pays[$k]['amount'] = ($pays[$k]['amount'] ?? 0) + (int) $x['amount'];
            $pays[$k]['methods'][$x['method']] = true;
            $pays[$k]['last'] = $x['created_at'];
            $pays[$k]['by'] = $x['by_name'];
        }
        $this->view('loans/booklet', [
            'title' => 'دفترچه اقساط', 'loan' => $loan, 'rows' => $rows, 'pays' => $pays, 'today' => date('Y-m-d'),
            'sms' => Hub::installmentSms($cid, (int) $loan['customer_id'], array_column($rows, 'id')),
            'customer' => DB::one('SELECT id, full_name, wallet_balance FROM customers WHERE id = ?', [$loan['customer_id']]),
        ], 'installments');
    }

    public function quote(array $p): void
    {
        $loan = $this->loan($p['id']);
        $q = $loan['status'] === 'active' ? LoanService::payoffQuote($this->cid(), (int) $loan['id']) : null;
        $this->view('loans/quote', ['title' => 'مبلغ تسویه آتی', 'loan' => $loan, 'q' => $q, 'today' => date('Y-m-d')], 'installments');
    }

    public function discountLoan(array $p): void
    {
        $loan = $this->loan($p['id']);
        $this->applyDiscount((int) $loan['id'], null);
    }

    public function discountInstallment(array $p): void
    {
        $i = DB::one('SELECT id, loan_id FROM installments WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $this->applyDiscount((int) $i['loan_id'], (int) $i['id']);
    }

    /** تغییر سررسید یک قسط پرداخت‌نشده؛ باید بین سررسید قسط قبلی و بعدی بماند */
    public function reschedule(array $p): void
    {
        $i = DB::one("SELECT i.id, i.loan_id, i.seq, i.due_date, i.paid_amount, i.status FROM installments i JOIN loans l ON l.id = i.loan_id WHERE i.id = ? AND i.company_id = ? AND l.status = 'active'", [$p['id'], $this->cid()]) ?? $this->notFound();
        try {
            $new = \App\Core\Jalali::parse($this->input('due_date')) ?? throw new UserError('تاریخ شمسی معتبر نیست (مثال: 1405/09/15).');
            if ($i['status'] !== 'due' || (int) $i['paid_amount'] > 0) {
                throw new UserError('فقط قسط پرداخت‌نشده قابل تغییر سررسید است.');
            }
            $prev = DB::scalar('SELECT due_date FROM installments WHERE loan_id = ? AND seq = ?', [$i['loan_id'], (int) $i['seq'] - 1]);
            $next = DB::scalar('SELECT due_date FROM installments WHERE loan_id = ? AND seq = ?', [$i['loan_id'], (int) $i['seq'] + 1]);
            if (($prev && $new <= $prev) || ($next && $new >= $next)) {
                throw new UserError('سررسید باید بعد از قسط قبلی و قبل از قسط بعدی باشد.');
            }
            DB::tx(function () use ($i, $new) {
                DB::exec('UPDATE installments SET due_date = ? WHERE id = ? AND company_id = ? AND status = \'due\' AND paid_amount = 0', [$new, $i['id'], $this->cid()]);
                Audit::log('installment.reschedule', 'loan', (int) $i['loan_id'], ['seq' => (int) $i['seq'], 'from' => $i['due_date'], 'to' => $new]);
            });
            $this->flash('success', 'سررسید قسط تغییر کرد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/loans/' . (int) $i['loan_id'] . '/booklet');
    }

    public function editAmount(array $p): void
    {
        $i = DB::one('SELECT id, loan_id, seq FROM installments WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        try {
            $amount = Validator::amount($this->input('amount')) ?? throw new UserError('مبلغ معتبر نیست.');
            $r = DB::tx(fn () => LoanService::editAmount($this->cid(), (int) $i['id'], $amount));
            Audit::log('installment.amount', 'loan', (int) $i['loan_id'], ['seq' => (int) $i['seq']] + $r);
            $this->flash('success', 'مبلغ قسط تغییر کرد و اختلاف روی آخرین قسط پرداخت‌نشده جبران شد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/loans/' . (int) $i['loan_id'] . '/booklet');
    }

    private function applyDiscount(int $loanId, ?int $instId): never
    {
        $amount = Validator::amount($this->input('amount'));
        try {
            if ($amount === null) {
                throw new UserError('مبلغ تخفیف معتبر نیست.');
            }
            DB::tx(fn () => \App\Services\CustomerHubService::waiveLateFee($this->cid(), $loanId, $instId, $amount, Auth::id(), trim($this->input('note'))));
            $this->flash('success', 'تخفیف جریمه ثبت شد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect($this->input('back') === 'loans'
            ? '/customers/' . (int) DB::scalar('SELECT customer_id FROM loans WHERE id = ?', [$loanId]) . '/loans'
            : '/loans/' . $loanId . '/booklet');
    }

    private function customer(int|string $id): array
    {
        return DB::one('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }

    private function loan(int|string $id): array
    {
        return DB::one('SELECT l.*, p.name AS plan_name FROM loans l JOIN loan_plans p ON p.id = l.plan_id WHERE l.id = ? AND l.company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }
}
