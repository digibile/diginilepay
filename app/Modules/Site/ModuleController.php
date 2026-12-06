<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Core\ListFilter;
use App\Core\Paginator;
use App\Services\ModuleDefs;

/** ماژول‌های مدیریتی دیجی‌پی (تعریف‌محور): فهرست، ایجاد، ویرایش، تغییر وضعیت، حذف و CSV. */
final class ModuleController extends Controller
{
    private function def(string $slug): array
    {
        return ModuleDefs::get($slug) ?? throw new HttpException(404);
    }

    private function manage(): void
    {
        if (!Auth::can('dp.manage')) {
            throw new HttpException(403);
        }
    }

    private function row(array $def, mixed $id): array
    {
        $r = DB::one(ModuleDefs::selectSql($def) . ' WHERE t.id = ? AND t.company_id = ?', [(int) $id, $this->cid()]);
        return $r ?? throw new HttpException(404);
    }

    public function index(array $p): void
    {
        $slug = (string) $p['slug'];
        $def = $this->def($slug);
        $lf = (new ListFilter($_GET, 't.company_id = ?', [$this->cid()]))->text('q', $def['search']);
        if (empty($def['nostatus'])) {
            $lf->enum('status', 't.status', array_keys($def['status']));
        }
        $lf->sort(['id' => 't.id'], 'id', 't.id');
        $from = ModuleDefs::selectSql($def);
        $listFields = array_values(array_filter($def['fields'], static fn ($f) => empty($f['nolist'])));
        if ($lf->isCsv()) {
            Audit::log('report.export', 'report', null, ['name' => 'dp-' . $slug]);
            $rows = DB::all($from . " WHERE {$lf->where} ORDER BY {$lf->order}", $lf->params);
            Csv::send('dp-' . $slug . '.csv', [...array_column($listFields, 'l'), 'وضعیت'],
                array_map(fn ($r) => [...array_map(static fn ($f) => ModuleDefs::display($f, $r), $listFields), $def['status'][$r['status'] ?? ''] ?? ''], $rows));
        }
        $total = (int) DB::scalar('SELECT COUNT(*) FROM ' . $def['table'] . ' t' . (str_contains($from, 'LEFT JOIN customers') ? ' LEFT JOIN customers c ON c.id = t.customer_id' : '') . (str_contains($from, 'LEFT JOIN dp_warehouses') ? ' LEFT JOIN dp_warehouses w ON w.id = t.warehouse_id' : '') . " WHERE {$lf->where}", $lf->params);
        $pg = Paginator::make($total, (int) $this->input('page', '1'));
        $rows = DB::all($from . " WHERE {$lf->where} ORDER BY {$lf->order} LIMIT ? OFFSET ?", [...$lf->params, $pg['per'], $pg['offset']]);
        $extra = [];
        if ($slug === 'erp-stock') {
            $extra['stock'] = DB::all("SELECT w.name AS wh, m.item_name, SUM(CASE WHEN m.kind = 'in' THEN m.qty ELSE -m.qty END) AS qty, MAX(m.unit) AS unit
                FROM dp_stock_moves m JOIN dp_warehouses w ON w.id = m.warehouse_id WHERE m.company_id = ? GROUP BY w.name, m.item_name ORDER BY w.name, m.item_name LIMIT 100", [$this->cid()]);
        }
        $this->view('dp/mod-index', ['title' => $def['title'], 'slug' => $slug, 'def' => $def, 'rows' => $rows, 'pg' => $pg, 'lf' => $lf, 'listFields' => $listFields,
            'canManage' => Auth::can('dp.manage'), 'extra' => $extra], 'dp');
    }

    public function create(array $p): void
    {
        $this->manage();
        $def = $this->def((string) $p['slug']);
        $this->view('dp/mod-form', ['title' => $def['one'] . ' جدید', 'slug' => (string) $p['slug'], 'def' => $def, 'rec' => null, 'whs' => $this->warehouses()], 'dp');
    }

    public function store(array $p): void
    {
        $this->manage();
        $slug = (string) $p['slug'];
        $def = $this->def($slug);
        $cache = [];
        [$d, $errs] = ModuleDefs::clean($def, fn (string $k) => (string) ($_POST[$k] ?? ''), $this->cid(), $cache);
        if ($errs) {
            $this->fail('/m/' . $slug . '/create', $errs);
        }
        try {
            $id = ModuleDefs::insertRow($def, $this->cid(), $d, Auth::id());
        } catch (\PDOException $e) {
            $this->fail('/m/' . $slug . '/create', [$this->dupMessage($e)]);
        }
        Audit::log('dp.' . $slug . '.create', 'dp_' . $slug, $id, $d);
        $this->flash('success', $def['one'] . ' ثبت شد.');
        $this->redirect('/m/' . $slug);
    }

    public function edit(array $p): void
    {
        $this->manage();
        $slug = (string) $p['slug'];
        $def = $this->def($slug);
        $rec = $this->row($def, $p['id']);
        $this->view('dp/mod-form', ['title' => 'ویرایش ' . $def['one'], 'slug' => $slug, 'def' => $def, 'rec' => $rec, 'whs' => $this->warehouses()], 'dp');
    }

    public function update(array $p): void
    {
        $this->manage();
        $slug = (string) $p['slug'];
        $def = $this->def($slug);
        $rec = $this->row($def, $p['id']);
        $back = '/m/' . $slug . '/' . (int) $rec['id'] . '/edit';
        $cache = [];
        [$d, $errs] = ModuleDefs::clean($def, fn (string $k) => (string) ($_POST[$k] ?? ''), $this->cid(), $cache);
        if ($errs) {
            $this->fail($back, $errs);
        }
        $sets = implode(', ', array_map(static fn ($c) => "$c = ?", array_keys($d)));
        try {
            DB::exec("UPDATE {$def['table']} SET $sets, updated_at = ? WHERE id = ? AND company_id = ?", [...array_values($d), date('Y-m-d H:i:s'), (int) $rec['id'], $this->cid()]);
        } catch (\PDOException $e) {
            $this->fail($back, [$this->dupMessage($e)]);
        }
        Audit::log('dp.' . $slug . '.update', 'dp_' . $slug, (int) $rec['id'], ['changes' => Audit::diff($rec, $d, array_keys($d))]);
        $this->flash('success', 'تغییرات ذخیره شد.');
        $this->redirect('/m/' . $slug);
    }

    public function status(array $p): void
    {
        $this->manage();
        $slug = (string) $p['slug'];
        $def = $this->def($slug);
        $rec = $this->row($def, $p['id']);
        $to = $this->input('to');
        if (!isset($def['flow'][$rec['status'] ?? ''][$to])) {
            $this->flash('error', 'این تغییر وضعیت مجاز نیست.');
            $this->redirect('/m/' . $slug);
        }
        DB::exec("UPDATE {$def['table']} SET status = ?, updated_at = ? WHERE id = ? AND company_id = ?", [$to, date('Y-m-d H:i:s'), (int) $rec['id'], $this->cid()]);
        if (in_array('reviewed_by', array_keys($rec), true)) {
            DB::exec("UPDATE {$def['table']} SET reviewed_by = ?, reviewed_at = ? WHERE id = ? AND company_id = ?", [Auth::id(), date('Y-m-d H:i:s'), (int) $rec['id'], $this->cid()]);
        }
        Audit::log('dp.' . $slug . '.status', 'dp_' . $slug, (int) $rec['id'], ['from' => $rec['status'], 'to' => $to]);
        $this->flash('success', 'وضعیت به «' . $def['status'][$to] . '» تغییر کرد.');
        $this->redirect('/m/' . $slug);
    }

    public function delete(array $p): void
    {
        $this->manage();
        $slug = (string) $p['slug'];
        $def = $this->def($slug);
        $rec = $this->row($def, $p['id']);
        if (!in_array($rec['status'] ?? 'posted', $def['deletable'], true)) {
            $this->flash('error', 'این مورد در وضعیت فعلی قابل حذف نیست؛ وضعیت را تغییر دهید.');
            $this->redirect('/m/' . $slug);
        }
        try {
            DB::exec("DELETE FROM {$def['table']} WHERE id = ? AND company_id = ?", [(int) $rec['id'], $this->cid()]);
        } catch (\PDOException) {
            $this->flash('error', 'به‌دلیل وابستگی (مثلاً حرکت انبار) حذف نشد؛ آن را غیرفعال کنید.');
            $this->redirect('/m/' . $slug);
        }
        Audit::log('dp.' . $slug . '.delete', 'dp_' . $slug, (int) $rec['id'], []);
        $this->flash('success', 'حذف شد.');
        $this->redirect('/m/' . $slug);
    }

    private function warehouses(): array
    {
        return DB::all("SELECT code, name FROM dp_warehouses WHERE company_id = ? AND status = 'active' ORDER BY name", [$this->cid()]);
    }

    private function dupMessage(\PDOException $e): string
    {
        return str_contains(strtolower($e->getMessage()), 'unique') || str_contains($e->getMessage(), 'Duplicate') ? 'مقدار تکراری است (شماره/کد/کلید قبلاً ثبت شده).' : 'ثبت انجام نشد.';
    }
}
