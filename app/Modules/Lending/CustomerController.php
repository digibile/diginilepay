<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\Database as DB;
use App\Core\Jalali;
use App\Core\ListFilter;
use App\Core\UserError;
use App\Core\Paginator;
use App\Core\Validator;
use App\Services\Accounting;
use App\Services\CollectionService;
use App\Services\CreditService;
use App\Core\Fields;
use App\Services\NoteService;
use App\Services\ProfileSpecs;
use App\Services\StatusService;

final class CustomerController extends Controller
{
    private const SORTS = [
        'name' => 'c.full_name', 'credit' => 'c.credit_limit', 'income' => 'c.monthly_income', 'wallet' => 'c.wallet_balance', 'created' => 'c.id', 'debt' => 'debt',
    ];

    public function index(): void
    {
        $debtSql = "(SELECT COALESCE(SUM(i.amount - i.paid_amount), 0) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE l.customer_id = c.id AND l.status = 'active' AND i.status <> 'paid')";
        $lf = (new ListFilter($_GET, 'c.company_id = ?', [$this->cid()]))
            ->text('q', ['c.full_name', 'c.national_code', 'c.mobile', 'c.legal_name', 'c.email'])
            ->enum('status', 'c.status', ['active', 'blocked'])
            ->enum('type', 'c.customer_type', ['real', 'legal'])
            ->text('province', ['c.province', 'c.city'])
            ->amount('credit_min', 'credit_max', 'c.credit_limit')
            ->amount('income_min', 'income_max', 'c.monthly_income')
            ->amount('debt_min', 'debt_max', $debtSql)
            ->dateRange('from', 'to', 'c.created_at')
            ->sort(self::SORTS, 'created', 'c.id');
        $cid = $this->cid();
        $activeSql = "EXISTS (SELECT 1 FROM loans l WHERE l.customer_id = c.id AND l.status = 'active')";
        $nActive = (int) DB::scalar("SELECT COUNT(*) FROM customers c WHERE c.company_id = ? AND $activeSql", [$cid]);
        $nAll = (int) DB::scalar('SELECT COUNT(*) FROM customers WHERE company_id = ?', [$cid]);
        $tab = in_array($_GET['tab'] ?? '', ['active', 'all'], true) ? $_GET['tab'] : ($nActive > 0 ? 'active' : 'all');
        $lf->v['tab'] = $tab;
        if ($tab === 'active') {
            $lf->raw($activeSql);
        }
        $loanNo = preg_replace('/\D/', '', (string) ($_GET['loan_no'] ?? ''));
        if ($loanNo !== '') {
            $lf->v['loan_no'] = $loanNo;
            $lf->raw('EXISTS (SELECT 1 FROM loans l WHERE l.customer_id = c.id AND l.id = ?)', [(int) $loanNo]);
        }
        $agentId = (int) ($_GET['agent'] ?? 0);
        if ($agentId > 0) {
            $lf->v['agent'] = (string) $agentId;
            $lf->raw('c.agent_id = ?', [$agentId]);
        }
        if (($_GET['overdue'] ?? '') === '1') {
            $lf->v['overdue'] = '1';
            $lf->raw("EXISTS (SELECT 1 FROM installments i JOIN loans l ON l.id = i.loan_id WHERE l.customer_id = c.id AND i.status <> 'paid' AND i.due_date < ?)", [date('Y-m-d')]);
        }
        $sel = "SELECT c.id, c.national_code, c.full_name, c.mobile, c.email, c.province, c.city, c.customer_type, c.monthly_income, c.iban, c.credit_limit, c.wallet_balance, c.status, c.created_at, c.customer_code, c.agent_id, a.name AS agent_name, $debtSql AS debt,
                (SELECT COUNT(*) FROM loans l WHERE l.customer_id = c.id AND l.status = 'active') AS active_loans,
                (SELECT COUNT(*) FROM loans l WHERE l.customer_id = c.id AND l.status IN ('active','closed')) AS any_loans,
                (SELECT MIN(i.due_date) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE l.customer_id = c.id AND l.status = 'active' AND i.status <> 'paid' AND i.due_date < '" . date('Y-m-d') . "') AS oldest_due,
                (SELECT COUNT(*) FROM notifications n WHERE n.customer_id = c.id AND n.channel = 'sms') AS sms_n
                FROM customers c LEFT JOIN agents a ON a.id = c.agent_id WHERE {$lf->where} ORDER BY {$lf->order}";
        if ($lf->isCsv()) {
            Audit::log('report.export', 'report', null, ['name' => 'customers']);
            Csv::send('customers.csv', ['نام', 'کد ملی', 'موبایل', 'ایمیل', 'استان', 'شهر', 'نوع', 'درآمد ماهانه', 'سقف اعتبار', 'کیف پول', 'بدهی جاری', 'وضعیت', 'تاریخ ثبت'],
                array_map(static fn ($r) => [$r['full_name'], $r['national_code'], $r['mobile'], $r['email'], $r['province'], $r['city'], $r['customer_type'] === 'legal' ? 'حقوقی' : 'حقیقی', $r['monthly_income'], $r['credit_limit'], $r['wallet_balance'], $r['debt'], $r['status'] === 'active' ? 'فعال' : 'مسدود', Jalali::format(substr($r['created_at'], 0, 10))], DB::all($sel, $lf->params)));
        }
        $total = (int) DB::scalar("SELECT COUNT(*) FROM customers c WHERE {$lf->where}", $lf->params);
        $pg = Paginator::make($total, (int) $this->input('page', '1'));
        $rows = DB::all($sel . ' LIMIT ? OFFSET ?', [...$lf->params, $pg['per'], $pg['offset']]);
        foreach ($rows as &$row) {
            $row['good'] = \App\Services\CustomerHubService::classify((int) $row['any_loans'], $row['oldest_due']);
        }
        unset($row);
        $agents = DB::all('SELECT id, name FROM agents WHERE company_id = ? ORDER BY name', [$cid]);
        $this->view('customers/index', ['title' => 'مشتریان', 'rows' => $rows, 'pg' => $pg, 'lf' => $lf, 'tab' => $tab, 'nActive' => $nActive, 'nAll' => $nAll, 'agents' => $agents], 'customers');
    }

