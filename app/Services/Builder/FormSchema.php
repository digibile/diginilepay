<?php
declare(strict_types=1);

namespace App\Services\Builder;

use App\Core\Fields;
use App\Core\Jalali;
use App\Core\Validator;

/** مدل فرم‌ساز: تعریف نوع فیلدها، پاک‌سازی طرح (whitelist)، اعتبارسنجی سمت سرور، منطق شرطی و رندر. */
final class FormSchema
{
    public const MAX_FIELDS = 60;
    public const MAX_JSON = 60000;

    /** نوع => [برچسب، ورودی؟، پیش‌فرض‌ها] */
    public const TYPES = [
        'text' => ['متن کوتاه', true], 'textarea' => ['متن بلند', true], 'number' => ['عدد', true], 'amount' => ['مبلغ (ریال)', true],
        'mobile' => ['موبایل', true], 'national_code' => ['کد ملی', true], 'email' => ['ایمیل', true], 'date' => ['تاریخ شمسی', true],
        'url' => ['آدرس وب', true], 'phone' => ['تلفن ثابت', true], 'postal_code' => ['کد پستی', true], 'iban' => ['شماره شبا', true], 'time' => ['ساعت', true], 'rating' => ['امتیاز ۱ تا ۵', true],
        'select' => ['لیست کشویی', true], 'radio' => ['گزینه‌ی یکتا', true], 'checkbox' => ['چندگزینه‌ای', true], 'consent' => ['تأیید و موافقت', true],
        'heading' => ['عنوان', false], 'paragraph' => ['توضیح', false], 'divider' => ['جداکننده', false], 'step' => ['مرحله‌ی جدید', false],
    ];
    public const GROUPS = ['text' => ['متن', ['text', 'textarea', 'email', 'url']], 'num' => ['عدد و هویت', ['number', 'amount', 'mobile', 'phone', 'national_code', 'postal_code', 'iban']],
        'choice' => ['انتخاب و تأیید', ['select', 'radio', 'checkbox', 'rating', 'consent']], 'time' => ['تاریخ و ساعت', ['date', 'time']], 'layout' => ['ساختار و چیدمان', ['heading', 'paragraph', 'divider', 'step']]];
    public const OPS = ['eq' => 'برابر باشد با', 'neq' => 'برابر نباشد با', 'filled' => 'پر شده باشد'];
    private const WITH_OPTIONS = ['select', 'radio', 'checkbox'];

    /** برای ویرایشگر (JS): تعریف ویژگی‌های هر نوع. */
    public static function defs(): array
    {
        $common = [['k' => 'label', 'l' => 'برچسب', 't' => 'text'], ['k' => 'help', 'l' => 'راهنما', 't' => 'text'], ['k' => 'required', 'l' => 'اجباری', 't' => 'bool'], ['k' => 'width', 'l' => 'عرض', 't' => 'select', 'c' => ['full' => 'کامل', 'half' => 'نصف', 'third' => 'یک‌سوم']]];
        $defs = [];
        foreach (self::TYPES as $t => [$label, $input]) {
            $props = match (true) {
                $t === 'heading' => [['k' => 'text', 'l' => 'عنوان', 't' => 'text']],
                $t === 'paragraph' => [['k' => 'text', 'l' => 'متن', 't' => 'textarea']],
                $t === 'divider' => [],
                $t === 'step' => [['k' => 'text', 'l' => 'عنوان مرحله', 't' => 'text']],
                $t === 'consent' => [['k' => 'text', 'l' => 'متن موافقت', 't' => 'textarea'], ['k' => 'required', 'l' => 'اجباری', 't' => 'bool']],
                default => $common,
            };
            if (in_array($t, ['text', 'textarea', 'email', 'mobile', 'national_code', 'amount', 'number', 'url', 'phone', 'postal_code', 'iban'], true)) {
                $props[] = ['k' => 'placeholder', 'l' => 'متن راهنمای داخل کادر', 't' => 'text'];
            }
            if (in_array($t, ['text', 'textarea'], true)) {
                $props[] = ['k' => 'max', 'l' => 'حداکثر نویسه', 't' => 'number'];
                $props[] = ['k' => 'min', 'l' => 'حداقل نویسه', 't' => 'number'];
            }
            if (in_array($t, ['number', 'amount'], true)) {
                $props[] = ['k' => 'min', 'l' => 'حداقل مقدار', 't' => 'number'];
                $props[] = ['k' => 'max', 'l' => 'حداکثر مقدار', 't' => 'number'];
            }
            if (in_array($t, self::WITH_OPTIONS, true)) {
                $props[] = ['k' => 'options', 'l' => 'گزینه‌ها (هر خط یکی)', 't' => 'lines'];
            }
            if (in_array($t, ['text', 'textarea', 'number', 'amount', 'select', 'radio', 'url', 'time', 'rating'], true)) {
                $props[] = ['k' => 'default', 'l' => 'مقدار پیش‌فرض', 't' => 'text'];
            }
            if ($input) {
                $props[] = ['k' => 'show_if', 't' => 'showif'];
            }
            $defs[$t] = ['label' => $label, 'input' => $input, 'props' => $props, 'default' => self::defaults($t)];
        }
        return $defs;
    }

