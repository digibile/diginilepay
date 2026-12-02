<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    private static array $old = [];

    public static function old(string $key, string $default = ''): string
    {
        $v = self::$old[$key] ?? $default;
        return is_scalar($v) ? (string) $v : $default;
    }

    /** @var array<string,string> خطای هر فیلد (نام فیلد => پیام) برای نمایش قرمز کنار همان کادر */
    public static array $ferr = [];

    public static function ferr(string $key): string
    {
        return (string) (self::$ferr[$key] ?? '');
    }

    public static function oldArray(string $key): array
    {
        $v = self::$old[$key] ?? [];
        return is_array($v) ? $v : [];
    }

    /**
     * @param string $view  مسیر نسبی داخل resources/views بدون پسوند
     * @param array  $data  متغیرهای قالب
     * @param string $page  نام صفحه؛ CSS اختصاصی assets/css/pages/{page}.css بارگذاری می‌شود
     */
    public static function render(string $view, array $data, string $page, string $layout = 'app'): void
    {
        self::$old = $_SESSION['_old'] ?? [];
        self::$ferr = is_array($_SESSION['_ferr'] ?? null) ? $_SESSION['_ferr'] : [];
        unset($_SESSION['_old'], $_SESSION['_ferr']);

        $file = BASE_PATH . '/resources/views/' . $view . '.php';
        extract($data, EXTR_SKIP);
        ob_start();
        require $file;
        $content = ob_get_clean();

        $flashes = Session::pullFlash();
        $path = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/') ?: '/';
        $menu = $layout === 'app' ? Menu::forUser($path) : [];
        $title = $data['title'] ?? 'دیجی بایل پی';
        ob_start();
        require BASE_PATH . '/resources/layouts/' . $layout . '.php';
        echo self::latinDigits((string) ob_get_clean());
    }

    /** ارقام فارسی/عربی در متن صفحه (نه داخل script/style) به لاتین تبدیل می‌شود تا ارقام در کل رابط یکدست باشد. */
    public static function latinDigits(string $html): string
    {
        if (!preg_match('/[۰-۹٠-٩]/u', $html)) {
            return $html;
        }
        $parts = preg_split('#(<script\b.*?</script>|<style\b.*?</style>)#si', $html, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$html];
        foreach ($parts as $i => $p) {
            if ($i % 2 === 0) {
                $parts[$i] = Fields::digits($p);
            }
        }
        return implode('', $parts);
    }

    /** نمایش یک partial مثل صفحه‌بندی */
    public static function partial(string $name, array $data = []): void
    {
        extract($data, EXTR_SKIP);
        require BASE_PATH . '/resources/views/components/' . $name . '.php';
    }
}