    public function create(): void
    {
        $this->view('customers/form', ['title' => 'مشتری جدید', 'customer' => null], 'customers');
    }

    public function store(): void
    {
        [$errors, $data] = $this->validated(null);
        if ($errors) {
            $this->fail('/customers/create', $errors);
        }
        $pending = \App\Services\LimitRequestService::needsApproval($this->cid(), 0, $data['credit_limit']);
        $id = DB::insert(
            'INSERT INTO customers (company_id, national_code, full_name, mobile, credit_limit) VALUES (?, ?, ?, ?, ?)',
            [$this->cid(), $data['national_code'], $data['full_name'], $data['mobile'], $pending ? 0 : $data['credit_limit']]
        );
        $this->saveExtras($id, $data['extra']);
        Audit::log('customer.create', 'customer', $id, ['credit_limit' => $pending ? 0 : $data['credit_limit']]);
        if ($pending) {
            \App\Services\LimitRequestService::change($this->cid(), $id, 0, $data['credit_limit'], Auth::id());
        }
        $this->flash('success', $pending ? 'مشتری ثبت شد؛ سقف اعتبار تا تأیید کاربر دیگر صفر است.' : 'مشتری ثبت شد.');
        $this->redirect('/customers/' . $id);
    }

    public function show(array $p): void
    {
        $c = $this->find($p['id']);
        $used = CreditService::used($this->cid(), (int) $c['id']);
        $loans = DB::all(
            'SELECT l.id, l.principal, l.months, l.status, l.created_at, p.name AS plan_name
             FROM loans l JOIN loan_plans p ON p.id = l.plan_id
             WHERE l.company_id = ? AND l.customer_id = ? ORDER BY l.id DESC LIMIT 20',
            [$this->cid(), $c['id']]
        );
        $wallet = DB::all(
            'SELECT type, amount, balance_after, created_at FROM wallet_transactions
             WHERE company_id = ? AND customer_id = ? ORDER BY id DESC LIMIT 20',
            [$this->cid(), $c['id']]
        );
        $orders = DB::all(
            'SELECT o.id, o.total, o.payment_type, o.status, o.created_at, m.name AS merchant_name
             FROM orders o JOIN merchants m ON m.id = o.merchant_id WHERE o.company_id = ? AND o.customer_id = ? ORDER BY o.id DESC LIMIT 10',
            [$this->cid(), $c['id']]
        );
        $notes = DB::all(
            'SELECT n.note, n.promise_date, n.created_at, u.full_name, l.id AS loan_id, i.seq
             FROM collection_notes n JOIN installments i ON i.id = n.installment_id JOIN loans l ON l.id = i.loan_id
             LEFT JOIN users u ON u.id = n.user_id
             WHERE n.company_id = ? AND l.customer_id = ? ORDER BY n.id DESC LIMIT 15',
            [$this->cid(), $c['id']]
        );
        $debt = DB::one(
            "SELECT COALESCE(SUM(i.amount - i.paid_amount), 0) AS remaining,
                    COALESCE(SUM(CASE WHEN i.due_date < ? THEN i.amount - i.paid_amount ELSE 0 END), 0) AS overdue,
                    COALESCE(SUM(CASE WHEN i.due_date < ? THEN 1 ELSE 0 END), 0) AS overdue_count
             FROM installments i JOIN loans l ON l.id = i.loan_id
             WHERE i.company_id = ? AND l.customer_id = ? AND l.status = 'active' AND i.status <> 'paid'",
            [date('Y-m-d'), date('Y-m-d'), $this->cid(), $c['id']]
        );
        $docs = DB::all('SELECT d.id, d.doc_type, d.original, d.status, d.reject_reason, d.created_at FROM customer_documents d WHERE d.company_id = ? AND d.customer_id = ? ORDER BY d.id DESC LIMIT 30', [$this->cid(), $c['id']]);
        $this->view('customers/show', [
            'checklists' => \App\Services\ChecklistService::forRef($this->cid(), 'customer', (int) $c['id']),
            'docs' => $docs, 'docsMissing' => \App\Services\DocumentService::missing($this->cid(), (int) $c['id']),
            'title' => $c['full_name'], 'c' => $c, 'profile' => Fields::summary(ProfileSpecs::customer(), $c), 'used' => $used,
            'available' => max(0, (int) $c['credit_limit'] - $used), 'loans' => $loans, 'wallet' => $wallet,
            'orders' => $orders, 'notes' => $notes, 'events' => Audit::events($this->cid(), 'customer', (int) $c['id']), 'internalNotes' => NoteService::list($this->cid(), 'customer', (int) $c['id']), 'debt' => $debt, 'history' => StatusService::history($this->cid(), 'customer', (int) $c['id']),
        ], 'customers');
    }

