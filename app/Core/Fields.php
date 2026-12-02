<?php
declare(strict_types=1);

namespace App\Core;

/**
 * فرم‌ساز مشخصه‌محور: یک مشخصه (spec) هم فرم بخش‌بندی‌شده، هم اعتبارسنجی و هم diff ممیزی را می‌سازد.
 * هر فیلد: [کلید, برچسب, نوع, گزینه‌ها]؛ نوع‌ها: text, textarea, select, date (شمسی), mobile, phone, email, url, money, int, iban, postal, economic, nid
 * گزینه‌ها: options (برای select)، max، req (اجباری)، hint، wide، min/max برای int.
 */
final class Fields
{
    public const PROVINCES = [
        'آذربایجان شرقی', 'آذربایجان غربی', 'اردبیل', 'اصفهان', 'البرز', 'ایلام', 'بوشهر', 'تهران', 'چهارمحال و بختیاری', 'خراسان جنوبی',
        'خراسان رضوی', 'خراسان شمالی', 'خوزستان', 'زنجان', 'سمنان', 'سیستان و بلوچستان', 'فارس', 'قزوین', 'قم', 'کردستان', 'کرمان',
        'کرمانشاه', 'کهگیلویه و بویراحمد', 'گلستان', 'گیلان', 'لرستان', 'مازندران', 'مرکزی', 'هرمزگان', 'همدان', 'یزد',
    ];

    public const BANKS = ['ملی', 'ملت', 'صادرات', 'تجارت', 'سپه', 'کشاورزی', 'مسکن', 'پاسارگاد', 'پارسیان', 'سامان', 'اقتصاد نوین', 'رفاه کارگران', 'شهر', 'آینده', 'سینا', 'دی', 'توسعه تعاون', 'صنعت و معدن', 'پست بانک', 'سایر'];

    public static function digits(string $s): string
    {
        return strtr($s, ['۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']);
    }

    /**
     * نرمال‌سازی شماره‌ی موبایل ایران به 09xxxxxxxxx: ارقام فارسی/عربی، فاصله و خط‌تیره، +98، 0098، 98 و بدون صفر اول (9xxxxxxxxx) پذیرفته می‌شود.
     * شماره‌ی نامعتبر → رشته‌ی خالی.
     */
    public static function mobile(string $s): string
    {
        $d = preg_replace('/\D/', '', self::digits($s)) ?? '';
        if (str_starts_with($d, '0098')) {
            $d = '0' . substr($d, 4);
        } elseif (str_starts_with($d, '98') && strlen($d) === 12) {
            $d = '0' . substr($d, 2);
        } elseif (strlen($d) === 10 && $d[0] === '9') {
            $d = '0' . $d;
        }
        return preg_match('/^09\d{9}$/', $d) ? $d : '';
    }

