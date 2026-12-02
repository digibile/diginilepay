<?php
declare(strict_types=1);

namespace App\Services\Builder;

/** مدل صفحه‌ساز: بلوک‌های نوع‌دار (بدون HTML خام)، پاک‌سازی whitelist و رندر امن. */
final class PageBlocks
{
    public const MAX_BLOCKS = 40;
    public const TONES = ['blue' => 'آبی', 'green' => 'سبز', 'dark' => 'تیره', 'sand' => 'شنی'];
    public const BGS = ['none' => 'بدون پس‌زمینه', 'soft' => 'خاکستری ملایم', 'blue' => 'آبی', 'green' => 'سبز', 'dark' => 'تیره', 'sand' => 'شنی'];
    public const ALIGNS = ['start' => 'راست‌چین', 'center' => 'وسط‌چین'];
    public const WIDTHS = ['normal' => 'معمولی', 'narrow' => 'باریک (متن‌خوان)', 'wide' => 'عریض'];
    public const GROUPS = ['content' => ['محتوا', ['hero', 'text', 'columns', 'image', 'quote', 'alert']], 'lists' => ['فهرست و ساختار', ['features', 'stats', 'steps', 'faq', 'table']],
        'action' => ['اقدام و فرم', ['cta', 'button', 'form']], 'dynamic' => ['خودکار (از سایت)', ['plans', 'contact']], 'layout' => ['چیدمان', ['divider', 'spacer']]];
    public const ICONS = ['shield' => 'سپر', 'zap' => 'رعد', 'phone' => 'تلفن', 'mail' => 'نامه', 'star' => 'ستاره', 'wallet' => 'کیف پول', 'file-text' => 'سند', 'user' => 'کاربر', 'eye' => 'چشم', 'pin' => 'نشانگر', 'clock' => 'ساعت', 'check' => 'تیک', 'lock' => 'قفل', 'store' => 'فروشگاه', 'cart' => 'سبد', 'scale' => 'ترازو', 'refresh' => 'چرخه', 'calendar' => 'تقویم', 'home' => 'خانه'];