    public function status(array $p): void
    {
        $c = $this->find($p['id']);
        try {
            if ($this->input('to_status') === 'blocked' && $c['status'] !== 'blocked' && \App\Services\ApprovalService::blockNeeds($this->cid())) {
                $reason = trim($this->input('reason'));
                if (mb_strlen($reason) < 5) {
                    throw new UserError('دلیل تغییر وضعیت را (حداقل 5 نویسه) بنویسید.');
                }
                \App\Services\ApprovalService::request($this->cid(), 'customer_block', (int) $c['id'], 0, $reason, Auth::id());
                $this->flash('success', 'مسدودسازی ثبت شد و پس از تأیید کاربر دیگری اعمال می‌شود (صفحه‌ی «تأییدهای دومرحله‌ای»).');
                $this->redirect('/customers/' . $c['id']);
            }
            StatusService::change($this->cid(), 'customer', (int) $c['id'], $this->input('to_status'), $this->input('reason'), ['active', 'blocked']);
            $this->flash('success', 'وضعیت مشتری تغییر کرد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/customers/' . $c['id']);
    }

    public function edit(array $p): void
    {
        $this->view('customers/form', ['title' => 'ویرایش مشتری', 'customer' => $this->find($p['id'])], 'customers');
    }

    public function update(array $p): void
    {
        $c = $this->find($p['id']);
        [$errors, $data] = $this->validated($c);
        $back = $this->input('_back') === 'profile' ? '/customers/' . $c['id'] . '/profile' : null;
        if ($errors) {
            $this->fail($back ?? '/customers/' . $c['id'] . '/edit', $errors);
        }
        $limitResult = 'applied';
        DB::tx(function () use ($c, $data, &$limitResult) {
            DB::exec('UPDATE customers SET full_name = ?, mobile = ? WHERE id = ? AND company_id = ?', [$data['full_name'], $data['mobile'], $c['id'], $this->cid()]);
            $this->saveExtras((int) $c['id'], $data['extra']);
            if ((int) $data['credit_limit'] !== (int) $c['credit_limit']) {
                $limitResult = \App\Services\LimitRequestService::change($this->cid(), (int) $c['id'], (int) $c['credit_limit'], (int) $data['credit_limit'], Auth::id());
            }
        });
        $applied = $limitResult === 'applied' ? $data : ['credit_limit' => (int) $c['credit_limit']] + $data;
        Audit::log('customer.update', 'customer', (int) $c['id'], ['changes' => Audit::diff($c, $applied + $data['extra'], array_merge(['full_name', 'mobile', 'credit_limit'], Fields::keys(ProfileSpecs::customer())))]);
        $this->flash('success', $limitResult === 'pending' ? 'اطلاعات ذخیره شد؛ افزایش سقف اعتبار منتظر تأیید کاربر دیگر است و تا آن زمان سقف قبلی برقرار می‌ماند.' : 'اطلاعات مشتری ذخیره شد.');
        $this->redirect($back ?? '/customers/' . $c['id']);
    }

    public function bulkStatus(): void
    {
        try {
            $r = StatusService::bulk($this->cid(), 'customer', (array) ($_POST['ids'] ?? []), $this->input('to_status'), $this->input('reason'), ['active', 'blocked']);
            $this->flash($r['skipped'] ? 'error' : 'success', $r['ok'] . ' مورد تغییر کرد.' . ($r['skipped'] ? ' ردشده: ' . implode(' | ', array_slice($r['skipped'], 0, 5)) : ''));
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/customers');
    }

    public function topup(array $p): void
    {
        $c = $this->find($p['id']);
        $amount = Validator::amount($this->input('amount'));
        if ($amount === null) {
            $this->flash('error', 'مبلغ شارژ معتبر نیست.');
            $this->redirect('/customers/' . $c['id']);
        }
        DB::tx(fn () => CollectionService::topup($this->cid(), (int) $c['id'], $amount, Auth::id(), $c['full_name']));
        $this->flash('success', 'کیف پول شارژ شد.');
        $this->redirect('/customers/' . $c['id']);
    }

    public function withdraw(array $p): void
    {
        $c = $this->find($p['id']);
        $amount = Validator::amount($this->input('amount'));
        if ($amount === null) {
            $this->flash('error', 'مبلغ برداشت معتبر نیست.');
            $this->redirect('/customers/' . $c['id']);
        }
        $err = DB::tx(fn () => CollectionService::withdraw($this->cid(), (int) $c['id'], $amount, Auth::id(), $c['full_name']));
        $err === null ? $this->flash('success', 'برداشت از کیف پول ثبت شد.') : $this->flash('error', $err);
        $this->redirect('/customers/' . $c['id']);
    }

    public function walletLock(array $p): void
    {
        $c = $this->find($p['id']);
        $new = (int) $c['wallet_locked'] === 1 ? 0 : 1;
        DB::exec('UPDATE customers SET wallet_locked = ? WHERE id = ? AND company_id = ?', [$new, $c['id'], $this->cid()]);
        Audit::log($new === 1 ? 'wallet.lock' : 'wallet.unlock', 'customer', (int) $c['id'], [], $this->cid());
        $this->flash('success', $new === 1 ? 'کیف پول قفل شد (برداشت غیرفعال).' : 'قفل کیف پول باز شد.');
        $this->redirect('/customers/' . $c['id']);
    }

    /** ستون‌های پروفایل از روی مشخصه (نام ستون‌ها فقط از ProfileSpecs می‌آید، نه از ورودی) */
    private function saveExtras(int $id, array $extra): void
    {
        $sets = [];
        $vals = [];
        foreach ($extra as $k => $v) {
            $sets[] = "$k = ?";
            $vals[] = $v;
        }
        $sets[] = 'updated_at = ?';
        $sets[] = 'updated_by = ?';
        DB::exec('UPDATE customers SET ' . implode(', ', $sets) . ' WHERE id = ? AND company_id = ?', [...$vals, date('Y-m-d H:i:s'), Auth::id(), $id, $this->cid()]);
    }

    private function find(int $id): array
    {
        $c = DB::one('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$id, $this->cid()]);
        return $c ?? $this->notFound();
    }

    /** @return array{0: list<string>, 1: array} */
    private function validated(?array $existing): array
    {
        $nc = $this->input('national_code');
        $name = $this->input('full_name');
        $mobile = $this->input('mobile');
        $limitRaw = $this->input('credit_limit', '0');
        $limit = preg_replace('/\D/', '', $limitRaw) === '0' || $limitRaw === '' ? 0 : Validator::amount($limitRaw);

        $errors = [];
        if ($existing === null) {
            if (!Validator::nationalCode($nc)) {
                $errors[] = 'کد ملی معتبر نیست.';
            } elseif (DB::scalar('SELECT id FROM customers WHERE company_id = ? AND national_code = ?', [$this->cid(), $nc])) {
                $errors[] = 'مشتری با این کد ملی قبلاً ثبت شده است.';
            }
        } else {
            $nc = $existing['national_code'];
        }
        if (mb_strlen($name) < 2) {
            $errors[] = 'نام و نام خانوادگی را وارد کنید.';
        }
        if (!Validator::mobile($mobile)) {
            $errors[] = 'شماره موبایل باید با 09 شروع شود و 11 رقم باشد.';
        }
        if ($limit === null) {
            $errors[] = 'سقف اعتبار معتبر نیست.';
        }
        [$ex, $extra] = Fields::collect(ProfileSpecs::customer(), $_POST);
        $errors = array_merge($errors, $ex);
        if (($extra['customer_type'] ?? 'real') === 'legal' && empty($extra['legal_name'])) {
            $errors[] = 'برای مشتری حقوقی، نام شرکت الزامی است.';
        }
        if (!empty($extra['emergency_mobile']) && $extra['emergency_mobile'] === $mobile) {
            $errors[] = 'موبایل فرد معرف نباید با موبایل خود مشتری یکسان باشد.';
        }
        return [$errors, [
            'national_code' => $nc, 'full_name' => $name, 'mobile' => $mobile,
            'credit_limit' => (int) $limit, 'extra' => $extra,
        ]];
    }
}
