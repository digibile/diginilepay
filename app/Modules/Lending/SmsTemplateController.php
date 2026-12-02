<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\NotificationService as N;
use App\Services\Sms\SmsProviderRegistry;
use App\Services\SmsTemplateService as T;

/** ویرایش قالب پیامک‌های خودکار (فقط جاینگهدارهای مجاز هر قالب). */
final class SmsTemplateController extends Controller
{
    private const LABELS = ['inst_due' => 'یادآوری سررسید قسط', 'inst_overdue' => 'اخطار قسط معوق', 'payment_ok' => 'تأیید پرداخت', 'loan_active' => 'فعال‌سازی تسهیلات', 'ticket_reply' => 'پاسخ به تیکت مشتری'];

    private const CATS = ['یادآوری و وصول' => ['inst_due', 'inst_overdue'], 'پرداخت' => ['payment_ok'], 'تسهیلات' => ['loan_active'], 'پشتیبانی' => ['ticket_reply']];

    /** فهرست قالب‌ها (با فیلتر: جستجو، نوع، سامانه‌ی پیامک) و جزئیات یک قالب (?code=) یا فرم قالب جدید (?new=1). */
    public function form(): void
    {
        $cid = $this->cid();
        T::load($cid);
        $custom = [];
        foreach (DB::all('SELECT code, body FROM sms_templates WHERE company_id = ?', [$cid]) as $r) {
            $custom[$r['code']] = $r['body'];
        }
        $meta = [];
        foreach (DB::all('SELECT code, title, provider, pattern_code, var_map FROM sms_templates WHERE company_id = ? AND is_custom = 1 ORDER BY updated_at DESC', [$cid]) as $r) {
            $meta[$r['code']] = $r;
        }
        $rows = [];
        foreach (self::LABELS as $code => $label) {
            $body = $custom[$code] ?? N::TEMPLATES[$code];
            $ph = array_values(array_unique(array_merge(N::placeholders($code), ['company'])));
            $rows[$code] = ['label' => $label, 'body' => $body, 'custom' => isset($custom[$code]), 'mine' => false, 'provider' => '', 'ph' => $ph, 'preview' => self::preview($body)];
        }
        foreach ($meta as $code => $m) {
            $b = (string) ($custom[$code] ?? '');
            $rows[$code] = ['label' => (string) ($m['title'] ?: $code), 'body' => $b, 'custom' => true, 'mine' => true, 'provider' => (string) $m['provider'], 'pattern' => (string) $m['pattern_code'], 'map' => T::decodeMap($m['var_map']), 'ph' => [], 'preview' => self::preview(T::resolve($b, T::decodeMap($m['var_map'])))];
        }
        // فیلترها
        $q = trim((string) ($_GET['q'] ?? ''));
        $scope = (string) ($_GET['scope'] ?? '');
        $prov = (string) ($_GET['provider'] ?? '');
        $cats = [];
        $mineCodes = [];
        foreach (self::CATS as $cat => $codes) {
            $cats[$cat] = array_values(array_filter($codes, static fn ($c) => isset($rows[$c])));
        }
        foreach ($rows as $code => $r) {
            if ($r['mine']) {
                $mineCodes[] = $code;
            }
        }
        $cats['قالب‌های من'] = $mineCodes;
        $visible = [];
        foreach ($rows as $code => $r) {
            if ($q !== '' && mb_stripos($r['label'] . ' ' . $r['body'], $q) === false) {
                continue;
            }
            if ($scope === 'system' && $r['mine']) {
                continue;
            }
            if ($scope === 'mine' && !$r['mine']) {
                continue;
            }
            if ($scope === 'edited' && !$r['custom']) {
                continue;
            }
            if ($prov !== '' && ($r['provider'] ?? '') !== $prov) {
                continue;
            }
            $visible[$code] = true;
        }
        $sel = (string) ($_GET['code'] ?? '');
        $sel = isset($rows[$sel]) ? $sel : (string) array_key_first($rows);
        $vars = [];
        foreach (SmsProviderRegistry::selectable() as $c => $_) {
            $vars[$c] = SmsProviderRegistry::variables($c);
        }
        $this->view('sms-templates/form', ['title' => 'قالب‌های پیامک', 'rows' => $rows, 'cats' => $cats, 'visible' => $visible, 'filters' => ['q' => $q, 'scope' => $scope, 'provider' => $prov], 'providers' => SmsProviderRegistry::selectable(), 'pvars' => $vars, 'sel' => $sel, 'sample' => T::samples(), 'otp' => ['sms_otp_template' => \App\Services\Integrations::get('sms_otp_template', $cid), 'sms_otp_template_login' => \App\Services\Integrations::get('sms_otp_template_login', $cid), 'sms_otp_template_reset' => \App\Services\Integrations::get('sms_otp_template_reset', $cid), 'sms_otp_template_register' => \App\Services\Integrations::get('sms_otp_template_register', $cid), 'sms_otp_var' => \App\Services\Integrations::get('sms_otp_var', $cid)], 'customVars' => DB::all('SELECT id, var_key, label, value FROM sms_variables WHERE company_id = ? ORDER BY id', [$cid]), 'smsOn' => N::driver($cid) !== null], 'sms-templates');
    }