    private static function defaults(string $t): array
    {
        return match ($t) {
            'heading' => ['text' => 'عنوان بخش'], 'step' => ['text' => 'مرحله‌ی بعد'], 'paragraph' => ['text' => 'متن توضیح'], 'consent' => ['text' => 'قوانین را می‌پذیرم', 'required' => true],
            'select', 'radio', 'checkbox' => ['label' => self::TYPES[$t][0], 'options' => ['گزینه‌ی ۱', 'گزینه‌ی ۲'], 'width' => 'full'],
            'divider' => [],
            default => ['label' => self::TYPES[$t][0], 'width' => $t === 'textarea' ? 'full' : 'half'],
        };
    }

    private static function str(mixed $v, int $max): string
    {
        return is_string($v) || is_numeric($v) ? mb_substr(trim(str_replace("\0", '', (string) $v)), 0, $max) : '';
    }

    private static function num(mixed $v): string
    {
        $s = Fields::digits(self::str($v, 20));
        return preg_match('/^-?\d{1,15}(\.\d{1,4})?$/', $s) ? $s : '';
    }

    /** @return list<array<string,mixed>> */
    public static function sanitize(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $raw = array_slice(array_values($raw), 0, self::MAX_FIELDS);
        $out = [];
        $seen = [];
        $inputIds = [];
        foreach ($raw as $f) {
            if (!is_array($f) || !isset(self::TYPES[$f['type'] ?? ''])) {
                continue;
            }
            $t = (string) $f['type'];
            $id = preg_match('/^f\d{1,3}$/', (string) ($f['id'] ?? '')) ? (string) $f['id'] : '';
            for ($n = 1; $id === '' || isset($seen[$id]); $n++) {
                $id = 'f' . $n;
            }
            $seen[$id] = true;
            $c = ['id' => $id, 'type' => $t];
            if (self::TYPES[$t][1]) {
                $c['label'] = self::str($f['label'] ?? '', 120) ?: self::TYPES[$t][0];
                $c['help'] = self::str($f['help'] ?? '', 200);
                $c['required'] = !empty($f['required']);
                $c['width'] = in_array($f['width'] ?? '', ['half', 'third'], true) ? (string) $f['width'] : 'full';
                if (in_array($t, ['text', 'textarea', 'email', 'mobile', 'national_code', 'amount', 'number', 'url', 'phone', 'postal_code', 'iban'], true)) {
                    $c['placeholder'] = self::str($f['placeholder'] ?? '', 80);
                }
                if (in_array($t, ['text', 'textarea'], true)) {
                    $c['min'] = (string) min(2000, max(0, (int) self::num($f['min'] ?? '')));
                    $c['max'] = (string) min($t === 'textarea' ? 2000 : 300, max(1, (int) (self::num($f['max'] ?? '') ?: ($t === 'textarea' ? 2000 : 200))));
                }
                if (in_array($t, ['number', 'amount'], true)) {
                    $c['min'] = self::num($f['min'] ?? '');
                    $c['max'] = self::num($f['max'] ?? '');
                }
                if (in_array($t, self::WITH_OPTIONS, true)) {
                    $opts = $f['options'] ?? [];
                    $opts = is_array($opts) ? $opts : preg_split('/\R/u', (string) $opts);
                    $clean = [];
                    foreach (array_slice($opts, 0, 30) as $o) {
                        $o = self::str($o, 60);
                        if ($o !== '' && !in_array($o, $clean, true)) {
                            $clean[] = $o;
                        }
                    }
                    $c['options'] = $clean ?: ['گزینه‌ی ۱'];
                }
                if (in_array($t, ['text', 'textarea', 'number', 'amount', 'select', 'radio', 'url', 'time', 'rating'], true)) {
                    $dv = self::str($f['default'] ?? '', 200);
                    if ($dv !== '' && (!in_array($t, ['select', 'radio'], true) || in_array($dv, $c['options'] ?? [], true))) {
                        $c['default'] = $dv;
                    }
                }
                if ($t === 'consent') {
                    $c['text'] = self::str($f['text'] ?? '', 500) ?: 'قوانین را می‌پذیرم';
                }
                $si = $f['show_if'] ?? null;
                if (is_array($si) && in_array($si['field'] ?? '', $inputIds, true) && isset(self::OPS[$si['op'] ?? ''])) {
                    $c['show_if'] = ['field' => (string) $si['field'], 'op' => (string) $si['op'], 'value' => self::str($si['value'] ?? '', 60)];
                }
                $inputIds[] = $id;
            } elseif ($t !== 'divider') {
                $c['text'] = self::str($f['text'] ?? '', in_array($t, ['heading', 'step'], true) ? 120 : 800);
            }
            $out[] = $c;
        }
        return $out;
    }

