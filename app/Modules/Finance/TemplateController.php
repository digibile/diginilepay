<?php
declare(strict_types=1);

namespace App\Modules\Finance;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\Accounting;

/** قالب‌های سند: ذخیره‌ی یک سند به‌عنوان قالب و ساخت سند موقتِ جدید از روی آن */
final class TemplateController extends Controller
{
    public function index(): void
    {
        $rows = DB::all(
            'SELECT t.id, t.title, t.description, t.created_at, (SELECT COUNT(*) FROM journal_template_lines l WHERE l.template_id = t.id) AS n, (SELECT COALESCE(SUM(l.debit), 0) FROM journal_template_lines l WHERE l.template_id = t.id) AS amount,
                    (SELECT COUNT(*) FROM recurring_entries r WHERE r.template_id = t.id) AS used
             FROM journal_templates t WHERE t.company_id = ? ORDER BY t.title',
            [$this->cid()]
        );
        $this->view('journal/templates', ['title' => 'قالب‌های سند', 'rows' => $rows], 'accounting');
    }

    /** ذخیره‌ی سند موجود به‌عنوان قالب */
    public function fromEntry(array $p): void
    {
        $e = DB::one('SELECT * FROM journal_entries WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]) ?? $this->notFound();
        $title = mb_substr($this->input('title'), 0, 150);
        if (mb_strlen($title) < 3) {
            $this->fail('/journal/' . $e['id'], ['عنوان قالب را بنویسید (حداقل ۳ نویسه).']);
        }
        $lines = DB::all('SELECT account_id, debit, credit, description, detail_id, cost_center_id FROM journal_lines WHERE entry_id = ? ORDER BY id', [$e['id']]);
        if (!$lines) {
            $this->fail('/journal/' . $e['id'], ['سند ردیفی برای ذخیره ندارد.']);
        }
        $id = DB::tx(function () use ($title, $e, $lines) {
            $id = DB::insert('INSERT INTO journal_templates (company_id, title, description, created_by, created_at) VALUES (?, ?, ?, ?, ?)', [$this->cid(), $title, mb_substr((string) $e['description'], 0, 250), Auth::id(), date('Y-m-d H:i:s')]);
            foreach ($lines as $l) {
                DB::exec('INSERT INTO journal_template_lines (template_id, account_id, debit, credit, description, detail_id, cost_center_id) VALUES (?, ?, ?, ?, ?, ?, ?)', [$id, $l['account_id'], $l['debit'], $l['credit'], $l['description'], $l['detail_id'], $l['cost_center_id']]);
            }
            Audit::log('journal.template.create', 'journal_template', $id, ['from_entry' => (int) $e['id']]);
            return $id;
        });
        $this->flash('success', 'قالب «' . $title . '» ذخیره شد.');
        $this->redirect('/doc-templates');
    }

    /** ساخت سند موقت از قالب (تاریخ امروز) و رفتن به ویرایش */
    public function use(array $p): void
    {
        $t = $this->find($p['id']);
        try {
            $id = DB::tx(function () use ($t) {
                $id = Accounting::saveManual($this->cid(), null, date('Y-m-d'), $t['title'], null, \App\Services\RecurringService::templateLines((int) $t['id']), 'draft', Auth::id());
                Audit::log('journal.from_template', 'journal_entry', $id, ['template_id' => (int) $t['id']]);
                return $id;
            });
        } catch (UserError $x) {
            $this->fail('/doc-templates', [$x->getMessage()]);
        }
        $this->flash('success', 'سند موقت از روی قالب ساخته شد؛ مبالغ را بررسی و قطعی کنید.');
        $this->redirect('/journal/' . $id . '/edit');
    }

    public function rename(array $p): void
    {
        $t = $this->find($p['id']);
        $title = mb_substr($this->input('title'), 0, 150);
        if (mb_strlen($title) < 3) {
            $this->fail('/doc-templates', ['عنوان قالب را بنویسید (حداقل ۳ نویسه).']);
        }
        DB::exec('UPDATE journal_templates SET title = ? WHERE id = ? AND company_id = ?', [$title, $t['id'], $this->cid()]);
        Audit::log('journal.template.update', 'journal_template', (int) $t['id'], ['changes' => ['title' => [$t['title'], $title]]]);
        $this->flash('success', 'عنوان قالب ذخیره شد.');
        $this->redirect('/doc-templates');
    }

    public function delete(array $p): void
    {
        $t = $this->find($p['id']);
        if ((int) DB::scalar('SELECT COUNT(*) FROM recurring_entries WHERE template_id = ?', [$t['id']]) > 0) {
            $this->fail('/doc-templates', ['این قالب در یک سند دوره‌ای استفاده شده است؛ ابتدا آن را حذف کنید.']);
        }
        DB::tx(function () use ($t) {
            DB::exec('DELETE FROM journal_template_lines WHERE template_id = ?', [$t['id']]);
            DB::exec('DELETE FROM journal_templates WHERE id = ? AND company_id = ?', [$t['id'], $this->cid()]);
            Audit::log('journal.template.delete', 'journal_template', (int) $t['id']);
        });
        $this->flash('success', 'قالب حذف شد.');
        $this->redirect('/doc-templates');
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM journal_templates WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }
}