    /** ارسال آزمایشی متن ذخیره‌شده‌ی قالب (با داده‌ی نمونه) به یک شماره. */
    public function test(): void
    {
        T::load($this->cid());
        $code = $this->input('code');
        if (!isset(self::LABELS[$code]) && !$this->isMine($code)) {
            $this->notFound();
        }
        $mobile = \App\Core\Fields::mobile($this->input('mobile'));
        $back = '/sms-templates?code=' . $code;
        if ($mobile === '') {
            $this->fail($back, ['شمارهٔ موبایل معتبر وارد کنید (مثال: 09121234567).']);
        }
        $d = N::driver($this->cid());
        if (!$d) {
            $this->fail($back, ['سرویس پیامک فعال نیست؛ از «تنظیمات ارتباطات» فعال کنید.']);
        }
        $row = DB::one('SELECT body, var_map FROM sms_templates WHERE company_id = ? AND code = ?', [$this->cid(), $code]);
        $body = (string) ($row['body'] ?? (N::TEMPLATES[$code] ?? ''));
        if ($row && $row['var_map']) {
            $body = T::resolve($body, T::decodeMap($row['var_map']));
        }
        try {
            $r = $d->send($mobile, '[آزمایشی] ' . self::preview($body));
        } catch (\Throwable) {
            $r = ['ok' => false, 'ref' => '', 'error' => 'خطای ارتباط'];
        }
        Audit::log('sms_template.test', 'sms_template', null, ['code' => $code, 'ok' => $r['ok']]);
        $r['ok'] ? $this->flash('success', 'پیامک آزمایشی ارسال شد.') : $this->flash('error', 'ارسال ناموفق: ' . $r['error']);
        $this->redirect($back);
    }

    private static function preview(string $body): string
    {
        foreach (T::samples() as $k => $v) {
            $body = str_replace('{' . $k . '}', $v, $body);
        }
        return $body;
    }

    /** پترن‌های کد تأیید (ورود، بازیابی رمز، ثبت‌نام/پورتال) + نام متغیر کد */
    public function saveOtp(): void
    {
        $cid = $this->cid();
        $vals = [];
        $err = [];
        foreach (['sms_otp_template' => 'پترن عمومی', 'sms_otp_template_login' => 'پترن ورود', 'sms_otp_template_reset' => 'پترن بازیابی رمز', 'sms_otp_template_register' => 'پترن ثبت‌نام'] as $k => $l) {
            $v = trim(\App\Core\Fields::digits($this->input($k)));
            if ($v !== '' && !preg_match('/^[0-9A-Za-z_\-]{1,60}$/', $v)) {
                $err[] = $l . ': فقط حروف انگلیسی، عدد، - و _ (حداکثر ۶۰ نویسه).';
            }
            $vals[$k] = $v;
        }
        $var = trim($this->input('sms_otp_var'));
        if ($var !== '' && !preg_match('/^[0-9A-Za-z_]{1,30}$/', $var)) {
            $err[] = 'نام متغیر کد: فقط حروف انگلیسی، عدد و _.';
        }
        $vals['sms_otp_var'] = $var !== '' ? $var : 'code';
        if ($err) {
            $this->fail('/sms-templates#otp', $err);
        }
        \App\Services\Integrations::save($cid, $vals, (int) Auth::id());
        Audit::log('sms_template.otp', 'company', $cid, []);
        $this->flash('success', 'پترن‌های کد تأیید ذخیره شد. با «ارسال کد آزمایشی» در تنظیمات پیامک بررسی کنید.');
        $this->redirect('/sms-templates#otp');
    }