    /** تنظیمات فرم (پیام موفقیت، دکمه، صف پیگیری، پیامک تأیید). */
    public static function settings(mixed $raw): array
    {
        $r = is_array($raw) ? $raw : [];
        $h = (string) ($r['callback_hours'] ?? '24');
        return [
            'intro' => self::str($r['intro'] ?? '', 500),
            'success_message' => self::str($r['success_message'] ?? '', 300) ?: 'پاسخ شما ثبت شد. سپاسگزاریم.',
            'submit_label' => self::str($r['submit_label'] ?? '', 40) ?: 'ارسال',
            'make_callback' => !empty($r['make_callback']),
            'callback_hours' => in_array($h, ['2', '24', '72'], true) ? $h : '24',
            'sms_reply' => !empty($r['sms_reply']),
            'sms_text' => self::str($r['sms_text'] ?? '', 300),
        ];
    }

    public static function decodeSettings(string $json): array
    {
        return self::settings(json_decode($json, true));
    }

    public static function decode(string $json): array
    {
        $a = json_decode($json, true);
        return is_array($a) ? self::sanitize($a) : [];
    }

    public static function parseClient(string $json): array
    {
        if (strlen($json) > self::MAX_JSON) {
            throw new \App\Core\UserError('طرح فرم بیش از حد بزرگ است.');
        }
        $a = json_decode($json, true);
        if (!is_array($a)) {
            throw new \App\Core\UserError('طرح فرم نامعتبر است.');
        }
        return self::sanitize($a);
    }

    private static function isShown(array $f, array $values): bool
    {
        $si = $f['show_if'] ?? null;
        if (!$si) {
            return true;
        }
        $v = $values[$si['field']] ?? '';
        $filled = is_array($v) ? $v !== [] : trim((string) $v) !== '';
        return match ($si['op']) {
            'filled' => $filled,
            'eq' => is_array($v) ? in_array($si['value'], $v, true) : (string) $v === $si['value'],
            'neq' => is_array($v) ? !in_array($si['value'], $v, true) : (string) $v !== $si['value'],
            default => true,
        };
    }