    /** @param array<string, list<array>> $spec @param array<string,string> $in @return array{0: list<string>, 1: array<string, mixed>} */
    public static function collect(array $spec, array $in): array
    {
        $errors = [];
        $out = [];
        foreach ($spec as $fields) {
            foreach ($fields as $f) {
                [$k, $label, $type] = $f;
                $o = $f[3] ?? [];
                $raw = $in[$k] ?? '';
                $v = is_string($raw) ? trim($raw) : '';
                if (in_array($type, ['mobile', 'phone', 'iban', 'postal', 'economic', 'nid', 'int', 'date', 'money'], true)) {
                    $v = self::digits($v);
                }
                if ($type === 'iban') {
                    $v = strtoupper(preg_replace('/\s+/', '', $v) ?? '');
                }
                if ($v === '') {
                    if (!empty($o['req']) && !isset($o['default'])) {
                        $errors[$k] = $label . ' را وارد کنید.';
                    }
                    $out[$k] = in_array($type, ['money', 'int'], true) ? (int) ($o['default'] ?? 0) : ($type === 'select' && isset($o['default']) ? $o['default'] : null);
                    continue;
                }
                $bad = null;
                switch ($type) {
                    case 'text': case 'textarea':
                        if (mb_strlen($v) > ($o['max'] ?? 190)) { $bad = 'بیش از حد طولانی است'; }
                        break;
                    case 'select':
                        if (!array_key_exists($v, $o['options'] ?? [])) { $bad = 'نامعتبر است'; }
                        break;
                    case 'date':
                        $g = Jalali::parse($v);
                        if ($g === null || $g > date('Y-m-d') && empty($o['future'])) { $bad = 'تاریخ شمسی معتبر نیست (مثال 1370/05/12)'; } else { $v = $g; }
                        break;
                    case 'mobile': if (!Validator::mobile($v)) { $bad = 'باید با 09 شروع شود و 11 رقم باشد'; } break;
                    case 'phone': if (!preg_match('/^0\d{9,10}$/', $v)) { $bad = 'تلفن را با کد شهر وارد کنید (مثال 02112345678)'; } break;
                    case 'email': if (!filter_var($v, FILTER_VALIDATE_EMAIL) || mb_strlen($v) > 150) { $bad = 'معتبر نیست'; } else { $v = strtolower($v); } break;
                    case 'url': if (!preg_match('#^https?://[^\s/$.?\#].[^\s]*$#i', $v) || mb_strlen($v) > 190) { $bad = 'باید با http:// یا https:// شروع شود'; } break;
                    case 'iban': if (!self::iban($v)) { $bad = 'معتبر نیست (IR و 24 رقم، با کنترل چک)'; } break;
                    case 'postal': if (!preg_match('/^\d{10}$/', $v)) { $bad = 'باید 10 رقم باشد'; } break;
                    case 'economic': if (!preg_match('/^\d{10,14}$/', $v)) { $bad = 'باید 10 تا 14 رقم باشد'; } break;
                    case 'nid': if (!Validator::nationalCode($v)) { $bad = 'معتبر نیست'; } break;
                    case 'money':
                        $n = Validator::amount($v);
                        if ($n === null) { $bad = 'معتبر نیست'; } else { $v = (string) $n; }
                        break;
                    case 'int':
                        if (!ctype_digit($v) || (int) $v < ($o['min'] ?? 0) || (int) $v > ($o['max'] ?? 100000)) { $bad = 'باید عدد صحیح بین ' . ($o['min'] ?? 0) . ' و ' . ($o['max'] ?? 100000) . ' باشد'; }
                        break;
                }
                if ($bad !== null) {
                    $errors[$k] = $label . ' ' . $bad . '.';
                    $out[$k] = null;
                    continue;
                }
                $out[$k] = in_array($type, ['money', 'int'], true) ? (int) $v : $v;
            }
        }
        return [$errors, $out];
    }

    /** شبای ایران: IR + ۲۴ رقم و کنترل mod-97 */
    public static function iban(string $v): bool
    {
        if (!preg_match('/^IR\d{24}$/', $v)) {
            return false;
        }
        $r = substr($v, 4) . '1827' . substr($v, 2, 2); // I=18, R=27
        $rem = 0;
        foreach (str_split($r) as $ch) {
            $rem = ($rem * 10 + (int) $ch) % 97;
        }
        return $rem === 1;
    }

    /** توضیح و آیکن بخش‌ها بر پایه‌ی عنوان (اختیاری؛ بخش ناشناخته آیکن پیش‌فرض می‌گیرد) */
    private const SECTION_META = [
        'هویتی' => ['id-card', 'مشخصات هویتی؛ برای مشتری حقوقی، اطلاعات شرکت را هم کامل کنید.'],
        'تماس و نشانی' => ['pin', 'راه‌های ارتباطی و نشانی پستی.'],
        'شغل و درآمد' => ['banknote', 'اطلاعات اشتغال و درآمد برای ارزیابی اعتبار.'],
        'حساب بانکی' => ['wallet', 'حساب بانکی برای واریز و بازپرداخت.'],
        'فرد معرف / تماس اضطراری' => ['users', 'فرد قابل‌تماس در شرایط اضطراری.'],
        'مشخصات حقوقی' => ['building', 'شناسه‌های ثبتی و مالیاتی.'],
        'تماس' => ['phone', 'اطلاعات تماس و وب‌سایت.'],
        'تسویه' => ['wallet', 'حساب بانکی و زمان‌بندی تسویه.'],
        'مشخصات تکمیلی' => ['clipboard', 'اطلاعات تکمیلی و هشدارهای موجودی.'],
        'مشخصات' => ['building', 'اطلاعات تکمیلی شرکت.'],
    ];

    private const TYPE_ICON = ['mobile' => 'phone', 'phone' => 'phone', 'email' => 'mail', 'iban' => 'banknote', 'postal' => 'pin', 'nid' => 'id-card', 'economic' => 'building', 'date' => 'calendar'];

    private const TYPE_VALIDATOR = ['mobile' => 'mobile', 'phone' => 'phone', 'email' => 'email', 'url' => 'url', 'iban' => 'iban', 'postal' => 'postal', 'economic' => 'economic', 'nid' => 'nid', 'date' => 'jdate', 'int' => 'int'];

    private static int $sectionSeq = 0;

