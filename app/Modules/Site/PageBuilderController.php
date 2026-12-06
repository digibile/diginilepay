<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\Builder\BuilderTemplates;
use App\Services\Builder\KeepaCreditTemplate;
use App\Services\Builder\PageBlocks;

/** صفحه‌ساز: صفحه از بلوک‌های نوع‌دار ساخته می‌شود (بدون HTML خام)؛ پیش‌نمایش زنده، انتشار، کپی. */
final class PageBuilderController extends Controller
{
    public const STATUS = ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده'];

    public function index(): void
    {
        $cid = $this->cid();
        $rows = DB::all('SELECT id, slug, title, status, updated_at FROM builder_pages WHERE company_id = ? ORDER BY id DESC LIMIT 200', [$cid]);
        $this->view('builder/pages', ['title' => 'صفحه‌ساز', 'rows' => $rows, 'builtin' => array_merge(BuilderTemplates::builtin('page'), KeepaCreditTemplate::builtin()), 'saved' => BuilderTemplates::saved($cid, 'page')], 'builder');
    }

    public function create(): void
    {
        $cid = $this->cid();
        $ref = $this->input('template', '');
        $t = $ref === 'b:keepa-credit' ? KeepaCreditTemplate::resolve() : ($ref !== '' ? BuilderTemplates::resolve($cid, 'page', $ref) : null);
        if ($ref !== '' && !$t) {
            $this->fail('/pages', ['قالب یافت نشد.']);
        }
        $blocks = PageBlocks::sanitize($t[1]['blocks'] ?? []);
        $now = date('Y-m-d H:i:s');
        $id = DB::insert('INSERT INTO builder_pages (company_id, slug, title, status, description, blocks_json, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$cid, FormBuilderController::newSlug('builder_pages', 'page'), $t ? $t[0] : 'صفحه‌ی جدید', 'draft', mb_substr((string) ($t[1]['description'] ?? ''), 0, 300) ?: null, json_encode($blocks, JSON_UNESCAPED_UNICODE), Auth::id(), $now, $now]);
        Audit::log('builder.page.create', 'builder_page', (int) $id, ['template' => $ref]);
        $this->redirect('/pages/' . $id);
    }

    private function find(array $p): array
    {
        return DB::one('SELECT * FROM builder_pages WHERE id = ? AND company_id = ?', [(int) $p['id'], $this->cid()]) ?? $this->notFound();
    }

    public function edit(array $p): void
    {
        $pg = $this->find($p);
        $forms = DB::all("SELECT slug, title FROM builder_forms WHERE company_id = ? AND status = 'published' ORDER BY title LIMIT 200", [$this->cid()]);
        $this->view('builder/page-edit', ['title' => 'ویرایش صفحه', 'pg' => $pg, 'blocks' => PageBlocks::decode((string) $pg['blocks_json']), 'defs' => PageBlocks::defs(), 'forms' => $forms, 'pub' => rtrim((string) \App\Core\Env::get('APP_URL', ''), '/') . '/p/' . $pg['slug'], 'status' => self::STATUS], 'builder');
    }

    public function save(array $p): void
    {
        $pg = $this->find($p);
        $title = mb_substr($this->input('title'), 0, 150);
        $slug = strtolower($this->input('slug'));
        $status = isset(self::STATUS[$this->input('status')]) ? $this->input('status') : 'draft';
        $desc = mb_substr($this->input('description'), 0, 300);
        $err = [];
        try {
            $blocks = PageBlocks::parseClient($this->input('schema'));
        } catch (UserError $e) {
            $blocks = [];
            $err[] = $e->getMessage();
        }
        if ($title === '') {
            $err[] = 'عنوان صفحه را بنویسید.';
        }
        if (!preg_match('/^[a-z][a-z0-9-]{2,59}$/', $slug)) {
            $err[] = 'شناسه‌ی آدرس فقط حروف کوچک لاتین، رقم و خط تیره (حداقل ۳ نویسه، شروع با حرف) باشد.';
        } elseif (DB::scalar('SELECT 1 FROM builder_pages WHERE slug = ? AND id <> ?', [$slug, $pg['id']])) {
            $err[] = 'این شناسه‌ی آدرس قبلاً استفاده شده است.';
        }
        if ($status === 'published' && !$blocks) {
            $err[] = 'صفحه‌ی خالی منتشر نمی‌شود.';
        }
        if ($err) {
            $this->fail('/pages/' . (int) $pg['id'], $err);
        }
        DB::exec('UPDATE builder_pages SET title = ?, slug = ?, status = ?, description = ?, blocks_json = ?, updated_at = ? WHERE id = ? AND company_id = ?', [$title, $slug, $status, $desc !== '' ? $desc : null, json_encode($blocks, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s'), $pg['id'], $this->cid()]);
        Audit::log('builder.page.save', 'builder_page', (int) $pg['id'], ['status' => $status]);
        $this->flash('success', 'صفحه ذخیره شد.');
        $this->redirect('/pages/' . (int) $pg['id']);
    }

    public function preview(): void
    {
        try {
            $blocks = PageBlocks::parseClient($this->input('schema'));
        } catch (UserError) {
            $blocks = [];
        }
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<div class="pb-preview">' . PageBlocks::render($blocks, null, fn (string $k, array $b): string => PageBlocks::dataHtml($k, $b, $this->cid())) . '</div>';
        exit;
    }

    /** آپلود تصویر برای بلوک «تصویر»؛ خروجی JSON با آدرس. */
    public function image(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        try {
            if (empty($_FILES['image'])) {
                throw new UserError('فایلی انتخاب نشده است.');
            }
            $id = \App\Services\MediaService::store($this->cid(), 'page', random_int(1, 2000000000), $_FILES['image']);
            echo json_encode(['ok' => true, 'url' => '/media?id=' . $id]);
        } catch (UserError $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }

    public function duplicate(array $p): void
    {
        $pg = $this->find($p);
        $now = date('Y-m-d H:i:s');
        $id = DB::insert('INSERT INTO builder_pages (company_id, slug, title, status, description, blocks_json, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$this->cid(), FormBuilderController::newSlug('builder_pages', 'page'), mb_substr($pg['title'] . ' (کپی)', 0, 150), 'draft', $pg['description'], $pg['blocks_json'], Auth::id(), $now, $now]);
        Audit::log('builder.page.duplicate', 'builder_page', (int) $id, ['from' => $pg['id']]);
        $this->flash('success', 'نسخه‌ی کپی ساخته شد.');
        $this->redirect('/pages/' . $id);
    }

    public function delete(array $p): void
    {
        $pg = $this->find($p);
        DB::exec('DELETE FROM builder_pages WHERE id = ? AND company_id = ?', [$pg['id'], $this->cid()]);
        Audit::log('builder.page.delete', 'builder_page', (int) $pg['id']);
        $this->flash('success', 'صفحه حذف شد.');
        $this->redirect('/pages');
    }
}
