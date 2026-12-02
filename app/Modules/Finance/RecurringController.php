<?php
declare(strict_types=1);

namespace App\Modules\Finance;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Jalali;
use App\Services\RecurringService;

final class RecurringController extends Controller
{
    public function index(): void
    {
        $this->view('journal/recurring', [
            'title' => 'اسناد دوره‌ای',
            'rows' => DB::all('SELECT r.*, t.title AS template_title FROM recurring_entries r JOIN journal_templates t ON t.id = r.template_id WHERE r.company_id = ? ORDER BY r.status, r.next_date', [$this->cid()]),
            'templates' => DB::all('SELECT id, title FROM journal_templates WHERE company_id = ? ORDER BY title', [$this->cid()]),
            'row' => null,
        ], 'accounting');
    }

    public function edit(array $p): void
    {
        $r = $this->find($p['id']);
        $this->view('journal/recurring', [
            'title' => 'ویرایش سند دوره‌ای',
            'rows' => [], 'templates' => DB::all('SELECT id, title FROM journal_templates WHERE company_id = ? ORDER BY title', [$this->cid()]), 'row' => $r,
        ], 'accounting');
    }

    public function store(): void
    {
        [$errors, $d] = $this->validated();
        if ($errors) {
            $this->fail('/recurring', $errors);
        }
        $id = DB::insert('INSERT INTO recurring_entries (company_id, title, template_id, period_kind, next_date, end_date, runs, status, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, ?, ?, ?)', [$this->cid(), $d['title'], $d['template_id'], $d['period'], $d['start'], $d['end'], 'active', Auth::id(), date('Y-m-d H:i:s')]);
        Audit::log('recurring.create', 'recurring', $id, ['title' => $d['title']]);
        $this->flash('success', 'سند دوره‌ای ثبت شد.');
        $this->redirect('/recurring');
    }

    public function update(array $p): void
    {
        $r = $this->find($p['id']);
        [$errors, $d] = $this->validated();
        if ($errors) {
            $this->fail('/recurring/' . $r['id'] . '/edit', $errors);
        }
        DB::exec("UPDATE recurring_entries SET title = ?, template_id = ?, period_kind = ?, next_date = ?, end_date = ?, status = CASE WHEN status = 'finished' THEN 'active' ELSE status END WHERE id = ? AND company_id = ?", [$d['title'], $d['template_id'], $d['period'], $d['start'], $d['end'], $r['id'], $this->cid()]);
        Audit::log('recurring.update', 'recurring', (int) $r['id'], ['changes' => \App\Core\Audit::diff($r, ['title' => $d['title'], 'template_id' => $d['template_id'], 'period_kind' => $d['period'], 'next_date' => $d['start'], 'end_date' => $d['end']], ['title', 'template_id', 'period_kind', 'next_date', 'end_date'])]);
        $this->flash('success', 'تغییرات ذخیره شد.');
        $this->redirect('/recurring');
    }

    public function run(): void
    {
        $res = RecurringService::runDue($this->cid(), date('Y-m-d'), Auth::id());
        foreach ($res['errors'] as $e) {
            $this->flash('error', $e);
        }
        $this->flash($res['created'] > 0 ? 'success' : 'info', $res['created'] > 0 ? $res['created'] . ' سند موقت ساخته شد؛ در «اسناد حسابداری» بررسی و قطعی کنید.' : 'سند سررسیدشده‌ای وجود ندارد.');
        $this->redirect('/recurring');
    }

    public function toggle(array $p): void
    {
        $r = $this->find($p['id']);
        $to = $r['status'] === 'active' ? 'paused' : 'active';
        DB::exec('UPDATE recurring_entries SET status = ? WHERE id = ? AND company_id = ?', [$to, $r['id'], $this->cid()]);
        Audit::log('recurring.' . ($to === 'paused' ? 'pause' : 'resume'), 'recurring', (int) $r['id']);
        $this->redirect('/recurring');
    }

    public function delete(array $p): void
    {
        $r = $this->find($p['id']);
        DB::exec('DELETE FROM recurring_entries WHERE id = ? AND company_id = ?', [$r['id'], $this->cid()]);
        Audit::log('recurring.delete', 'recurring', (int) $r['id'], ['title' => $r['title']]);
        $this->flash('success', 'سند دوره‌ای حذف شد (اسناد ساخته‌شده‌ی قبلی باقی می‌مانند).');
        $this->redirect('/recurring');
    }

    /** @return array{0: list<string>, 1: array<string,mixed>} */
    private function validated(): array
    {
        $errors = [];
        $title = mb_substr($this->input('title'), 0, 150);
        if (mb_strlen($title) < 3) {
            $errors[] = 'عنوان را بنویسید (حداقل ۳ نویسه).';
        }
        $tpl = (int) $this->input('template_id', '0');
        if (!DB::scalar('SELECT 1 FROM journal_templates WHERE id = ? AND company_id = ?', [$tpl, $this->cid()])) {
            $errors[] = 'قالب سند را انتخاب کنید.';
        }
        $period = $this->input('period_kind');
        if (!isset(RecurringService::PERIODS[$period])) {
            $errors[] = 'دوره‌ی تکرار معتبر نیست.';
        }
        $start = Jalali::parse($this->input('next_date'));
        if ($start === null) {
            $errors[] = 'تاریخ اولین سند باید شمسی و به‌صورت 1405/08/10 باشد.';
        }
        $endIn = $this->input('end_date');
        $end = $endIn === '' ? null : Jalali::parse($endIn);
        if ($endIn !== '' && $end === null) {
            $errors[] = 'تاریخ پایان معتبر نیست.';
        }
        if ($start !== null && $end !== null && $end < $start) {
            $errors[] = 'تاریخ پایان نباید قبل از تاریخ شروع باشد.';
        }
        return [$errors, ['title' => $title, 'template_id' => $tpl, 'period' => $period, 'start' => $start, 'end' => $end]];
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM recurring_entries WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }
}
