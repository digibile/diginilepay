<?php
declare(strict_types=1);

namespace App\Core;

final class App
{
    public static function run(): void
    {
        // Serve versioned assets directly from the application tree before session and page headers.
        if (\\App\\Modules\\Site\\AssetServer::matches($_SERVER['REQUEST_URI'] ?? '')) {
            header('X-Frame-Options: DENY');
            \\App\\Modules\\Site\\AssetServer::serve($_SERVER['REQUEST_URI'] ?? '');
            return;
        }
        header('X-Frame-Options: DENY');
        header('X-Content-Type-Options: nosniff');
        header('Referrer-Policy: same-origin');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; frame-ancestors 'none'; form-action 'self'");

        header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=(), usb=()');
        header('Cross-Origin-Opener-Policy: same-origin');
        header('Cross-Origin-Resource-Policy: same-origin');
        header('X-Permitted-Cross-Domain-Policies: none');
        if ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')) {
            header('Strict-Transport-Security: max-age=15552000; includeSubDomains');
        }

        ob_start([self::class, 'latinDigitsFilter']);
        Session::start();
        // صفحه‌های پس از ورود (کارکنان یا مشتری) هرگز کش نشوند؛ با دکمه‌ی «بازگشت» پس از خروج نمایش داده نمی‌شوند
        if (self::loggedIn() || !empty($_SESSION['portal_cid'])) {
            header('Cache-Control: no-store, private');
            header('Pragma: no-cache');
        }
        $_GET = self::normalize($_GET);
        $_POST = self::normalize($_POST);

        $router = new Router();
        (require BASE_PATH . '/routes/web.php')($router);

        try {
            $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
        } catch (HttpException $e) {
            self::error($e->status);
        } catch (\Throwable $e) {
            @file_put_contents(
                BASE_PATH . '/storage/logs/app.log',
                sprintf("[%s] %s in %s:%d\n", date('c'), $e->getMessage(), $e->getFile(), $e->getLine()),
                FILE_APPEND
            );
            if (Env::get('APP_DEBUG') === '1') {
                http_response_code(500);
                echo '<pre>' . htmlspecialchars((string) $e) . '</pre>';
                return;
            }
            self::error(500);
        }
    }

    /** اگر دیتابیس در دسترس نباشد، صفحه‌ی خطا نباید خودش خطا بدهد. */
    private static function loggedIn(): bool
    {
        try {
            return Auth::check();
        } catch (\Throwable) {
            return false;
        }
    }

    private static function error(int $status): void
    {
        http_response_code($status);
        $known = [403, 404, 413, 419, 500];
        $view = in_array($status, $known, true) ? 'errors/' . $status : 'errors/404';
        $layout = self::loggedIn() ? 'app' : 'auth';
        View::render($view, ['title' => 'خطا'], 'error', $layout);
    }

    /** فیلدهایی که ارقام فارسی/عربی آن‌ها به لاتین تبدیل می‌شود؛ متن آزاد (نام‌ها، رمز) دست‌نخورده می‌ماند */
    private const NUMERIC_FIELDS = [
        'national_code', 'mobile', 'credit_limit', 'amount', 'months', 'annual_rate_percent', 'fee_percent', 'late_fee_daily_percent',
        'min_amount', 'max_amount', 'page', 'q', 'customer_id', 'plan_id', 'role_id', 'parent_id', 'merchant_id', 'product_id',
        'from', 'to', 'min', 'max', 'credit_min', 'credit_max', 'debt_min', 'debt_max', 'un_min', 'un_max', 'user_id', 'statement_date', 'statement_balance', 'until', 'issue_date', 'due_date', 'no_from', 'no_to', 'requested_amount', 'plan_id', 'plan', 'commission_percent', 'price', 'stock', 'qty', 'debit', 'credit', 'entry_date', 'promise_date', 'account_id', 'code', 'sku',
    ];

    /** فیلتر نهایی: ارقام فارسی/عربی در HTML (بیرون از script/style) به لاتین تبدیل می‌شوند */
    public static function latinDigitsFilter(string $buf): string
    {
        foreach (headers_list() as $h) {
            if (stripos($h, 'content-type:') === 0 && stripos($h, 'text/html') === false) {
                return $buf;
            }
        }
        if (!preg_match('/[\x{06F0}-\x{06F9}\x{0660}-\x{0669}]/u', $buf)) {
            return $buf;
        }
        $parts = preg_split('#(<script\b.*?</script>|<style\b.*?</style>)#isu', $buf, -1, PREG_SPLIT_DELIM_CAPTURE);
        if ($parts === false) {
            return $buf;
        }
        foreach ($parts as $i => $p) {
            if ($i % 2 === 0) {
                $parts[$i] = Fields::digits($p);
            }
        }
        return implode('', $parts);
    }

    private static function normalize(array $in, bool $force = false): array
    {
        $map = [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4', '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ];
        $out = [];
        foreach ($in as $k => $v) {
            $numeric = $force || in_array($k, self::NUMERIC_FIELDS, true);
            if (is_array($v)) {
                $out[$k] = self::normalize($v, $numeric);
            } elseif (is_string($v) && $numeric) {
                $out[$k] = strtr($v, $map);
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
