<?php
declare(strict_types=1);

namespace App\\Modules\\Site;

use App\\Core\\Controller;
use App\\Core\\Database as DB;
use App\\Services\\UpdateService;

/** گزارش فقط‌خواندنی سلامت برنامه و میزبان؛ بدون اجرای فرمان سیستم یا نمایش اسرار محیطی. */
final class SystemHealthController extends Controller
{
    private function readableBytes(int|float|false $bytes): string
    {
        if ($bytes === false || $bytes < 0) return 'نامشخص';
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $n = (float) $bytes;
        $i = 0;
        while ($n >= 1024 && $i < count($units) - 1) { $n /= 1024; $i++; }
        return number_format($n, $i === 0 ? 0 : 1) . ' ' . $units[$i];
    }

    private function check(string $label, bool $ok, string $detail): array
    {
        return ['label' => $label, 'ok' => $ok, 'detail' => $detail];
    }

    public function index(): void
    {
        $checks = [];
        $checks[] = $this->check('نسخه برنامه', true, \\App\\Core\\Version::CURRENT);
        $checks[] = $this->check('نسخه PHP', version_compare(PHP_VERSION, '8.1.0', '>='), PHP_VERSION);
        $checks[] = $this->check('افزونه ZIP', class_exists(\\ZipArchive::class), class_exists(\\ZipArchive::class) ? 'فعال' : 'غیرفعال');
        $checks[] = $this->check('افزونه cURL', function_exists('curl_init'), function_exists('curl_init') ? 'فعال' : 'غیرفعال');
        $checks[] = $this->check('OpenSSL', extension_loaded('openssl'), extension_loaded('openssl') ? OPENSSL_VERSION_TEXT : 'غیرفعال');
        $opcache = function_exists('opcache_get_status') ? @opcache_get_status(false) : false;\n        $checks[] = $this->check('OPcache', is_array($opcache), is_array($opcache) ? 'فعال' : 'غیرفعال یا در دسترس نیست');

        $dbOk = false;
        $dbDetail = 'اتصال برقرار نشد';
        try { DB::scalar('SELECT 1'); $dbOk = true; $dbDetail = 'اتصال و اجرای پرس‌وجوی آزمایشی موفق'; }
        catch (\\Throwable $e) { $dbDetail = 'خطا در اتصال؛ جزئیات فنی در لاگ سرور ثبت می‌شود.'; }
        $checks[] = $this->check('پایگاه داده', $dbOk, $dbDetail);

        $paths = [
            'پوشه برنامه' => BASE_PATH . '/app',
            'پوشه ذخیره‌سازی' => BASE_PATH . '/storage',
            'پوشه بسته‌های به‌روزرسانی' => BASE_PATH . '/storage/updates',
        ];
        foreach ($paths as $label => $path) {
            $exists = is_dir($path);
            $writable = $exists && is_writable($path);
            $checks[] = $this->check($label, $writable, !$exists ? 'پوشه وجود ندارد' : ($writable ? 'قابل نوشتن' : 'فقط خواندنی'));
        }

        $free = @disk_free_space(BASE_PATH);
        $total = @disk_total_space(BASE_PATH);
        $disk = ['free' => $this->readableBytes($free), 'total' => $this->readableBytes($total), 'percent' => ($free !== false && $total > 0) ? max(0, min(100, (int) round((1 - $free / $total) * 100))) : null];

        $memory = ['limit' => (string) ini_get('memory_limit'), 'peak' => $this->readableBytes(memory_get_peak_usage(true))];
        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
        $loadText = is_array($load) ? implode(' / ', array_map(static fn($v) => number_format((float) $v, 2), $load)) : 'در دسترس نیست';
        $updateEnabled = UpdateService::enabled();
        $signing = UpdateService::signingRequired();
        $checks[] = $this->check('به‌روزرسانی از پنل', $updateEnabled, $updateEnabled ? 'فعال' : 'غیرفعال');
        $checks[] = $this->check('الزام امضای بسته', $signing, $signing ? 'فعال' : 'غیرفعال؛ توصیه می‌شود کلید امضا تنظیم شود');

        $okCount = count(array_filter($checks, static fn($c) => $c['ok']));
        $this->view('system-health/index', [
            'title' => 'سلامت سرور و سامانه',
            'checks' => $checks,
            'okCount' => $okCount,
            'totalChecks' => count($checks),
            'disk' => $disk,
            'memory' => $memory,
            'loadText' => $loadText,
            'phpSapi' => PHP_SAPI,
            'timezone' => date_default_timezone_get(),
            'serverTime' => date('Y-m-d H:i:s T'),
        ], 'updates');
    }
}
