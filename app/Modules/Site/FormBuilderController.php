<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Csv;
use App\Core\Database as DB;
use App\Core\Paginator;
use App\Core\UserError;
use App\Services\Builder\BuilderTemplates;
use App\Services\Builder\FormSchema;

/** فرم‌ساز: ساخت/ویرایش/انتشار فرم، پیش‌نمایش زنده، مشاهده و خروجی پاسخ‌ها. همه‌ی کوئری‌ها محدود به شرکت جاری. */
final class FormBuilderController extends Controller
{
    public const STATUS = ['draft' => 'پیش‌نویس', 'published' => 'منتشرشده', 'closed' => 'بسته'];

    public function index(): void
    {
        $cid = $this->cid();
        $rows = DB::all('SELECT f.id, f.slug, f.title, f.status, f.updated_at, (SELECT COUNT(*) FROM builder_submissions s WHERE s.form_id = f.id AND s.company_id = f.company_id) AS n FROM builder_forms f WHERE f.company_id = ? ORDER BY f.id DESC LIMIT 200', [$cid]);
        $this->view('builder/forms', ['title' => 'فرم‌ساز', 'rows' => $rows, 'builtin' => BuilderTemplates::builtin('form'), 'saved' => BuilderTemplates::saved($cid, 'form')], 'builder');
    }

    public static function newSlug(string $table, string $prefix): string
    {
        do {
            $s = $prefix . '-' . bin2hex(random_bytes(3));
        } while (DB::scalar("SELECT 1 FROM $table WHERE slug = ?", [$s]));
        return $s;
    }