    /** نوع => [برچسب، ویژگی‌ها، پیش‌فرض]. t: text|textarea|select|url|list */
    public static function defs(): array
    {
        $tone = ['k' => 'tone', 'l' => 'رنگ', 't' => 'select', 'c' => self::TONES];
        $d = [
            'hero' => ['label' => 'سربرگ (Hero)', 'props' => [['k' => 'title', 'l' => 'عنوان', 't' => 'text'], ['k' => 'subtitle', 'l' => 'زیرعنوان', 't' => 'textarea'], ['k' => 'button_text', 'l' => 'متن دکمه', 't' => 'text'], ['k' => 'button_url', 'l' => 'آدرس دکمه (/… یا https://…)', 't' => 'url'], $tone],
                'default' => ['title' => 'عنوان اصلی صفحه', 'subtitle' => 'یک جمله‌ی کوتاه درباره‌ی خدمات شما', 'button_text' => 'شروع کنید', 'button_url' => '/apply', 'tone' => 'blue']],
            'text' => ['label' => 'متن', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text'], ['k' => 'body', 'l' => 'متن (خط خالی = پاراگراف جدید؛ **پررنگ**)', 't' => 'textarea']],
                'default' => ['heading' => 'عنوان بخش', 'body' => 'متن خود را اینجا بنویسید.']],
            'features' => ['label' => 'ویژگی‌ها', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text'], ['k' => 'items', 'l' => 'موارد', 't' => 'list', 'of' => [['k' => 'icon', 'l' => 'آیکن', 't' => 'select', 'c' => self::ICONS], ['k' => 'title', 'l' => 'عنوان', 't' => 'text'], ['k' => 'text', 'l' => 'توضیح', 't' => 'textarea']]]],
                'default' => ['heading' => 'چرا ما؟', 'items' => [['icon' => 'shield', 'title' => 'امن', 'text' => 'اطلاعات شما محافظت می‌شود.'], ['icon' => 'zap', 'title' => 'سریع', 'text' => 'پاسخ در کوتاه‌ترین زمان.'], ['icon' => 'wallet', 'title' => 'شفاف', 'text' => 'بدون هزینه‌ی پنهان.']]]],
            'stats' => ['label' => 'آمار', 'props' => [['k' => 'items', 'l' => 'موارد', 't' => 'list', 'of' => [['k' => 'value', 'l' => 'عدد', 't' => 'text'], ['k' => 'label', 'l' => 'عنوان', 't' => 'text']]]],
                'default' => ['items' => [['value' => '۱۰,۰۰۰+', 'label' => 'مشتری'], ['value' => '۲۴/۷', 'label' => 'پشتیبانی']]]],
            'steps' => ['label' => 'مراحل', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text'], ['k' => 'items', 'l' => 'مراحل', 't' => 'list', 'of' => [['k' => 'title', 'l' => 'عنوان', 't' => 'text'], ['k' => 'text', 'l' => 'توضیح', 't' => 'textarea']]]],
                'default' => ['heading' => 'چطور کار می‌کند؟', 'items' => [['title' => 'ثبت درخواست', 'text' => 'فرم را پر کنید.'], ['title' => 'بررسی', 'text' => 'کارشناسان بررسی می‌کنند.'], ['title' => 'دریافت', 'text' => 'نتیجه اعلام می‌شود.']]]],
            'faq' => ['label' => 'پرسش‌های متداول', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text'], ['k' => 'items', 'l' => 'پرسش‌ها', 't' => 'list', 'of' => [['k' => 'q', 'l' => 'پرسش', 't' => 'text'], ['k' => 'a', 'l' => 'پاسخ', 't' => 'textarea']]]],
                'default' => ['heading' => 'پرسش‌های متداول', 'items' => [['q' => 'پرسش نمونه؟', 'a' => 'پاسخ نمونه.']]]],
            'cta' => ['label' => 'فراخوان (CTA)', 'props' => [['k' => 'title', 'l' => 'عنوان', 't' => 'text'], ['k' => 'text', 'l' => 'متن', 't' => 'textarea'], ['k' => 'button_text', 'l' => 'متن دکمه', 't' => 'text'], ['k' => 'button_url', 'l' => 'آدرس دکمه', 't' => 'url'], $tone],
                'default' => ['title' => 'آماده‌اید؟', 'text' => 'همین حالا شروع کنید.', 'button_text' => 'ثبت درخواست', 'button_url' => '/apply', 'tone' => 'green']],
            'form' => ['label' => 'فرم (از فرم‌ساز)', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text'], ['k' => 'slug', 'l' => 'شناسه‌ی فرم منتشرشده', 't' => 'formslug']], 'default' => ['heading' => 'فرم ارتباط', 'slug' => '']],
            'divider' => ['label' => 'جداکننده', 'props' => [], 'default' => []],
            'spacer' => ['label' => 'فاصله', 'props' => [['k' => 'size', 'l' => 'اندازه', 't' => 'select', 'c' => ['sm' => 'کم', 'md' => 'متوسط', 'lg' => 'زیاد']]], 'default' => ['size' => 'md']],
            'columns' => ['label' => 'ستون‌ها (۲ یا ۳)', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text'], ['k' => 'items', 'l' => 'ستون‌ها', 't' => 'list', 'of' => [['k' => 'title', 'l' => 'عنوان ستون', 't' => 'text'], ['k' => 'text', 'l' => 'متن (**پررنگ**)', 't' => 'textarea']]]],
                'default' => ['heading' => '', 'items' => [['title' => 'ستون اول', 'text' => 'متن'], ['title' => 'ستون دوم', 'text' => 'متن']]]],
            'image' => ['label' => 'تصویر', 'props' => [['k' => 'src', 'l' => 'تصویر', 't' => 'image'], ['k' => 'alt', 'l' => 'متن جایگزین (برای دسترس‌پذیری)', 't' => 'text'], ['k' => 'caption', 'l' => 'زیرنویس', 't' => 'text'], ['k' => 'link', 'l' => 'پیوند (اختیاری)', 't' => 'url']],
                'default' => ['src' => '', 'alt' => '', 'caption' => '', 'link' => '']],
            'quote' => ['label' => 'نظر مشتریان', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text'], ['k' => 'items', 'l' => 'نظرها', 't' => 'list', 'of' => [['k' => 'text', 'l' => 'متن نظر', 't' => 'textarea'], ['k' => 'name', 'l' => 'نام', 't' => 'text'], ['k' => 'role', 'l' => 'سمت/شهر', 't' => 'text']]]],
                'default' => ['heading' => 'مشتریان ما چه می‌گویند', 'items' => [['text' => 'تجربه‌ی بسیار خوبی بود.', 'name' => 'نام مشتری', 'role' => 'تهران']]]],
            'alert' => ['label' => 'اطلاعیه', 'props' => [['k' => 'title', 'l' => 'عنوان', 't' => 'text'], ['k' => 'text', 'l' => 'متن', 't' => 'textarea'], ['k' => 'kind', 'l' => 'نوع', 't' => 'select', 'c' => ['info' => 'اطلاع‌رسانی', 'ok' => 'موفقیت/خبر خوب', 'warn' => 'هشدار', 'bad' => 'مهم/فوری']]],
                'default' => ['title' => 'اطلاعیه', 'text' => 'متن اطلاعیه را اینجا بنویسید.', 'kind' => 'info']],
            'button' => ['label' => 'دکمه‌ها', 'props' => [['k' => 'items', 'l' => 'دکمه‌ها', 't' => 'list', 'of' => [['k' => 'text', 'l' => 'متن', 't' => 'text'], ['k' => 'url', 'l' => 'آدرس (/… یا https://…)', 't' => 'url'], ['k' => 'style', 'l' => 'ظاهر', 't' => 'select', 'c' => ['primary' => 'اصلی', 'secondary' => 'ثانویه', 'ghost' => 'ساده']]]]],
                'default' => ['items' => [['text' => 'ثبت درخواست', 'url' => '/apply', 'style' => 'primary']]]],
            'table' => ['label' => 'جدول', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text'], ['k' => 'head', 'l' => 'سرستون‌ها (با | جدا کنید)', 't' => 'text'], ['k' => 'rows', 'l' => 'ردیف‌ها (هر خط یک ردیف؛ ستون‌ها با | )', 't' => 'lines']],
                'default' => ['heading' => 'مقایسه', 'head' => 'مورد | مقدار', 'rows' => ['نمونه ۱ | ۱', 'نمونه ۲ | ۲']]],
            'plans' => ['label' => 'طرح‌های اقساطی (خودکار)', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text'], ['k' => 'limit', 'l' => 'حداکثر تعداد', 't' => 'select', 'c' => ['3' => '۳', '6' => '۶', '12' => '۱۲']]],
                'default' => ['heading' => 'طرح‌های تسهیلاتی', 'limit' => '6']],
            'contact' => ['label' => 'اطلاعات تماس (خودکار)', 'props' => [['k' => 'heading', 'l' => 'عنوان', 't' => 'text']], 'default' => ['heading' => 'تماس با ما']],
        ];
        foreach ($d as $t => &$x) {
            if (!in_array($t, ['divider', 'spacer'], true)) {
                $x['props'] = array_merge($x['props'], self::styleProps());
            }
        }
        unset($x);
        return $d;
    }

    /** ویژگی‌های ظاهری مشترک همه‌ی بلوک‌ها (بجز جداکننده/فاصله). */
    public static function styleProps(): array
    {
        return [['k' => 'bg', 'l' => 'پس‌زمینه', 't' => 'select', 'c' => self::BGS], ['k' => 'align', 'l' => 'چیدمان متن', 't' => 'select', 'c' => self::ALIGNS], ['k' => 'width', 'l' => 'عرض محتوا', 't' => 'select', 'c' => self::WIDTHS], ['k' => 'anchor', 'l' => 'شناسه‌ی لنگر (لاتین؛ برای پیوند #name)', 't' => 'text']];
    }

    private static function s(mixed $v, int $max): string
    {
        return is_string($v) || is_numeric($v) ? mb_substr(trim(str_replace("\0", '', (string) $v)), 0, $max) : '';
    }

    private static function items(mixed $raw, array $spec, int $max = 12): array
    {
        $out = [];
        foreach (array_slice(is_array($raw) ? array_values($raw) : [], 0, $max) as $it) {
            if (!is_array($it)) {
                continue;
            }
            $row = [];
            foreach ($spec as $k => [$len, $kind]) {
                $v = self::s($it[$k] ?? '', $len);
                $row[$k] = $kind === 'icon' ? (isset(self::ICONS[$v]) ? $v : 'check') : $v;
            }
            if (array_filter($row, static fn ($x, $k) => $k !== 'icon' && $x !== '', ARRAY_FILTER_USE_BOTH)) {
                $out[] = $row;
            }
        }
        return $out;
    }

    /** @return list<array<string,mixed>> */
    public static function sanitize(mixed $raw): array
    {
        if (!is_array($raw)) {
            return [];
        }
        $out = [];
        foreach (array_slice(array_values($raw), 0, self::MAX_BLOCKS) as $b) {
            $t = is_array($b) ? (string) ($b['type'] ?? '') : '';
            if (!isset(self::defs()[$t])) {
                continue;
            }
            $tone = isset(self::TONES[$b['tone'] ?? '']) ? (string) $b['tone'] : 'blue';
            $c = ['type' => $t];
            if (!in_array($t, ['divider', 'spacer'], true)) {
                $c['bg'] = isset(self::BGS[$b['bg'] ?? '']) ? (string) $b['bg'] : 'none';
                $c['align'] = ($b['align'] ?? '') === 'center' ? 'center' : 'start';
                $c['width'] = isset(self::WIDTHS[$b['width'] ?? '']) ? (string) $b['width'] : 'normal';
                $an = strtolower(self::s($b['anchor'] ?? '', 40));
                $c['anchor'] = preg_match('/^[a-z][a-z0-9_-]{0,39}$/', $an) ? $an : '';
            }
            switch ($t) {
                case 'hero':
                    $c += ['title' => self::s($b['title'] ?? '', 120), 'subtitle' => self::s($b['subtitle'] ?? '', 300), 'button_text' => self::s($b['button_text'] ?? '', 40), 'button_url' => Rich::url((string) ($b['button_url'] ?? '')), 'tone' => $tone];
                    break;
                case 'text':
                    $c += ['heading' => self::s($b['heading'] ?? '', 120), 'body' => self::s($b['body'] ?? '', 4000)];
                    break;
                case 'features':
                    $c += ['heading' => self::s($b['heading'] ?? '', 120), 'items' => self::items($b['items'] ?? [], ['icon' => [20, 'icon'], 'title' => [80, ''], 'text' => [300, '']])];
                    break;
                case 'stats':
                    $c += ['items' => self::items($b['items'] ?? [], ['value' => [30, ''], 'label' => [60, '']], 8)];
                    break;
                case 'steps':
                    $c += ['heading' => self::s($b['heading'] ?? '', 120), 'items' => self::items($b['items'] ?? [], ['title' => [80, ''], 'text' => [300, '']], 8)];
                    break;
                case 'faq':
                    $c += ['heading' => self::s($b['heading'] ?? '', 120), 'items' => self::items($b['items'] ?? [], ['q' => [200, ''], 'a' => [1000, '']], 20)];
                    break;
                case 'cta':
                    $c += ['title' => self::s($b['title'] ?? '', 120), 'text' => self::s($b['text'] ?? '', 300), 'button_text' => self::s($b['button_text'] ?? '', 40), 'button_url' => Rich::url((string) ($b['button_url'] ?? '')), 'tone' => $tone];
                    break;
                case 'spacer':
                    $c += ['size' => in_array($b['size'] ?? '', ['sm', 'md', 'lg'], true) ? (string) $b['size'] : 'md'];
                    break;
                case 'columns':
                    $c += ['heading' => self::s($b['heading'] ?? '', 120), 'items' => self::items($b['items'] ?? [], ['title' => [80, ''], 'text' => [800, '']], 3)];
                    break;
                case 'image':
                    $src = self::s($b['src'] ?? '', 80);
                    $c += ['src' => preg_match('#^/media\?id=\d{1,12}$#', $src) ? $src : '', 'alt' => self::s($b['alt'] ?? '', 150), 'caption' => self::s($b['caption'] ?? '', 200), 'link' => Rich::url((string) ($b['link'] ?? ''))];
                    break;
                case 'quote':
                    $c += ['heading' => self::s($b['heading'] ?? '', 120), 'items' => self::items($b['items'] ?? [], ['text' => [400, ''], 'name' => [60, ''], 'role' => [60, '']], 6)];
                    break;
                case 'alert':
                    $c += ['title' => self::s($b['title'] ?? '', 100), 'text' => self::s($b['text'] ?? '', 600), 'kind' => in_array($b['kind'] ?? '', ['info', 'ok', 'warn', 'bad'], true) ? (string) $b['kind'] : 'info'];
                    break;
                case 'button':
                    $its = [];
                    foreach (array_slice(is_array($b['items'] ?? null) ? array_values($b['items']) : [], 0, 4) as $it) {
                        $u = Rich::url((string) (is_array($it) ? ($it['url'] ?? '') : ''));
                        $tx = self::s(is_array($it) ? ($it['text'] ?? '') : '', 40);
                        if ($u !== '' && $tx !== '') {
                            $its[] = ['text' => $tx, 'url' => $u, 'style' => in_array($it['style'] ?? '', ['primary', 'secondary', 'ghost'], true) ? (string) $it['style'] : 'primary'];
                        }
                    }
                    $c += ['items' => $its];
                    break;
                case 'table':
                    $rows = [];
                    foreach (array_slice(is_array($b['rows'] ?? null) ? $b['rows'] : [], 0, 40) as $r) {
                        $r = self::s($r, 300);
                        if ($r !== '') {
                            $rows[] = $r;
                        }
                    }
                    $c += ['heading' => self::s($b['heading'] ?? '', 120), 'head' => self::s($b['head'] ?? '', 200), 'rows' => $rows];
                    break;
                case 'plans':
                    $c += ['heading' => self::s($b['heading'] ?? '', 120), 'limit' => in_array((string) ($b['limit'] ?? ''), ['3', '6', '12'], true) ? (string) $b['limit'] : '6'];
                    break;
                case 'contact':
                    $c += ['heading' => self::s($b['heading'] ?? '', 120)];
                    break;
                case 'form':
                    $slug = self::s($b['slug'] ?? '', 60);
                    $c += ['heading' => self::s($b['heading'] ?? '', 120), 'slug' => preg_match('/^[a-z][a-z0-9-]{2,59}$/', $slug) ? $slug : ''];
                    break;
            }
            $out[] = $c;
        }
        return $out;
    }

    public static function decode(string $json): array
    {
        return self::sanitize(json_decode($json, true));
    }

    public static function parseClient(string $json): array
    {
        if (strlen($json) > 120000) {
            throw new \App\Core\UserError('صفحه بیش از حد بزرگ است.');
        }
        $a = json_decode($json, true);
        if (!is_array($a)) {
            throw new \App\Core\UserError('طرح صفحه نامعتبر است.');
        }
        return self::sanitize($a);
    }

    private static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    }