    /** سرتیتر کارت بخش؛ در ویوهای دستی هم استفاده می‌شود. */
    public static function sectionOpen(string $title, string $icon = 'clipboard', string $desc = ''): string
    {
        $id = 'sec-' . (++self::$sectionSeq);
        return '<section class="fset" id="' . $id . '" aria-labelledby="' . $id . '-t" data-fset data-title="' . e($title) . '" data-icon="' . e($icon) . '">'
            . '<header class="fset__head"><span class="fset__ico" aria-hidden="true">' . icon($icon, 20) . '</span><div><h2 class="fset__title" id="' . $id . '-t">' . e($title) . '</h2>'
            . ($desc !== '' ? '<p class="fset__desc">' . e($desc) . '</p>' : '') . '</div></header><div class="fset__body form-grid">';
    }

    public static function sectionClose(): string
    {
        return '</div></section>';
    }

    /**
     * یک فیلد کامل (برچسب + کنترل + راهنما + پیام زنده). برای ویوهای دستی و render.
     * کلیدها: name، label، type (text|textarea|select|password|file|decimal یا هر نوع مشخصه)، value، req، disabled، hint، wide، ph، max،
     * options، list، unit، icon، v (اعتبارسنج کلاینت)، id، attrs (صفات خام اضافه)، rows، class.
     *
     * @param array<string,mixed> $o
     */
    public static function control(array $o): string
    {
        $name = (string) $o['name'];
        $type = (string) ($o['type'] ?? 'text');
        $id = (string) ($o['id'] ?? ('f_' . $name));
        $label = (string) ($o['label'] ?? '');
        $cur = (string) ($o['value'] ?? '');
        $req = !empty($o['req']);
        $reqA = $req ? ' required' : '';
        $disA = !empty($o['disabled']) ? ' disabled' : '';
        $attrs = isset($o['attrs']) ? ' ' . trim((string) $o['attrs']) : '';
        $v = (string) ($o['v'] ?? (self::TYPE_VALIDATOR[$type] ?? ''));
        $ferr = ferr($name);
        $cls = 'field' . ($ferr !== '' ? ' is-bad' : '') . (!empty($o['wide']) || $type === 'textarea' ? ' field--wide' : '') . (isset($o['class']) ? ' ' . $o['class'] : '');
        $h = '<div class="' . e($cls) . '">';
        if ($label !== '') {
            $h .= '<label for="' . e($id) . '">' . e($label) . ($req ? ' <small class="req">*</small>' : '') . '</label>';
        }
        if ($type === 'select') {
            $h .= '<select class="input" id="' . e($id) . '" name="' . e($name) . '"' . $reqA . $disA . $attrs . '>';
            if (isset($o['placeholder'])) {
                $h .= '<option value="">' . e((string) $o['placeholder']) . '</option>';
            } elseif (!$req) {
                $h .= '<option value="">—</option>';
            }
            foreach ((array) ($o['options'] ?? []) as $ov => $ol) {
                $h .= '<option value="' . e((string) $ov) . '"' . ($cur === (string) $ov ? ' selected' : '') . '>' . e((string) $ol) . '</option>';
            }
            $h .= '</select>';
        } elseif ($type === 'textarea') {
            $h .= '<textarea class="input" id="' . e($id) . '" name="' . e($name) . '" rows="' . (int) ($o['rows'] ?? 3) . '" maxlength="' . (int) ($o['max'] ?? 500) . '"' . $reqA . $disA . $attrs . ' data-count>' . e($cur) . '</textarea>';
        } else {
            $numeric = in_array($type, ['mobile', 'phone', 'postal', 'economic', 'nid', 'int', 'money'], true);
            $ltr = $numeric || in_array($type, ['email', 'url', 'iban', 'date', 'decimal', 'password', 'ltr'], true);
            $mode = isset($o['mode']) ? ' inputmode="' . e((string) $o['mode']) . '"' : ($numeric ? ' inputmode="numeric"' : ($type === 'decimal' ? ' inputmode="decimal"' : ''));
            $list = !empty($o['list']) ? ' list="dl_' . e((string) $o['list']) . '"' : '';
            $ph = isset($o['ph']) ? (string) $o['ph'] : ($type === 'date' ? '1370/05/12' : ($type === 'mobile' ? '09123456789' : ''));
            $ico = (string) ($o['icon'] ?? (self::TYPE_ICON[$type] ?? ''));
            $unit = (string) ($o['unit'] ?? ($type === 'money' ? 'ریال' : ''));
            $max = (int) ($o['max'] ?? ($type === 'iban' ? 26 : ($type === 'mobile' ? 11 : ($type === 'nid' ? 10 : ($type === 'postal' ? 10 : 190)))));
            $htmlType = in_array($type, ['password', 'file'], true) ? $type : 'text';
            $input = '<input class="input' . ($ltr ? ' input--ltr' : '') . '" id="' . e($id) . '" name="' . e($name) . '" type="' . $htmlType . '"'
                . ($type === 'file' ? '' : ' value="' . e($cur) . '"') . ($type === 'file' ? '' : ' maxlength="' . $max . '"') . $mode . $list
                . ($ph !== '' ? ' placeholder="' . e($ph) . '"' : '') . $reqA . $disA . $attrs
                . ($type === 'money' ? ' data-money' : '') . ($v !== '' ? ' data-v="' . e($v) . '"' : '')
                . (in_array($type, ['password', 'file'], true) ? '' : ' autocomplete="off"') . '>';
            if ($type === 'file') {
                $h .= $input;
            } else {
                $h .= '<div class="ctl' . ($ico !== '' ? ' ctl--ico' : '') . ($unit !== '' ? ' ctl--unit' : '') . '">'
                    . ($ico !== '' ? '<span class="ctl__ico" aria-hidden="true">' . icon($ico, 18) . '</span>' : '')
                    . $input . ($unit !== '' ? '<span class="ctl__unit">' . e($unit) . '</span>' : '') . '</div>';
            }
        }
        if (!empty($o['hint'])) {
            $h .= '<small class="hint">' . e((string) $o['hint']) . '</small>';
        }
        return $h . '<small class="field__msg" data-msg aria-live="polite">' . e($ferr) . '</small></div>';
    }