    /** افزودن متغیر دلخواه (مقدار ثابت) */
    public function addVar(): void
    {
        $cid = $this->cid();
        $key = strtolower(trim($this->input('var_key')));
        $label = mb_substr(trim($this->input('var_label')), 0, 40);
        $value = mb_substr(trim($this->input('var_value')), 0, 120);
        if ($e = T::checkNew($cid, $key, $label, $value)) {
            $this->fail('/sms-templates?new=1', $e);
        }
        DB::exec('INSERT INTO sms_variables (company_id, var_key, label, value, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?)', [$cid, $key, $label, $value, Auth::id(), date('Y-m-d H:i:s')]);
        Audit::log('sms_variable.create', 'company', $cid, ['key' => $key]);
        $this->flash('success', 'متغیر {' . $key . '} ساخته شد و در فهرست متغیرهای قالب است.');
        $this->redirect('/sms-templates?new=1');
    }

    public function deleteVar(array $p): void
    {
        $cid = $this->cid();
        $r = DB::one('SELECT var_key FROM sms_variables WHERE id = ? AND company_id = ?', [(int) $p['id'], $cid]) ?? $this->notFound();
        $used = DB::scalar("SELECT COUNT(*) FROM sms_templates WHERE company_id = ? AND is_custom = 1 AND (body LIKE ? OR var_map LIKE ?)", [$cid, '%{' . $r['var_key'] . '}%', '%"' . $r['var_key'] . '"%']);
        if ((int) $used > 0) {
            $this->fail('/sms-templates?new=1', ['این متغیر در ' . (int) $used . ' قالب استفاده شده است؛ ابتدا از آن قالب‌ها حذفش کنید.']);
        }
        DB::exec('DELETE FROM sms_variables WHERE id = ? AND company_id = ?', [(int) $p['id'], $cid]);
        Audit::log('sms_variable.delete', 'company', $cid, ['key' => $r['var_key']]);
        $this->flash('success', 'متغیر حذف شد.');
        $this->redirect('/sms-templates?new=1');
    }

    private function isMine(string $code): bool
    {
        return str_starts_with($code, 'c_') && (bool) DB::scalar('SELECT 1 FROM sms_templates WHERE company_id = ? AND code = ? AND is_custom = 1', [$this->cid(), $code]);
    }

    /** ساخت قالب سفارشی: سامانه‌ی پیامک اجباری است و متغیرها از همان سامانه می‌آید. */
    public function create(): void
    {
        T::load($this->cid());
        $title = mb_substr(trim($this->input('title')), 0, 80);
        $provider = $this->input('provider');
        $body = trim(preg_replace('/\s+/u', ' ', $this->input('body')) ?? '');
        $errors = [];
        if (mb_strlen($title) < 2) {
            $errors[] = 'عنوان قالب را بنویسید.';
        }
        if (!isset(SmsProviderRegistry::selectable()[$provider])) {
            $errors[] = 'سامانه‌ی پیامک را انتخاب کنید.';
        }
        $mm = T::readMap($_POST, $provider);
        $errors = array_merge($errors, $mm['errors']);
        if (mb_strlen($body) < 10 || mb_strlen($body) > 300) {
            $errors[] = 'متن قالب باید بین 10 تا 300 نویسه باشد.';
        }
        if (!$errors) {
            $errors = T::validate($provider, $body, $mm['map']);
        }
        $pattern = mb_substr(trim($this->input('pattern_code')), 0, 60);
        if ($pattern !== '' && !preg_match('/^[A-Za-z0-9_\-\x{0600}-\x{06FF}]+$/u', $pattern)) {
            $errors[] = 'کد الگو فقط حروف، عدد، - و _ می‌پذیرد.';
        }
        if ((int) DB::scalar('SELECT COUNT(*) FROM sms_templates WHERE company_id = ? AND is_custom = 1', [$this->cid()]) >= 50) {
            $errors[] = 'حداکثر ۵۰ قالب سفارشی مجاز است.';
        }
        if ($errors) {
            $this->fail('/sms-templates?new=1', $errors);
        }
        $code = 'c_' . bin2hex(random_bytes(6));
        DB::exec('INSERT INTO sms_templates (company_id, code, body, updated_by, updated_at, title, is_custom, provider, pattern_code, var_map) VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?, ?)',
            [$this->cid(), $code, $body, Auth::id(), date('Y-m-d H:i:s'), $title, $provider, $pattern !== '' ? $pattern : null, json_encode($mm['map'], JSON_UNESCAPED_UNICODE)]);
        Audit::log('sms_template.create', 'sms_template', null, ['code' => $code, 'provider' => $provider]);
        $this->flash('success', 'قالب ساخته شد؛ در کمپین پیامک می‌توانید آن را انتخاب کنید.');
        $this->redirect('/sms-templates?code=' . $code);
    }