    private static function btn(string $text, string $url, string $cls = 'btn btn--primary btn--lg'): string
    {
        return $text !== '' && $url !== '' ? '<a class="' . $cls . '" href="' . self::e($url) . '"' . (str_starts_with($url, 'https://') ? ' rel="noopener noreferrer" target="_blank"' : '') . '>' . self::e($text) . '</a>' : '';
    }

    /** @param callable(string):string|null $formRenderer برای بلوک فرم؛ در پیش‌نمایش null
     *  @param callable(string,array):string|null $dataRenderer برای بلوک‌های خودکار (plans/contact)؛ خروجی HTML امن از سمت سرور */
    public static function render(array $blocks, ?callable $formRenderer = null, ?callable $dataRenderer = null): string
    {
        $h = '';
        foreach ($blocks as $b) {
            $t = $b['type'];
            $inner = '';
            $cls = 'pb pb-' . $t;
            switch ($t) {
                case 'hero':
                    $cls .= ' tone-' . $b['tone'];
                    $inner = '<h1>' . self::e($b['title']) . '</h1>' . ($b['subtitle'] !== '' ? '<p class="pb-sub">' . self::e($b['subtitle']) . '</p>' : '') . self::btn($b['button_text'], $b['button_url']);
                    break;
                case 'text':
                    $inner = ($b['heading'] !== '' ? '<h2>' . self::e($b['heading']) . '</h2>' : '') . '<div class="pb-body">' . Rich::html($b['body']) . '</div>';
                    break;
                case 'features':
                    $inner = ($b['heading'] !== '' ? '<h2>' . self::e($b['heading']) . '</h2>' : '') . '<div class="pb-grid">';
                    foreach ($b['items'] as $it) {
                        $inner .= '<div class="pb-card"><span class="pb-ico">' . icon($it['icon'], 24) . '</span><h3>' . self::e($it['title']) . '</h3><p>' . self::e($it['text']) . '</p></div>';
                    }
                    $inner .= '</div>';
                    break;
                case 'stats':
                    $inner = '<div class="pb-grid pb-grid--stats">';
                    foreach ($b['items'] as $it) {
                        $inner .= '<div class="pb-stat"><strong>' . self::e($it['value']) . '</strong><span>' . self::e($it['label']) . '</span></div>';
                    }
                    $inner .= '</div>';
                    break;
                case 'steps':
                    $inner = ($b['heading'] !== '' ? '<h2>' . self::e($b['heading']) . '</h2>' : '') . '<ol class="pb-steps">';
                    foreach ($b['items'] as $it) {
                        $inner .= '<li><h3>' . self::e($it['title']) . '</h3><p>' . self::e($it['text']) . '</p></li>';
                    }
                    $inner .= '</ol>';
                    break;
                case 'faq':
                    $inner = ($b['heading'] !== '' ? '<h2>' . self::e($b['heading']) . '</h2>' : '');
                    foreach ($b['items'] as $it) {
                        $inner .= '<details class="pb-faq"><summary>' . self::e($it['q']) . '</summary><div>' . Rich::html($it['a']) . '</div></details>';
                    }
                    break;
                case 'cta':
                    $cls .= ' tone-' . $b['tone'];
                    $inner = '<h2>' . self::e($b['title']) . '</h2>' . ($b['text'] !== '' ? '<p>' . self::e($b['text']) . '</p>' : '') . self::btn($b['button_text'], $b['button_url']);
                    break;
                case 'form':
                    $inner = ($b['heading'] !== '' ? '<h2>' . self::e($b['heading']) . '</h2>' : '') . ($formRenderer && $b['slug'] !== '' ? $formRenderer($b['slug']) : '<p class="hint">در اینجا فرم «' . self::e($b['slug'] ?: 'انتخاب‌نشده') . '» نمایش داده می‌شود.</p>');
                    break;
                case 'divider':
                    $h .= '<hr class="pb-divider">';
                    continue 2;
                case 'spacer':
                    $h .= '<div class="pb-spacer pb-spacer--' . self::e($b['size']) . '" aria-hidden="true"></div>';
                    continue 2;
                case 'columns':
                    $inner = ($b['heading'] !== '' ? '<h2>' . self::e($b['heading']) . '</h2>' : '') . '<div class="pb-cols pb-cols--' . max(1, count($b['items'])) . '">';
                    foreach ($b['items'] as $it) {
                        $inner .= '<div class="pb-col">' . ($it['title'] !== '' ? '<h3>' . self::e($it['title']) . '</h3>' : '') . '<div class="pb-body">' . Rich::html($it['text']) . '</div></div>';
                    }
                    $inner .= '</div>';
                    break;
                case 'image':
                    if ($b['src'] === '') {
                        $inner = '<p class="hint">تصویری انتخاب نشده است.</p>';
                        break;
                    }
                    $img = '<img class="pb-img" src="' . self::e($b['src']) . '" alt="' . self::e($b['alt']) . '" loading="lazy">';
                    $inner = '<figure class="pb-fig">' . ($b['link'] !== '' ? '<a href="' . self::e($b['link']) . '"' . (str_starts_with($b['link'], 'https://') ? ' rel="noopener noreferrer" target="_blank"' : '') . '>' . $img . '</a>' : $img)
                        . ($b['caption'] !== '' ? '<figcaption>' . self::e($b['caption']) . '</figcaption>' : '') . '</figure>';
                    break;
                case 'quote':
                    $inner = ($b['heading'] !== '' ? '<h2>' . self::e($b['heading']) . '</h2>' : '') . '<div class="pb-grid">';
                    foreach ($b['items'] as $it) {
                        $inner .= '<blockquote class="pb-quote"><p>' . self::e($it['text']) . '</p><footer><strong>' . self::e($it['name']) . '</strong>' . ($it['role'] !== '' ? ' <span>' . self::e($it['role']) . '</span>' : '') . '</footer></blockquote>';
                    }
                    $inner .= '</div>';
                    break;
                case 'alert':
                    $cls .= ' pb-alert--' . $b['kind'];
                    $inner = '<div class="pb-alert" role="note">' . ($b['title'] !== '' ? '<strong>' . self::e($b['title']) . '</strong>' : '') . ($b['text'] !== '' ? '<p>' . self::e($b['text']) . '</p>' : '') . '</div>';
                    break;
                case 'button':
                    $inner = '<div class="pb-btns">';
                    foreach ($b['items'] as $it) {
                        $inner .= self::btn($it['text'], $it['url'], 'btn btn--' . $it['style'] . ' btn--lg');
                    }
                    $inner .= '</div>';
                    break;
                case 'table':
                    $inner = ($b['heading'] !== '' ? '<h2>' . self::e($b['heading']) . '</h2>' : '') . '<div class="pb-tablewrap"><table class="pb-table">';
                    if ($b['head'] !== '') {
                        $inner .= '<thead><tr>' . implode('', array_map(static fn ($c) => '<th>' . self::e(trim($c)) . '</th>', explode('|', $b['head']))) . '</tr></thead>';
                    }
                    $inner .= '<tbody>';
                    foreach ($b['rows'] as $r) {
                        $inner .= '<tr>' . implode('', array_map(static fn ($c) => '<td>' . self::e(trim($c)) . '</td>', explode('|', $r))) . '</tr>';
                    }
                    $inner .= '</tbody></table></div>';
                    break;
                case 'plans':
                case 'contact':
                    $inner = ($b['heading'] !== '' ? '<h2>' . self::e($b['heading']) . '</h2>' : '') . ($dataRenderer ? $dataRenderer($t, $b) : '<p class="hint">این بخش در صفحه‌ی منتشرشده به‌صورت خودکار از اطلاعات سایت پر می‌شود.</p>');
                    break;
            }
            if (isset($b['bg']) && $b['bg'] !== 'none') {
                $cls .= ' pb-bg-' . $b['bg'];
            }
            if (($b['align'] ?? '') === 'center') {
                $cls .= ' pb-al-center';
            }
            if (($b['width'] ?? 'normal') !== 'normal') {
                $cls .= ' pb-w-' . $b['width'];
            }
            $anc = !empty($b['anchor']) ? ' id="' . self::e($b['anchor']) . '"' : '';
            $h .= '<section class="' . $cls . '"' . $anc . '><div class="pb-in">' . $inner . '</div></section>';
        }
        return $h;
    }