    /** @return array{0: array<string,string>, 1: array<string,string|list<string>>, 2: list<array{k:string,l:string,v:string}>} خطاها، مقدارها، سطرهای ذخیره */
    public static function validate(array $fields, array $post): array
    {
        $errors = [];
        $values = [];
        $rows = [];
        foreach ($fields as $f) {
            if (!(self::TYPES[$f['type']][1] ?? false)) {
                continue;
            }
            $id = $f['id'];
            $name = 'f_' . $id;
            $raw = $post[$name] ?? ($f['type'] === 'checkbox' ? [] : '');
            if (!self::isShown($f, $values)) {
                $values[$id] = $f['type'] === 'checkbox' ? [] : '';
                continue;
            }
            $label = (string) ($f['label'] ?? $f['text'] ?? $id);
            if ($f['type'] === 'checkbox') {
                $vals = array_values(array_unique(array_filter(array_map(static fn ($x) => is_string($x) ? trim($x) : '', is_array($raw) ? $raw : []), static fn ($x) => $x !== '')));
                if (array_diff($vals, $f['options'])) {
                    $errors[$id] = 'گزینه‌ی نامعتبر.';
                } elseif ($f['required'] && !$vals) {
                    $errors[$id] = 'حداقل یک گزینه را انتخاب کنید.';
                }
                $values[$id] = $vals;
                if ($vals) {
                    $rows[] = ['k' => $id, 'l' => $label, 'v' => implode('، ', $vals)];
                }
                continue;
            }
            $v = is_string($raw) ? trim($raw) : '';
            if (in_array($f['type'], ['number', 'amount', 'mobile', 'national_code', 'date', 'phone', 'postal_code', 'time', 'iban', 'rating'], true)) {
                $v = Fields::digits($v);
                if ($f['type'] === 'iban') {
                    $v = strtoupper(str_replace([' ', '-'], '', $v));
                }
                if ($f['type'] === 'amount') {
                    $v = str_replace([',', '٬', ' '], '', $v);
                }
            }
            $values[$id] = $v;
            if ($f['type'] === 'consent') {
                if ($f['required'] && $v !== '1') {
                    $errors[$id] = 'برای ادامه باید تأیید کنید.';
                }
                if ($v === '1') {
                    $rows[] = ['k' => $id, 'l' => mb_substr($f['text'], 0, 80), 'v' => 'تأیید شد'];
                }
                continue;
            }
            if ($v === '') {
                if ($f['required']) {
                    $errors[$id] = 'این فیلد را پر کنید.';
                }
                continue;
            }
            $bad = match ($f['type']) {
                'text' => mb_strlen($v) > (int) ($f['max'] ?: 200) ? 'خیلی بلند است.' : (mb_strlen($v) < (int) ($f['min'] ?? 0) ? 'خیلی کوتاه است.' : null),
                'textarea' => mb_strlen($v) > (int) ($f['max'] ?: 2000) ? 'خیلی بلند است.' : (mb_strlen($v) < (int) ($f['min'] ?? 0) ? 'خیلی کوتاه است.' : null),
                'number' => self::numberError($v, $f, false),
                'amount' => self::numberError($v, $f, true),
                'mobile' => Validator::mobile($v) ? null : 'شماره‌ی موبایل معتبر نیست (مثل 09121234567).',
                'national_code' => Validator::nationalCode($v) ? null : 'کد ملی معتبر نیست.',
                'email' => filter_var($v, FILTER_VALIDATE_EMAIL) && mb_strlen($v) <= 150 ? null : 'ایمیل معتبر نیست.',
                'date' => self::dateError($v),
                'url' => preg_match('#^https?://[A-Za-z0-9.\-]+(:\d{2,5})?(/\S*)?$#', $v) && mb_strlen($v) <= 300 ? null : 'آدرس باید با http:// یا https:// شروع شود.',
                'phone' => preg_match('/^0\d{9,10}$/', $v) ? null : 'تلفن را با کد شهر وارد کنید (مثل 02112345678).',
                'postal_code' => preg_match('/^\d{10}$/', $v) ? null : 'کد پستی باید ۱۰ رقم باشد.',
                'iban' => self::ibanOk($v) ? null : 'شماره شبا معتبر نیست (مثل IR…۲۴ رقم).',
                'time' => preg_match('/^([01]?\d|2[0-3]):[0-5]\d$/', $v) ? null : 'ساعت را به شکل 14:30 وارد کنید.',
                'rating' => in_array($v, ['1', '2', '3', '4', '5'], true) ? null : 'امتیاز نامعتبر.',
                'select', 'radio' => in_array($v, $f['options'], true) ? null : 'گزینه‌ی نامعتبر.',
                default => null,
            };
            if ($bad !== null) {
                $errors[$id] = $bad;
            }
            $rows[] = ['k' => $id, 'l' => $label, 'v' => $v];
        }
        return [$errors, $values, $rows];
    }

