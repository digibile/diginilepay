<?php
declare(strict_types=1);

namespace App\Modules\Finance;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\Accounting;

final class FiscalYearController extends Controller
{
    public function index(): void
    {
        Accounting::fiscalYearFor($this->cid(), date('Y-m-d'), false);
        $rows = DB::all(
            "SELECT f.*, (SELECT COUNT(*) FROM journal_entries e WHERE e.fiscal_year_id = f.id AND e.status = 'final') AS finals,
                    (SELECT COUNT(*) FROM journal_entries e WHERE e.fiscal_year_id = f.id AND e.status = 'draft') AS drafts,
                    (SELECT full_name FROM users u WHERE u.id = f.closed_by) AS closer,
                    (SELECT e.id FROM journal_entries e WHERE e.company_id = f.company_id AND e.source_type = 'closing' AND e.source_id = f.id AND e.reversed_by IS NULL) AS closing_id
             FROM fiscal_years f WHERE f.company_id = ? ORDER BY f.start_date DESC",
            [$this->cid()]
        );
        $this->view('fiscal/index', ['title' => 'سال‌های مالی', 'rows' => $rows, 'lock' => Accounting::lockedUntil($this->cid())], 'accounting');
    }

    /** ایجاد سال مالی بعد از آخرین سال */
    public function store(): void
    {
        $last = (string) DB::scalar('SELECT MAX(end_date) FROM fiscal_years WHERE company_id = ?', [$this->cid()]);
        $fy = Accounting::fiscalYearFor($this->cid(), date('Y-m-d', strtotime($last . ' +1 day')), false);
        Audit::log('fiscal.create', 'fiscal_year', (int) $fy['id'], ['title' => $fy['title']]);
        $this->flash('success', '«' . $fy['title'] . '» ایجاد شد.');
        $this->redirect('/fiscal-years');
    }

    /** تنظیم یا برداشتن قفل دوره (تاریخ خالی = برداشتن قفل) */
    public function lock(): void
    {
        $raw = trim($this->input('locked_until'));
        if ($raw === '') {
            DB::exec('DELETE FROM accounting_locks WHERE company_id = ?', [$this->cid()]);
            Audit::log('accounting.unlock', 'company', $this->cid(), []);
            $this->flash('success', 'قفل دوره برداشته شد.');
            $this->redirect('/fiscal-years');
        }
        $date = \App\Core\Jalali::parse($raw);
        if ($date === null) {
            $this->fail('/fiscal-years', ['تاریخ قفل باید شمسی و به‌صورت 1405/06/31 باشد.']);
        }
        if ($date > date('Y-m-d')) {
            $this->fail('/fiscal-years', ['تاریخ قفل نمی‌تواند در آینده باشد.']);
        }
        $note = mb_substr($this->input('note'), 0, 200);
        DB::exec('DELETE FROM accounting_locks WHERE company_id = ?', [$this->cid()]);
        DB::exec('INSERT INTO accounting_locks (company_id, locked_until, note, updated_by, updated_at) VALUES (?, ?, ?, ?, ?)', [$this->cid(), $date, $note !== '' ? $note : null, Auth::id(), date('Y-m-d H:i:s')]);
        Audit::log('accounting.lock', 'company', $this->cid(), ['until' => $date]);
        $this->flash('success', 'دوره تا ' . \App\Core\Jalali::format($date) . ' قفل شد.');
        $this->redirect('/fiscal-years');
    }

