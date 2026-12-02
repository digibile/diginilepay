<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Validator;

final class PlanController extends Controller
{
    public function index(): void
    {
        $rows = DB::all('SELECT * FROM loan_plans WHERE company_id = ? ORDER BY is_active DESC, id DESC', [$this->cid()]);
        $this->view('plans/index', ['title' => 'طرح‌های تسهیلاتی', 'rows' => $rows], 'plans');
    }

    public function create(): void
    {
        $this->view('plans/form', ['title' => 'طرح جدید', 'plan' => null], 'plans');
    }

    public function store(): void
    {
        [$errors, $d] = $this->validated();
        if ($errors) {
            $this->fail('/plans/create', $errors);
        }
        $id = DB::insert(
            'INSERT INTO loan_plans (company_id, name, months, annual_rate_percent, fee_percent, late_fee_daily_percent, min_amount, max_amount, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$this->cid(), $d['name'], $d['months'], (string) $d['rate'], (string) $d['fee'], (string) $d['late'], $d['min'], $d['max'], $d['active']]
        );
        $this->saveTerms($id, $d['terms']);
        Audit::log('plan.create', 'loan_plan', $id, $d);
        $this->flash('success', 'طرح ثبت شد.');
        $this->redirect('/plans');
    }

    public function status(array $p): void
    {
        $plan = $this->find($p['id']);
        try {
            \App\Services\StatusService::change($this->cid(), 'plan', (int) $plan['id'], $this->input('to_status'), $this->input('reason'), ['active', 'disabled']);
            $this->flash('success', 'وضعیت طرح تغییر کرد.');
        } catch (\App\Core\UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/plans/' . $plan['id'] . '/edit');
    }

    public function edit(array $p): void
    {
        $plan = $this->find($p['id']);
        $this->view('plans/form', [
            'title' => 'ویرایش طرح', 'plan' => $plan, 'history' => \App\Services\StatusService::history($this->cid(), 'plan', (int) $plan['id']),
            'events' => Audit::events($this->cid(), 'loan_plan', (int) $plan['id']),
        ], 'plans');
    }

    /** طرح‌هایی که تسهیلات روی آن‌ها ثبت شده، با تغییر شرایط تأثیری روی تسهیلات قبلی نمی‌گذارند (شرایط در تسهیلات snapshot می‌شود) */
    public function update(array $p): void
    {
        $plan = $this->find($p['id']);
        [$errors, $d] = $this->validated();
        if ($errors) {
            $this->fail('/plans/' . $plan['id'] . '/edit', $errors);
        }
        DB::exec(
            'UPDATE loan_plans SET name = ?, months = ?, annual_rate_percent = ?, fee_percent = ?, late_fee_daily_percent = ?, min_amount = ?, max_amount = ?
             WHERE id = ? AND company_id = ?',
            [$d['name'], $d['months'], (string) $d['rate'], (string) $d['fee'], (string) $d['late'], $d['min'], $d['max'], $plan['id'], $this->cid()]
        );
        $this->saveTerms((int) $plan['id'], $d['terms']);
        $keys = ['name', 'months', 'annual_rate_percent', 'fee_percent', 'late_fee_daily_percent', 'min_amount', 'max_amount', ...array_keys($d['terms'])];
        Audit::log('plan.update', 'loan_plan', (int) $plan['id'], ['changes' => Audit::diff($plan, ['name' => $d['name'], 'months' => $d['months'], 'annual_rate_percent' => $d['rate'], 'fee_percent' => $d['fee'], 'late_fee_daily_percent' => $d['late'], 'min_amount' => $d['min'], 'max_amount' => $d['max']] + $d['terms'], $keys)]);
        $this->flash('success', 'طرح ذخیره شد.');
        $this->redirect('/plans');
    }

    /** ستون‌های «شرایط طرح» (نام ستون‌ها فقط از validated می‌آید) */
    private function saveTerms(int $id, array $terms): void
    {
        $sets = implode(', ', array_map(static fn ($k) => "$k = ?", array_keys($terms)));
        DB::exec("UPDATE loan_plans SET $sets WHERE id = ? AND company_id = ?", [...array_values($terms), $id, $this->cid()]);
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM loan_plans WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }

    /** @return array{0: list<string>, 1: array} */
    private function validated(): array
    {
        $name = $this->input('name');
        $months = (int) $this->input('months', '0');
        $rate = Validator::percent($this->input('annual_rate_percent', ''));
        $fee = Validator::percent($this->input('fee_percent', '0'));
        $late = Validator::percent($this->input('late_fee_daily_percent', '0'));
        $min = Validator::amount($this->input('min_amount'));
        $max = Validator::amount($this->input('max_amount'));

        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors[] = 'نام طرح را وارد کنید.';
        }
        if ($months < 1 || $months > 60) {
            $errors[] = 'تعداد اقساط باید بین 1 تا 60 باشد.';
        }
        if ($rate === null) {
            $errors[] = 'نرخ سود سالانه باید بین 0 تا 100 درصد باشد.';
        }
        if ($fee === null) {
            $errors[] = 'کارمزد باید بین 0 تا 100 درصد باشد.';
        }
        if ($late === null || $late > 5) {
            $errors[] = 'جریمه تأخیر روزانه باید بین 0 تا 5 درصد باشد.';
        }
        if ($min === null || $max === null || $min > $max) {
            $errors[] = 'حداقل و حداکثر مبلغ معتبر نیست.';
        }
        $early = Validator::percent($this->input('early_daily_percent', '0'));
        $ins = Validator::percent($this->input('life_insurance_percent', '0'));
        $share = Validator::percent($this->input('counterparty_share_percent', '0'));
        $mode = array_key_exists($this->input('months_mode'), \App\Services\PlanRules::MODES) ? $this->input('months_mode') : 'fixed';
        $mmax = (int) $this->input('months_max', '0');
        $mlist = \App\Services\PlanRules::parseList($this->input('months_list'));
        $minIncomeRaw = $this->input('applicant_min_income');
        $minIncome = trim($minIncomeRaw) === '' ? 0 : Validator::amount($minIncomeRaw);
        $gap = (int) $this->input('min_gap_days', '0');
        if ($early === null || $early > 5) {
            $errors[] = 'ضریب زودکرد روزانه باید بین 0 تا 5 درصد باشد.';
        }
        if ($ins === null || $share === null) {
            $errors[] = 'درصد بیمه و سهم طرف حساب باید بین 0 تا 100 باشد.';
        }
        if ($mode === 'max' && ($mmax < 1 || $mmax > 60)) {
            $errors[] = 'برای حالت «حداکثر تا» تعداد ماه را بین 1 تا 60 وارد کنید.';
        }
        if ($mode === 'list' && !$mlist) {
            $errors[] = 'برای حالت «ماه‌های مجاز» حداقل یک ماه (مثلاً 6، 12، 18) وارد کنید.';
        }
        if ($minIncome === null) {
            $errors[] = 'حداقل درآمد متقاضی معتبر نیست.';
        }
        if ($gap < 0 || $gap > 365) {
            $errors[] = 'حداقل فاصله بین اقساط باید بین 0 تا 365 روز باشد.';
        }
        $text = static fn (string $v) => mb_substr(trim($v), 0, 2000);
        return [$errors, [
            'terms' => [
                'interest_method' => $this->input('interest_method') === 'annual' ? 'annual' : 'monthly',
                'early_daily_percent' => (string) ($early ?? 0.0), 'min_gap_days' => $gap, 'life_insurance_percent' => (string) ($ins ?? 0.0),
                'months_mode' => $mode, 'months_max' => $mode === 'max' ? $mmax : 0, 'months_list' => $mode === 'list' ? implode(',', $mlist) : '',
                'required_docs' => $text($this->input('required_docs')), 'agent_docs' => $text($this->input('agent_docs')),
                'counterparty_share_percent' => (string) ($share ?? 0.0), 'applicant_min_income' => $minIncome ?? 0, 'applicant_notes' => $text($this->input('applicant_notes')),
                'remind_sms' => $this->input('remind_sms') === '1' ? 1 : 0, 'show_overdue' => $this->input('show_overdue') === '1' ? 1 : 0,
            ],
            'name' => $name, 'months' => $months, 'rate' => $rate ?? 0.0, 'fee' => $fee ?? 0.0, 'late' => $late ?? 0.0,
            'min' => $min ?? 0, 'max' => $max ?? 0, 'active' => $this->input('is_active') === '1' ? 1 : 0,
        ]];
    }
}