    private static function ibanOk(string $v): bool
    {
        if (!preg_match('/^IR\d{24}$/', $v)) {
            return false;
        }
        $r = substr($v, 4) . '1827' . substr($v, 2, 2); // I=18 R=27
        $rem = 0;
        foreach (str_split($r) as $ch) {
            $rem = ($rem * 10 + (int) $ch) % 97;
        }
        return $rem === 1;
    }

    private static function numberError(string $v, array $f, bool $int): ?string
    {
        if (!preg_match($int ? '/^\d{1,15}$/' : '/^-?\d{1,15}(\.\d{1,4})?$/', $v)) {
            return 'عدد معتبر وارد کنید.';
        }
        if (($f['min'] ?? '') !== '' && (float) $v < (float) $f['min']) {
            return 'کمتر از حداقل مجاز است.';
        }
        if (($f['max'] ?? '') !== '' && (float) $v > (float) $f['max']) {
            return 'بیشتر از حداکثر مجاز است.';
        }
        return null;
    }

    private static function dateError(string $v): ?string
    {
        if (!preg_match('#^(1[34]\d{2})/(\d{1,2})/(\d{1,2})$#', $v, $m)) {
            return 'تاریخ را به شکل 1405/01/15 وارد کنید.';
        }
        $max = (int) $m[2] <= 6 ? 31 : ((int) $m[2] <= 11 ? 30 : 29);
        return (int) $m[2] >= 1 && (int) $m[2] <= 12 && (int) $m[3] >= 1 && (int) $m[3] <= $max ? null : 'تاریخ معتبر نیست.';
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }

