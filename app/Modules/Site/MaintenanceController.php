<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Controller;

/**
 * نگهداری: پاک‌کردن کش و عیب‌یابی نسخه. عمداً کلاس جداست تا بسته‌های به‌روزرسانی که مسیر تازه می‌افزایند
 * با کنترلر در حال اجرای به‌روزرسانی (که در حافظه قدیمی است) تداخل نکنند.
 */
final class MaintenanceController extends Controller
{
    /** پاک‌کردن کش: OPcache، شماره‌ی نسخه‌ی فایل‌های css/js و دستور پاک‌سازی کش LiteSpeed. */
    public function clear(): void
    {
        $done = [];
        if (function_exists('opcache_reset') && @opcache_reset()) {
            $done[] = 'OPcache پی‌اچ‌پی';
        }
        $synced = self::syncAssets();
        if ($synced['copied'] > 0) {
            $done[] = 'کپی فایل‌های ظاهر در ' . $synced['target'] . ' (' . $synced['copied'] . ' فایل)';
        }
        $bust = BASE_PATH . '/storage/asset-bust.txt';
        if (@file_put_contents($bust, (string) time()) !== false) {
            $done[] = 'نسخه‌ی فایل‌های ظاهر (css/js)';
        }
        header('X-LiteSpeed-Purge: *');
        \App\Core\Audit::log('system.clear_cache', 'system', 0, ['done' => $done]);
        $this->flash('success', 'کش پاک شد' . ($done ? ': ' . implode('، ', $done) : '') . '. اگر هنوز نسخه‌ی قدیمی را می‌بینید، کش مرورگر را هم پاک کنید (یا در تب ناشناس باز کنید) و در صورت داشتن Cloudflare از آنجا Purge بزنید.');
        $ref = (string) parse_url((string) ($_SERVER['HTTP_REFERER'] ?? ''), PHP_URL_PATH);
        $this->redirect($ref !== '' && str_starts_with($ref, '/') && !str_starts_with($ref, '//') ? $ref : '/updates');
    }

    /** نسخه‌ی نصب‌شده را برای عیب‌یابی نشان می‌دهد (بدون اطلاعات حساس). */
    public function version(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $css = dirname(__DIR__, 3) . '/public/assets/css/pages/site.css';
        echo json_encode(['version' => \App\Core\Version::CURRENT, 'site_css_bytes' => is_file($css) ? filesize($css) : null, 'site_css_has_new_mobile' => is_file($css) && str_contains((string) file_get_contents($css), '۱.۰.۶۱'), 'time' => date('c')], JSON_UNESCAPED_UNICODE);
        exit;
    }

    /**
     * چیدمان «dbp + public_html جدا»: public_html/assets یک کپی جداست و با به‌روزرسانی عوض نمی‌شود.
     * فایل‌های تغییرکرده را از public/assets برنامه به ریشه‌ی وب (DOCUMENT_ROOT یا PUBLIC_MIRROR) هم کپی می‌کند.
     * @return array{copied:int,target:string,failed:list<string>}
     */
    public static function syncAssets(): array
    {
        $out = ['copied' => 0, 'target' => '', 'failed' => []];
        $src = realpath(BASE_PATH . '/public/assets');
        $docroot = rtrim((string) \App\Core\Env::get('PUBLIC_MIRROR', '') ?: (string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $dst = $docroot !== '' ? realpath($docroot . '/assets') : false;
        if (!$src || !$dst || $dst === $src || !is_dir($dst)) {
            return $out;
        }
        $out['target'] = $dst;
        $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($src, \FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if (!$f->isFile()) {
                continue;
            }
            $rel = substr($f->getPathname(), strlen($src) + 1);
            $to = $dst . '/' . $rel;
            if (is_file($to) && md5_file($to) === md5_file($f->getPathname())) {
                continue;
            }
            if ((!is_dir(dirname($to)) && !@mkdir(dirname($to), 0755, true)) || !@copy($f->getPathname(), $to)) {
                $out['failed'][] = $rel;
                continue;
            }
            @chmod($to, 0644);
            $out['copied']++;
        }
        return $out;
    }

    public function sync(): void
    {
        $r = self::syncAssets();
        if ($r['target'] === '') {
            $this->flash('success', 'پوشه‌ی assets جداگانه‌ای در ریشه‌ی وب پیدا نشد؛ چیدمان شما یکپارچه است و نیازی به همگام‌سازی نیست.');
        } elseif ($r['failed']) {
            $this->flash('error', 'همگام‌سازی ناقص ماند. این فایل‌ها قابل‌نوشتن نبودند: ' . implode('، ', array_slice($r['failed'], 0, 6)));
        } else {
            $this->flash('success', 'همگام‌سازی انجام شد: ' . $r['copied'] . ' فایل در ' . $r['target'] . ' به‌روز شد.');
        }
        $this->redirect('/updates');
    }

    /** مقایسه‌ی فایل‌های روی دیسک با فهرست SHA-256 همین نسخه (app/Core/files.json) تا نصب ناقص یا فایل قدیمی پیدا شود. */
    public function verify(): void
    {
        $mf = BASE_PATH . '/app/Core/files.json';
        $list = is_file($mf) ? json_decode((string) file_get_contents($mf), true) : null;
        if (!is_array($list)) {
            $this->flash('error', 'فهرست فایل‌های این نسخه (app/Core/files.json) پیدا نشد.');
            $this->redirect('/updates');
        }
        $bad = [];
        foreach ($list as $rel => $hash) {
            $f = BASE_PATH . '/' . $rel;
            if (!is_file($f)) {
                $bad[] = $rel . ' (نیست)';
            } elseif (!hash_equals((string) $hash, hash_file('sha256', $f))) {
                $bad[] = $rel . ' (قدیمی/تغییرکرده)';
            }
        }
        $web = '';
        $docroot = rtrim((string) ($_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
        $own = BASE_PATH . '/public/assets/css/pages/site.css';
        $copy = $docroot . '/assets/css/pages/site.css';
        if ($docroot !== '' && is_file($copy) && realpath($copy) !== realpath($own) && is_file($own) && md5_file($copy) !== md5_file($own)) {
            $web = ' هشدار: public_html/assets کپی قدیمی دارد؛ دکمه‌ی «همگام‌سازی فایل‌های ظاهر» را بزنید (آدرس‌های نسخه‌دار این را دور می‌زنند).';
        }
        $this->flash($bad ? 'error' : 'success', ($bad
            ? count($bad) . ' از ' . count($list) . ' فایل با نسخه‌ی ' . \App\Core\Version::CURRENT . ' نمی‌خواند: ' . implode('، ', array_slice($bad, 0, 8)) . (count($bad) > 8 ? ' …' : '') . ' — بسته‌ی «کامل» را دوباره نصب کنید.'
            : 'همه‌ی ' . count($list) . ' فایل برنامه با نسخه‌ی ' . \App\Core\Version::CURRENT . ' یکی است.') . $web);
        $this->redirect('/updates');
    }
}
