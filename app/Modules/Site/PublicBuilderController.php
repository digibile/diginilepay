<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Captcha;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Env;
use App\Core\HttpException;
use App\Core\View;
use App\Services\Builder\FormSchema;
use App\Services\Builder\PageBlocks;
use App\Services\NotificationService;
use App\Services\SiteService;

/** نمایش عمومی فرم‌ها و صفحه‌های منتشرشده‌ی شرکت سایت عمومی، و ثبت پاسخ (کپچا، تله‌ی ربات، سقف نرخ). */
final class PublicBuilderController extends Controller
{
    private const HOURLY_LIMIT = 10;

    private function company(): array
    {
        return SiteService::company() ?? throw new HttpException(404);
    }

    private function form(string $slug): array
    {
        $co = $this->company();
        $f = DB::one("SELECT * FROM builder_forms WHERE slug = ? AND company_id = ? AND status IN ('published', 'closed')", [$slug, $co['id']]);
        return $f ?? throw new HttpException(404);
    }

    private function render(string $view, string $title, array $data, array $meta, string $css = 'form-public'): void
    {
        $company = SiteService::company();
        header('Cache-Control: no-store');
        View::render($view, ['title' => $title, 'meta' => $meta + ['css' => ['form-public'], 'js' => ['form-public']], 'company' => $company] + $data + SiteService::layout($company), $css, 'site');
    }

    /** HTML فرم (تگ form + فیلدها + کپچا) برای نمایش مستقل یا جاسازی در صفحه. */
    public static function formHtml(array $f, array $values = [], array $errors = [], string $notice = ''): string
    {
        $fields = FormSchema::decode((string) $f['schema_json']);
        $st = FormSchema::decodeSettings((string) $f['settings_json']);
        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        if ($f['status'] === 'closed') {
            return '<div class="notice notice--warning">دریافت پاسخ برای این فرم بسته شده است.</div>';
        }
        ob_start();
        View::partial('captcha', ['scope' => 'form']);
        $captcha = (string) ob_get_clean();
        return '<form class="bf-form card form" method="post" action="/f/' . $e((string) $f['slug']) . '" data-bform novalidate>' . csrf_field()
            . ($notice !== '' ? '<div class="notice notice--danger" role="alert">' . $e($notice) . '</div>' : '')
            . ($st['intro'] !== '' ? '<p class="bf-intro">' . $e($st['intro']) . '</p>' : '')
            . '<div class="bf-fields">' . FormSchema::render($fields, $values, $errors, 'bf' . (int) $f['id']) . '</div>'
            . '<div class="hp" aria-hidden="true"><label for="bf_hp">وب‌سایت</label><input id="bf_hp" name="website" tabindex="-1" autocomplete="off"></div>'
            . $captcha . '<button class="btn btn--primary btn--lg" type="submit">' . $e($st['submit_label']) . '</button></form>';
    }

    public function show(array $p): void
    {
        $f = $this->form((string) $p['slug']);
        $st = FormSchema::decodeSettings((string) $f['settings_json']);
        $done = $this->input('done') === '1';
        $this->render('builder/public-form', (string) $f['title'], ['f' => $f, 'html' => $done ? '' : self::formHtml($f), 'done' => $done ? $st['success_message'] : ''], ['canonical' => '/f/' . $f['slug'], 'noindex' => true, 'description' => (string) $f['title']]);
    }