    /** شماره‌گذاری مجدد اسناد یک سال مالی باز (فقط آخرین سال دارای سند): پیوسته و به ترتیب تاریخ و شناسه */
    public function renumber(array $p): void
    {
        $fy = $this->find($p['id']);
        $err = null;
        if ($fy['status'] !== 'open') {
            $err = 'سال مالی بسته است.';
        } elseif ((int) DB::scalar('SELECT COUNT(*) FROM journal_entries WHERE company_id = ? AND fiscal_year_id IN (SELECT id FROM fiscal_years WHERE company_id = ? AND start_date > ?)', [$this->cid(), $this->cid(), $fy['start_date']]) > 0) {
            $err = 'سال‌های مالی بعدی سند دارند؛ شماره‌گذاری مجدد فقط برای آخرین سال دارای سند ممکن است.';
        } elseif (($lock = Accounting::lockedUntil($this->cid())) !== null && $lock >= $fy['start_date']) {
            $err = 'قفل دوره در این سال فعال است؛ ابتدا قفل را بردارید.';
        }
        if ($err) {
            $this->fail('/fiscal-years', [$err]);
        }
        $changed = 0;
        DB::tx(function () use ($fy, &$changed) {
            $base = (int) DB::scalar('SELECT COALESCE(MAX(entry_no), 0) FROM journal_entries WHERE company_id = ? AND fiscal_year_id <> ?', [$this->cid(), $fy['id']]);
            $rows = DB::all('SELECT id, entry_no FROM journal_entries WHERE company_id = ? AND fiscal_year_id = ? ORDER BY entry_date, id', [$this->cid(), $fy['id']]);
            foreach ($rows as $r) {
                DB::exec('UPDATE journal_entries SET entry_no = ? WHERE id = ?', [-(int) $r['id'], $r['id']]);
            }
            $map = [];
            foreach ($rows as $i => $r) {
                $new = $base + $i + 1;
                DB::exec('UPDATE journal_entries SET entry_no = ? WHERE id = ?', [$new, $r['id']]);
                $map[(int) $r['entry_no']] = $new;
                $changed += (int) $r['entry_no'] !== $new ? 1 : 0;
            }
            // متن «ابطال سند شماره N» در شرح اسنادِ همین سال با شماره‌ی جدید هماهنگ می‌شود
            foreach (DB::all("SELECT id, description FROM journal_entries WHERE company_id = ? AND fiscal_year_id = ? AND description LIKE 'ابطال سند%'", [$this->cid(), $fy['id']]) as $e) {
                $d = preg_replace_callback('/(ابطال سند شماره |ابطال سند اختتامیه \(شماره )(\d+)/u', static fn ($m) => $m[1] . ($map[(int) $m[2]] ?? $m[2]), $e['description']);
                if ($d !== $e['description']) {
                    DB::exec('UPDATE journal_entries SET description = ? WHERE id = ?', [$d, $e['id']]);
                }
            }
            Audit::log('fiscal.renumber', 'fiscal_year', (int) $fy['id'], ['entries' => count($rows), 'changed' => $changed]);
        });
        $this->flash('success', 'اسناد «' . $fy['title'] . '» شماره‌گذاری مجدد شد (' . number_format($changed) . ' سند تغییر شماره داد).');
        $this->redirect('/fiscal-years');
    }

    public function close(array $p): void
    {
        $fy = $this->find($p['id']);
        $drafts = (int) DB::scalar("SELECT COUNT(*) FROM journal_entries WHERE fiscal_year_id = ? AND status = 'draft'", [$fy['id']]);
        if ($fy['status'] !== 'open') {
            $this->flash('error', 'این سال مالی قبلاً بسته شده است.');
        } elseif ($drafts > 0) {
            $this->flash('error', 'تا زمانی که ' . number_format($drafts) . ' سند موقت در این سال مالی وجود دارد بستن آن ممکن نیست؛ آن‌ها را قطعی یا حذف کنید.');
        } else {
            DB::exec("UPDATE fiscal_years SET status = 'closed', closed_by = ?, closed_at = ? WHERE id = ? AND company_id = ? AND status = 'open'", [Auth::id(), date('Y-m-d H:i:s'), $fy['id'], $this->cid()]);
            Audit::log('fiscal.close', 'fiscal_year', (int) $fy['id'], ['title' => $fy['title']]);
            $this->flash('success', '«' . $fy['title'] . '» بسته شد.');
        }
        $this->redirect('/fiscal-years');
    }

    public function closing(array $p): void
    {
        $fy = $this->find($p['id']);
        try {
            $id = DB::tx(function () use ($fy) {
                $id = Accounting::closeYear($this->cid(), (int) $fy['id'], Auth::id());
                Audit::log('fiscal.closing', 'fiscal_year', (int) $fy['id'], ['entry' => $id]);
                return $id;
            });
            $this->flash('success', 'سند اختتامیه صادر شد.');
            $this->redirect('/journal/' . $id);
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/fiscal-years');
    }

    public function undoClosing(array $p): void
    {
        $fy = $this->find($p['id']);
        try {
            DB::tx(function () use ($fy) {
                $id = Accounting::undoClosing($this->cid(), (int) $fy['id'], Auth::id());
                Audit::log('fiscal.closing_undo', 'fiscal_year', (int) $fy['id'], ['entry' => $id]);
            });
            $this->flash('success', 'سند اختتامیه ابطال شد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/fiscal-years');
    }

    public function reopen(array $p): void
    {
        $fy = $this->find($p['id']);
        if ($fy['status'] === 'closed') {
            DB::exec("UPDATE fiscal_years SET status = 'open', closed_by = NULL, closed_at = NULL WHERE id = ? AND company_id = ?", [$fy['id'], $this->cid()]);
            Audit::log('fiscal.reopen', 'fiscal_year', (int) $fy['id'], ['title' => $fy['title']]);
            $this->flash('success', '«' . $fy['title'] . '» بازگشایی شد.');
        }
        $this->redirect('/fiscal-years');
    }

    private function find(int $id): array
    {
        return DB::one('SELECT * FROM fiscal_years WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }
}