    /** HTML بلوک‌های خودکار از داده‌ی واقعی سایت (همه‌ی مقادیر escape می‌شوند). */
    public static function dataHtml(string $kind, array $b, int $cid): string
    {
        if ($kind === 'plans') {
            $plans = array_slice(\App\Services\SiteService::plans($cid), 0, (int) ($b['limit'] ?? 6));
            if (!$plans) {
                return '<p class="hint">هنوز طرح فعالی ثبت نشده است.</p>';
            }
            $h = '<div class="pb-grid">';
            foreach ($plans as $p) {
                $h .= '<div class="pb-card"><h3>' . self::e((string) $p['name']) . '</h3><p><strong>' . self::e(fa((string) $p['months'])) . '</strong> ماهه · نرخ سالانه ' . self::e(fa((string) $p['annual_rate_percent'])) . '٪</p>'
                    . '<p class="hint">تا ' . self::e(fa(number_format((int) $p['max_amount']))) . ' ریال</p><a class="btn btn--secondary btn--sm" href="/apply">درخواست</a></div>';
            }
            return $h . '</div>';
        }
        if ($kind === 'contact') {
            $c = \App\Services\SiteContent::get($cid);
            $rows = [['phone', 'تلفن', $c['phone'] ?? ''], ['mail', 'ایمیل', $c['email'] ?? ''], ['pin', 'نشانی', $c['address'] ?? '']];
            $h = '<ul class="pb-contact">';
            foreach ($rows as [$ic, $l, $v]) {
                if ($v !== '') {
                    $h .= '<li>' . icon($ic, 20) . '<span><small>' . self::e($l) . '</small><bdi>' . self::e((string) $v) . '</bdi></span></li>';
                }
            }
            return $h . '</ul>';
        }
        return '';
    }
}