    /** HTML فیلدها (بدون تگ form). $values/$errors برای بازنمایی پس از خطا. */
    public static function render(array $fields, array $values = [], array $errors = [], string $prefix = 'bf'): string
    {
        $h = '';
        $multi = false;
        foreach ($fields as $f) {
            $multi = $multi || $f['type'] === 'step';
        }
        $n = 0;
        if ($multi) {
            $n = 1;
            $first = $fields[0]['type'] === 'step' ? array_shift($fields) : null;
            $h .= '<div class="bf-step" data-step data-title="' . self::e((string) ($first['text'] ?? '')) . '">';
        }
        foreach ($fields as $f) {
            $id = $f['id'];
            $t = $f['type'];
            if ($t === 'step') {
                $n++;
                $h .= '</div><div class="bf-step" data-step data-title="' . self::e((string) $f['text']) . '" hidden>';
                continue;
            }
            if ($t === 'divider') {
                $h .= '<hr class="bf-divider">';
                continue;
            }
            if ($t === 'heading') {
                $h .= '<h3 class="bf-heading">' . self::e((string) $f['text']) . '</h3>';
                continue;
            }
            if ($t === 'paragraph') {
                $h .= '<div class="bf-paragraph">' . Rich::html((string) $f['text']) . '</div>';
                continue;
            }
            $name = 'f_' . $id;
            $dom = $prefix . '_' . $id;
            $val = $values[$id] ?? ($t === 'checkbox' ? [] : (string) ($f['default'] ?? ''));
            $attr = ' data-field="' . self::e($id) . '"';
            if (!empty($f['show_if'])) {
                $attr .= ' data-show-if="' . self::e((string) json_encode(['f' => $f['show_if']['field'], 'op' => $f['show_if']['op'], 'v' => $f['show_if']['value']], JSON_UNESCAPED_UNICODE)) . '"';
            }
            $req = !empty($f['required']);
            $cls = 'bf-field' . (($f['width'] ?? 'full') === 'half' ? ' bf-half' : (($f['width'] ?? 'full') === 'third' ? ' bf-third' : '')) . (isset($errors[$id]) ? ' has-error' : '');
            $h .= '<div class="' . $cls . '"' . $attr . '>';
            $lab = self::e((string) ($f['label'] ?? '')) . ($req && $t !== 'consent' ? ' <span class="bf-req" aria-hidden="true">*</span>' : '');
            $input = '';
            $ph = !empty($f['placeholder']) ? ' placeholder="' . self::e($f['placeholder']) . '"' : '';
            $rq = $req ? ' required' : '';
            switch ($t) {
                case 'textarea':
                    $input = '<textarea class="input" id="' . $dom . '" name="' . $name . '" rows="4" maxlength="' . (int) ($f['max'] ?: 2000) . '"' . $ph . $rq . '>' . self::e((string) $val) . '</textarea>';
                    break;
                case 'select':
                    $input = '<select class="input" id="' . $dom . '" name="' . $name . '"' . $rq . '><option value="">انتخاب کنید</option>';
                    foreach ($f['options'] as $o) {
                        $input .= '<option value="' . self::e($o) . '"' . ((string) $val === $o ? ' selected' : '') . '>' . self::e($o) . '</option>';
                    }
                    $input .= '</select>';
                    break;
                case 'radio':
                case 'checkbox':
                    $input = '<div class="bf-options" role="group" aria-labelledby="' . $dom . '_l">';
                    foreach ($f['options'] as $i => $o) {
                        $on = $t === 'radio' ? (string) $val === $o : in_array($o, (array) $val, true);
                        $input .= '<label class="check"><input type="' . $t . '" name="' . $name . ($t === 'checkbox' ? '[]' : '') . '" value="' . self::e($o) . '"' . ($on ? ' checked' : '') . ($t === 'radio' && $req && $i === 0 ? ' required' : '') . '> ' . self::e($o) . '</label>';
                    }
                    $input .= '</div>';
                    break;
                case 'rating':
                    $input = '<div class="bf-rating" role="radiogroup" aria-labelledby="' . $dom . '_l">';
                    for ($i = 5; $i >= 1; $i--) {
                        $input .= '<input type="radio" id="' . $dom . '_' . $i . '" name="' . $name . '" value="' . $i . '"' . ((string) $val === (string) $i ? ' checked' : '') . ($req && $i === 5 ? ' required' : '') . '><label for="' . $dom . '_' . $i . '" title="' . $i . ' از ۵">★</label>';
                    }
                    $input .= '</div>';
                    break;
                case 'consent':
                    $input = '<label class="check"><input type="checkbox" name="' . $name . '" value="1"' . ((string) $val === '1' ? ' checked' : '') . $rq . '> ' . self::e((string) $f['text']) . ($req ? ' <span class="bf-req" aria-hidden="true">*</span>' : '') . '</label>';
                    break;
                default:
                    $type = ['email' => 'email', 'number' => 'text', 'amount' => 'text', 'mobile' => 'tel', 'phone' => 'tel', 'url' => 'url', 'national_code' => 'text', 'date' => 'text'][$t] ?? 'text';
                    $mode = in_array($t, ['number', 'amount', 'mobile', 'national_code', 'phone', 'postal_code'], true) ? ' inputmode="numeric"' : '';
                    $ltr = in_array($t, ['number', 'amount', 'mobile', 'national_code', 'email', 'date', 'phone', 'postal_code', 'iban', 'url', 'time'], true) ? ' input--ltr' : '';
                    $mx = $t === 'mobile' ? ' maxlength="11"' : ($t === 'national_code' ? ' maxlength="10"' : ($t === 'date' ? ' maxlength="10" placeholder="1405/01/15"' : ($t === 'text' ? ' maxlength="' . (int) ($f['max'] ?: 200) . '"' : '')));
                    $mx .= match ($t) { 'phone' => ' maxlength="11"', 'postal_code' => ' maxlength="10"', 'iban' => ' maxlength="26"', 'time' => ' maxlength="5" placeholder="14:30"', default => '' };
                    $input = '<input class="input' . $ltr . '" id="' . $dom . '" name="' . $name . '" type="' . $type . '"' . $mode . $mx . $ph . $rq . ' value="' . self::e((string) $val) . '"' . ($t === 'amount' ? ' data-thousands' : '') . '>';
            }
            if ($t !== 'consent') {
                $h .= '<label for="' . $dom . '" id="' . $dom . '_l">' . $lab . '</label>';
            }
            $h .= $input;
            if (!empty($f['help'])) {
                $h .= '<small class="hint">' . self::e($f['help']) . '</small>';
            }
            if (isset($errors[$id])) {
                $h .= '<small class="bf-err" role="alert">' . self::e($errors[$id]) . '</small>';
            }
            $h .= '</div>';
        }
        return $h . ($multi ? '</div>' : '');
    }
}