    public function submit(array $p): void
    {
        $f = $this->form((string) $p['slug']);
        $slug = (string) $f['slug'];
        if ($f['status'] !== 'published') {
            $this->redirect('/f/' . $slug);
        }
        if ($this->input('website') !== '') {
            $this->redirect('/f/' . $slug . '?done=1');   // ربات: موفقیتِ ظاهری، بدون ثبت
        }
        $fields = FormSchema::decode((string) $f['schema_json']);
        $st = FormSchema::decodeSettings((string) $f['settings_json']);
        [$errors, $values, $rows] = FormSchema::validate($fields, $_POST);
        $show = function (string $notice) use ($f, $values, $errors, $slug): never {
            http_response_code(422);
            $this->render('builder/public-form', (string) $f['title'], ['f' => $f, 'html' => self::formHtml($f, $values, $errors, $notice), 'done' => ''], ['canonical' => '/f/' . $slug, 'noindex' => true]);
            exit;
        };
        if (!Captcha::verify('form', $this->input('captcha'))) {
            $show('کد امنیتی اشتباه یا منقضی است؛ کد جدید را وارد کنید.');
        }
        if ($errors) {
            $show('لطفاً خطاهای مشخص‌شده را برطرف کنید.');
        }
        $ipHash = substr(hash_hmac('sha256', (string) ($_SERVER['REMOTE_ADDR'] ?? ''), (string) (Env::get('APP_KEY') ?: 'bform')), 0, 32);
        if ((int) DB::scalar('SELECT COUNT(*) FROM builder_submissions WHERE form_id = ? AND ip_hash = ? AND created_at >= ?', [$f['id'], $ipHash, date('Y-m-d H:i:s', time() - 3600)]) >= self::HOURLY_LIMIT) {
            $show('تعداد ارسال‌ها از این شبکه زیاد است؛ بعداً دوباره تلاش کنید.');
        }
        $json = (string) json_encode(['rows' => $rows], JSON_UNESCAPED_UNICODE);
        if (strlen($json) > 30000) {
            $show('حجم پاسخ بیش از حد است.');
        }
        $cid = (int) $f['company_id'];
        $now = date('Y-m-d H:i:s');
        $sid = (int) DB::insert('INSERT INTO builder_submissions (company_id, form_id, data_json, ip_hash, created_at) VALUES (?, ?, ?, ?, ?)', [$cid, $f['id'], $json, $ipHash, $now]);
        $mobile = '';
        foreach ($fields as $x) {
            if ($x['type'] === 'mobile' && ($values[$x['id']] ?? '') !== '') {
                $mobile = (string) $values[$x['id']];
                break;
            }
        }
        $customer = null;
        if ($mobile !== '') {
            $m = DB::all('SELECT id FROM customers WHERE company_id = ? AND mobile = ? LIMIT 2', [$cid, $mobile]);
            $customer = count($m) === 1 ? (int) $m[0]['id'] : null;
        }
        try {
            if ($st['make_callback'] && $mobile !== '') {
                $cb = DB::insert('INSERT INTO callbacks (company_id, call_id, customer_id, phone, reason, assignee_id, due_at, status, created_by, created_at) VALUES (?, NULL, ?, ?, ?, NULL, ?, ?, NULL, ?)', [$cid, $customer, $mobile, mb_substr('پاسخ فرم «' . $f['title'] . '» (پاسخ ' . $sid . ')', 0, 500), date('Y-m-d H:i:s', time() + (int) $st['callback_hours'] * 3600), 'open', $now]);
                DB::exec('UPDATE builder_submissions SET callback_id = ? WHERE id = ?', [$cb, $sid]);
            }
            if ($st['sms_reply'] && $mobile !== '' && $st['sms_text'] !== '') {
                NotificationService::enqueue($cid, $customer, $mobile, 'manual', ['body' => $st['sms_text']], 'bform:' . $sid);
            }
        } catch (\Throwable) {
            // خطای اقدام‌های جانبی نباید ثبت پاسخ را خراب کند
        }
        Audit::log('builder.submission.create', 'builder_form', (int) $f['id'], ['sid' => $sid], $cid);
        $this->redirect('/f/' . $slug . '?done=1');
    }

    public function page(array $p): void
    {
        $co = $this->company();
        $pg = DB::one("SELECT * FROM builder_pages WHERE slug = ? AND company_id = ? AND status = 'published'", [(string) $p['slug'], $co['id']]) ?? throw new HttpException(404);
        $blocks = PageBlocks::decode((string) $pg['blocks_json']);
        $html = PageBlocks::render($blocks, function (string $slug) use ($co): string {
            $f = DB::one("SELECT * FROM builder_forms WHERE slug = ? AND company_id = ? AND status IN ('published', 'closed')", [$slug, $co['id']]);
            return $f ? self::formHtml($f) : '';
        }, static fn (string $k, array $b): string => PageBlocks::dataHtml($k, $b, (int) $co['id']));
        $this->render('builder/public-page', (string) $pg['title'], ['html' => $html], ['canonical' => '/p/' . $pg['slug'], 'description' => (string) ($pg['description'] ?? $pg['title']), 'css' => ['form-public', 'page-blocks']], 'page-blocks');
    }
}