    public function create(): void
    {
        $cid = $this->cid();
        $ref = $this->input('template', '');
        $t = $ref !== '' ? BuilderTemplates::resolve($cid, 'form', $ref) : null;
        if ($ref !== '' && !$t) {
            $this->fail('/forms', ['قالب یافت نشد.']);
        }
        $title = $t ? $t[0] : 'فرم جدید';
        $fields = FormSchema::sanitize($t[1]['fields'] ?? []);
        $settings = FormSchema::settings($t[1]['settings'] ?? []);
        $now = date('Y-m-d H:i:s');
        $id = DB::insert('INSERT INTO builder_forms (company_id, slug, title, status, schema_json, settings_json, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$cid, self::newSlug('builder_forms', 'form'), $title, 'draft', json_encode($fields, JSON_UNESCAPED_UNICODE), json_encode($settings, JSON_UNESCAPED_UNICODE), Auth::id(), $now, $now]);
        Audit::log('builder.form.create', 'builder_form', (int) $id, ['template' => $ref]);
        $this->redirect('/forms/' . $id);
    }

    private function find(array $p): array
    {
        return DB::one('SELECT * FROM builder_forms WHERE id = ? AND company_id = ?', [(int) $p['id'], $this->cid()]) ?? $this->notFound();
    }

    public function edit(array $p): void
    {
        $f = $this->find($p);
        $pub = rtrim((string) \App\Core\Env::get('APP_URL', ''), '/') . '/f/' . $f['slug'];
        $this->view('builder/form-edit', ['title' => 'ویرایش فرم', 'f' => $f, 'fields' => FormSchema::decode((string) $f['schema_json']), 'settings' => FormSchema::decodeSettings((string) $f['settings_json']), 'defs' => FormSchema::defs(), 'pub' => $pub, 'status' => self::STATUS], 'builder');
    }

    public function save(array $p): void
    {
        $f = $this->find($p);
        $cid = $this->cid();
        $title = mb_substr($this->input('title'), 0, 150);
        $slug = strtolower($this->input('slug'));
        $status = isset(self::STATUS[$this->input('status')]) ? $this->input('status') : 'draft';
        $err = [];
        try {
            $fields = FormSchema::parseClient($this->input('schema'));
        } catch (UserError $e) {
            $fields = [];
            $err[] = $e->getMessage();
        }
        if ($title === '') {
            $err[] = 'عنوان فرم را بنویسید.';
        }
        if (!preg_match('/^[a-z][a-z0-9-]{2,59}$/', $slug)) {
            $err[] = 'شناسه‌ی آدرس فقط حروف کوچک لاتین، رقم و خط تیره (حداقل ۳ نویسه، شروع با حرف) باشد.';
        } elseif (DB::scalar('SELECT 1 FROM builder_forms WHERE slug = ? AND id <> ?', [$slug, $f['id']])) {
            $err[] = 'این شناسه‌ی آدرس قبلاً استفاده شده است.';
        }
        if ($status === 'published' && !array_filter($fields, static fn ($x) => FormSchema::TYPES[$x['type']][1])) {
            $err[] = 'برای انتشار حداقل یک فیلد ورودی لازم است.';
        }
        $settings = FormSchema::settings($_POST['settings'] ?? []);
        if ($settings['make_callback'] && !array_filter($fields, static fn ($x) => $x['type'] === 'mobile')) {
            $err[] = 'برای «ثبت در صف پیگیری تماس» یک فیلد موبایل لازم است.';
        }
        if ($settings['sms_reply'] && (!array_filter($fields, static fn ($x) => $x['type'] === 'mobile') || $settings['sms_text'] === '')) {
            $err[] = 'برای پیامک تأیید، فیلد موبایل و متن پیامک لازم است.';
        }
        if ($err) {
            $this->fail('/forms/' . (int) $f['id'], $err);
        }
        DB::exec('UPDATE builder_forms SET title = ?, slug = ?, status = ?, schema_json = ?, settings_json = ?, updated_at = ? WHERE id = ? AND company_id = ?', [$title, $slug, $status, json_encode($fields, JSON_UNESCAPED_UNICODE), json_encode($settings, JSON_UNESCAPED_UNICODE), date('Y-m-d H:i:s'), $f['id'], $cid]);
        Audit::log('builder.form.save', 'builder_form', (int) $f['id'], ['status' => $status]);
        $this->flash('success', 'فرم ذخیره شد.');
        $this->redirect('/forms/' . (int) $f['id']);
    }

    /** پیش‌نمایش زنده: همان رندرِ عمومی، بدون ذخیره. */
    public function preview(): void
    {
        try {
            $fields = FormSchema::parseClient($this->input('schema'));
        } catch (UserError) {
            $fields = [];
        }
        $settings = FormSchema::settings($_POST['settings'] ?? []);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store');
        echo '<div class="bf-form bf-preview">' . ($settings['intro'] !== '' ? '<p class="bf-intro">' . htmlspecialchars($settings['intro'], ENT_QUOTES, 'UTF-8') . '</p>' : '') . '<div class="bf-fields">' . FormSchema::render($fields, [], [], 'pv') . '</div><button class="btn btn--primary" type="button" disabled>' . htmlspecialchars($settings['submit_label'], ENT_QUOTES, 'UTF-8') . '</button></div>';
        exit;
    }

    public function duplicate(array $p): void
    {
        $f = $this->find($p);
        $now = date('Y-m-d H:i:s');
        $id = DB::insert('INSERT INTO builder_forms (company_id, slug, title, status, schema_json, settings_json, created_by, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [$this->cid(), self::newSlug('builder_forms', 'form'), mb_substr($f['title'] . ' (کپی)', 0, 150), 'draft', $f['schema_json'], $f['settings_json'], Auth::id(), $now, $now]);
        Audit::log('builder.form.duplicate', 'builder_form', (int) $id, ['from' => $f['id']]);
        $this->flash('success', 'نسخه‌ی کپی ساخته شد.');
        $this->redirect('/forms/' . $id);
    }

    public function delete(array $p): void
    {
        $f = $this->find($p);
        DB::tx(function () use ($f) {
            DB::exec('DELETE FROM builder_submissions WHERE form_id = ? AND company_id = ?', [$f['id'], $this->cid()]);
            DB::exec('DELETE FROM builder_forms WHERE id = ? AND company_id = ?', [$f['id'], $this->cid()]);
        });
        Audit::log('builder.form.delete', 'builder_form', (int) $f['id']);
        $this->flash('success', 'فرم و پاسخ‌هایش حذف شد.');
        $this->redirect('/forms');
    }

    public function submissions(array $p): void
    {
        $f = $this->find($p);
        $cid = $this->cid();
        $fields = array_values(array_filter(FormSchema::decode((string) $f['schema_json']), static fn ($x) => FormSchema::TYPES[$x['type']][1]));
        if (Csv::wanted($this->input('format'))) {
            $head = array_merge(['شماره', 'تاریخ'], array_map(static fn ($x) => (string) ($x['label'] ?? $x['text']), $fields));
            $gen = (function () use ($f, $cid, $fields) {
                $last = 0;
                while ($rows = DB::all('SELECT id, data_json, created_at FROM builder_submissions WHERE company_id = ? AND form_id = ? AND id > ? ORDER BY id LIMIT 500', [$cid, $f['id'], $last])) {
                    foreach ($rows as $r) {
                        $last = (int) $r['id'];
                        $map = [];
                        foreach ((array) (json_decode((string) $r['data_json'], true)['rows'] ?? []) as $x) {
                            $map[$x['k'] ?? ''] = (string) ($x['v'] ?? '');
                        }
                        yield array_merge([(string) $r['id'], \App\Core\Jalali::format((string) $r['created_at'], true)], array_map(static fn ($x) => $map[$x['id']] ?? '', $fields));
                    }
                }
            })();
            Audit::log('builder.form.export', 'builder_form', (int) $f['id']);
            Csv::send('form-' . $f['slug'] . '.csv', $head, $gen);
        }
        $pg = Paginator::make((int) DB::scalar('SELECT COUNT(*) FROM builder_submissions WHERE company_id = ? AND form_id = ?', [$cid, $f['id']]), (int) $this->input('page', '1'));
        $rows = DB::all('SELECT id, data_json, created_at, callback_id FROM builder_submissions WHERE company_id = ? AND form_id = ? ORDER BY id DESC LIMIT ? OFFSET ?', [$cid, $f['id'], $pg['per'], $pg['offset']]);
        $this->view('builder/form-submissions', ['title' => 'پاسخ‌های فرم', 'f' => $f, 'rows' => $rows, 'pg' => $pg], 'builder');
    }

    public function submission(array $p): void
    {
        $f = $this->find($p);
        $s = DB::one('SELECT * FROM builder_submissions WHERE id = ? AND form_id = ? AND company_id = ?', [(int) $p['sid'], $f['id'], $this->cid()]) ?? $this->notFound();
        $this->view('builder/form-submission', ['title' => 'پاسخ #' . (int) $s['id'], 'f' => $f, 's' => $s, 'answers' => json_decode((string) $s['data_json'], true)['rows'] ?? []], 'builder');
    }

    public function deleteSubmission(array $p): void
    {
        $f = $this->find($p);
        DB::exec('DELETE FROM builder_submissions WHERE id = ? AND form_id = ? AND company_id = ?', [(int) $p['sid'], $f['id'], $this->cid()]);
        Audit::log('builder.submission.delete', 'builder_form', (int) $f['id'], ['sid' => (int) $p['sid']]);
        $this->flash('success', 'پاسخ حذف شد.');
        $this->redirect('/forms/' . (int) $f['id'] . '/submissions');
    }
}
