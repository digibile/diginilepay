<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\Builder\BuilderTemplates;
use App\Services\Builder\KeepaCreditTemplate;
use App\Services\Builder\FormSchema;
use App\Services\Builder\PageBlocks;

/** قالب‌ساز: گالری قالب‌های آماده و قالب‌های ذخیره‌شده؛ ذخیره‌ی فرم/صفحه‌ی موجود به‌عنوان قالب. */
final class BuilderTemplateController extends Controller
{
    public function index(): void
    {
        $cid = $this->cid();
        $this->view('builder/templates', ['title' => 'مدیریت قالب‌ها', 'fb' => BuilderTemplates::builtin('form'), 'pb' => array_merge(BuilderTemplates::builtin('page'), KeepaCreditTemplate::builtin()), 'fs' => BuilderTemplates::saved($cid, 'form'), 'ps' => BuilderTemplates::saved($cid, 'page')], 'builder');
    }

    /** ساخت یک قالب قابل استفاده‌ی مجدد از قالب آماده یا قالب ذخیره‌شده. */
    public function create(): void
    {
        $cid = $this->cid();
        $ref = $this->input('template', '');
        $kind = str_starts_with($ref, 'form:') || $this->input('kind') === 'form' ? 'form' : 'page';
        if (str_starts_with($ref, 'form:')) {
            $ref = substr($ref, 5);
        }
        $name = mb_substr(trim($this->input('name')), 0, 120);
        $source = null;
        if ($kind === 'page' && $ref === 'b:keepa-credit') {
            $source = KeepaCreditTemplate::resolve();
        } else {
            $source = $ref !== '' ? BuilderTemplates::resolve($cid, $kind, $ref) : null;
        }
        if ($name === '' || !$source) {
            $this->fail('/builder-templates#new-template', [$name === '' ? 'نام قالب را وارد کنید.' : 'قالب پایه پیدا نشد.']);
        }
        if ((int) DB::scalar('SELECT COUNT(*) FROM builder_templates WHERE company_id = ?', [$cid]) >= 200) {
            $this->fail('/builder-templates#new-template', ['سقف ۲۰۰ قالب پر است؛ ابتدا قالب‌های بلااستفاده را حذف کنید.']);
        }
        $payload = $source[1];
        if ($kind === 'page') {
            $payload['blocks'] = PageBlocks::sanitize($payload['blocks'] ?? []);
        }
        $id = DB::insert('INSERT INTO builder_templates (company_id, kind, name, payload_json, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$cid, $kind, $name, json_encode($payload, JSON_UNESCAPED_UNICODE), Auth::id(), date('Y-m-d H:i:s')]);
        Audit::log('builder.template.create', 'builder_template', (int) $id, ['kind' => $kind, 'source' => $ref]);
        $this->flash('success', 'قالب جدید در کتابخانه‌ی قالب‌ها ذخیره شد.');
        $this->redirect('/builder-templates#templates');
    }

    public function save(): void
    {
        $cid = $this->cid();
        $kind = $this->input('kind') === 'page' ? 'page' : 'form';
        $id = (int) $this->input('id', '0');
        $name = mb_substr($this->input('name'), 0, 120);
        if ($name === '') {
            $this->fail('/builder-templates', ['نام قالب را بنویسید.']);
        }
        if ($kind === 'form') {
            $r = DB::one('SELECT title, schema_json, settings_json FROM builder_forms WHERE id = ? AND company_id = ?', [$id, $cid]) ?? $this->notFound();
            $payload = ['fields' => FormSchema::decode((string) $r['schema_json']), 'settings' => FormSchema::decodeSettings((string) $r['settings_json'])];
        } else {
            $r = DB::one('SELECT title, description, blocks_json FROM builder_pages WHERE id = ? AND company_id = ?', [$id, $cid]) ?? $this->notFound();
            $payload = ['description' => (string) $r['description'], 'blocks' => PageBlocks::decode((string) $r['blocks_json'])];
        }
        if ((int) DB::scalar('SELECT COUNT(*) FROM builder_templates WHERE company_id = ?', [$cid]) >= 200) {
            $this->fail('/builder-templates', ['سقف ۲۰۰ قالب پر است؛ قالب‌های بلااستفاده را حذف کنید.']);
        }
        $tid = DB::insert('INSERT INTO builder_templates (company_id, kind, name, payload_json, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$cid, $kind, $name, json_encode($payload, JSON_UNESCAPED_UNICODE), Auth::id(), date('Y-m-d H:i:s')]);
        Audit::log('builder.template.save', 'builder_template', (int) $tid, ['kind' => $kind]);
        $this->flash('success', 'قالب ذخیره شد.');
        $this->redirect('/builder-templates');
    }

    public function delete(array $p): void
    {
        $n = DB::exec('DELETE FROM builder_templates WHERE id = ? AND company_id = ?', [(int) $p['id'], $this->cid()]);
        if ($n === 0) {
            $this->notFound();
        }
        Audit::log('builder.template.delete', 'builder_template', (int) $p['id']);
        $this->flash('success', 'قالب حذف شد.');
        $this->redirect('/builder-templates');
    }
}