    /** @param array<string, list<array>> $spec @param array<string,mixed> $row */
    public static function render(array $spec, array $row, bool $edit): string
    {
        $h = '';
        foreach ($spec as $title => $fields) {
            [$ico, $desc] = self::SECTION_META[$title] ?? ['clipboard', ''];
            $h .= self::sectionOpen((string) $title, $ico, $desc);
            foreach ($fields as $f) {
                [$k, $label, $type] = $f;
                $o = $f[3] ?? [];
                $h .= self::control([
                    'name' => $k, 'label' => $label, 'type' => $type, 'req' => !empty($o['req']), 'disabled' => !empty($o['lock']) && $edit,
                    'value' => old($k, self::display($type, $row[$k] ?? ($o['default'] ?? ''))), 'wide' => !empty($o['wide']),
                    'options' => $o['options'] ?? [], 'list' => $o['list'] ?? null, 'hint' => $o['hint'] ?? null,
                    'max' => $o['max'] ?? ($type === 'int' ? 190 : null), 'ph' => $o['ph'] ?? null, 'unit' => $o['unit'] ?? null,
                ]);
            }
            $h .= self::sectionClose();
        }
        return $h . self::datalists();
    }

    private static function display(string $type, mixed $v): string
    {
        $v = (string) $v;
        if ($v === '') {
            return '';
        }
        return $type === 'date' ? Jalali::format($v) : $v;
    }

    private static function datalists(): string
    {
        $h = '<datalist id="dl_province">';
        foreach (self::PROVINCES as $p) {
            $h .= '<option value="' . e($p) . '">';
        }
        $h .= '</datalist><datalist id="dl_bank">';
        foreach (self::BANKS as $b) {
            $h .= '<option value="' . e($b) . '">';
        }
        return $h . '</datalist>';
    }

    /** نمایش مقدار برای صفحه‌ی نمایش: [برچسب => مقدار قابل‌نمایش] فقط فیلدهای پر */
    public static function summary(array $spec, array $row): array
    {
        $out = [];
        foreach ($spec as $title => $fields) {
            foreach ($fields as $f) {
                [$k, $label, $type] = $f;
                $v = $row[$k] ?? null;
                if ($v === null || $v === '' || ($type === 'money' && (int) $v === 0) || ($type === 'int' && (int) $v === 0)) {
                    continue;
                }
                $out[$title][$label] = match ($type) {
                    'date' => fa(Jalali::format((string) $v)),
                    'money' => money((int) $v),
                    'select' => (string) (($f[3]['options'] ?? [])[$v] ?? $v),
                    'int' => fa((string) $v),
                    'mobile', 'phone', 'postal', 'economic', 'nid' => fa((string) $v),
                    default => (string) $v,
                };
            }
        }
        return $out;
    }

    public static function keys(array $spec): array
    {
        $k = [];
        foreach ($spec as $fields) {
            foreach ($fields as $f) {
                $k[] = $f[0];
            }
        }
        return $k;
    }
}