    public function save(): void
    {
        T::load($this->cid());
        $code = $this->input('code');
        $mine = $this->isMine($code);
        if (!isset(self::LABELS[$code]) && !$mine) {
            $this->notFound();
        }
        if ($mine && $this->input('reset') === '1') {
            DB::exec('DELETE FROM sms_templates WHERE company_id = ? AND code = ? AND is_custom = 1', [$this->cid(), $code]);
            Audit::log('sms_template.delete', 'sms_template', null, ['code' => $code]);
            $this->flash('success', 'قالب حذف شد.');
            $this->redirect('/sms-templates');
        }
        if ($this->input('reset') === '1') {
            DB::exec('DELETE FROM sms_templates WHERE company_id = ? AND code = ?', [$this->cid(), $code]);
            Audit::log('sms_template.reset', 'sms_template', null, ['code' => $code]);
            $this->flash('success', 'قالب به حالت پیش‌فرض برگشت.');
            $this->redirect('/sms-templates?code=' . $code);
        }
        $body = trim(preg_replace('/\s+/u', ' ', $this->input('body')) ?? '');
        $errors = [];
        if (mb_strlen($body) < 10 || mb_strlen($body) > 300) {
            $errors[] = 'متن قالب باید بین 10 تا 300 نویسه باشد.';
        }
        $provider = null;
        $pattern = null;
        $mapJson = null;
        $title = null;
        if ($mine) {
            $provider = $this->input('provider');
            $mm = T::readMap($_POST, $provider);
            $errors = array_merge($errors, $mm['errors'], $errors ? [] : T::validate($provider, $body, $mm['map']));
            $pattern = mb_substr(trim($this->input('pattern_code')), 0, 60) ?: null;
            $mapJson = json_encode($mm['map'], JSON_UNESCAPED_UNICODE);
            $title = mb_substr(trim($this->input('title')), 0, 80) ?: (string) DB::scalar('SELECT title FROM sms_templates WHERE company_id = ? AND code = ?', [$this->cid(), $code]);
        } else {
            $allowed = array_merge(N::placeholders($code), ['company']);
            preg_match_all('/\{([^}]*)\}/', $body, $m);
            if ($bad = array_diff($m[1], $allowed)) {
                $errors[] = 'جاینگهدار نامعتبر: {' . implode('} {', $bad) . '} — مجاز: {' . implode('} {', $allowed) . '}';
            }
            if ($code !== 'loan_active' && $code !== 'payment_ok' && !in_array('amount', $m[1], true)) {
                $errors[] = 'قالب باید حتماً شامل {amount} باشد.'; // اخطارها مبلغ را شفاف می‌گویند
            }
        }
        if ($errors) {
            $this->fail('/sms-templates?code=' . $code, $errors);
        }
        DB::exec('DELETE FROM sms_templates WHERE company_id = ? AND code = ?', [$this->cid(), $code]);
        DB::exec('INSERT INTO sms_templates (company_id, code, body, updated_by, updated_at, title, is_custom, provider, pattern_code, var_map) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [$this->cid(), $code, $body, Auth::id(), date('Y-m-d H:i:s'), $title, $mine ? 1 : 0, $provider, $pattern, $mapJson]);
        Audit::log('sms_template.update', 'sms_template', null, ['code' => $code]);
        $this->flash('success', 'قالب ذخیره شد.');
        $this->redirect('/sms-templates?code=' . $code);
    }
}
