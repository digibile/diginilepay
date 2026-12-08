<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Core\Env;
use App\Core\Migrator;
use App\Core\UserError;

/**
 * نصب بسته‌ی به‌روزرسانی (ZIP) از پنل مدیریت، با کنترل کامل و لاگ.
 *
 * قالب بسته:  manifest.json  +  manifest.sig (اختیاری ولی توصیه‌شده)  +  payload/<مسیر نسبی فایل‌ها>
 *   manifest: {"name","version","description","created_at","files":{"مسیر":"sha256"},"delete":["مسیر"]}
 *   manifest.sig = HMAC-SHA256(بایت‌های manifest.json, UPDATE_SIGNING_KEY)  (اگر کلید در .env باشد، الزامی است)
 * مراحل: بررسی ساختار و امضا ← مقایسه‌ی هش ← بررسی نحو PHP (بدون اجرای کد) ← پشتیبان ← کپی ← اجرای مهاجرت‌ها ← بازگردانی خودکار فایل‌ها در صورت خطا.
 * محدودیت: مهاجرت‌های دیتابیس برگشت‌پذیر نیستند (DDL در MySQL تراکنشی نیست)؛ پیش از نصب از دیتابیس پشتیبان بگیرید.
 * این مسیر اجرای کد روی سرور است؛ فقط با UPDATE_ENABLED=1 در .env، مجوز system.update و تأیید رمز کاربر فعال می‌شود.
 */
final class UpdateService
{
    public const MAX_ZIP = 5000 * 1024 * 1024;

    /** سقف حجم بسته در برنامه: پیش‌فرض ۵۰۰۰ مگابایت؛ با UPDATE_MAX_MB در .env قابل تغییر است (حداکثر ۵۰۰۰). آپلود تکه‌ای به سقف PHP وابسته نیست. */
    public static function maxZip(): int
    {
        $mb = (int) (self::limits()['max_mb'] ?? Env::get('UPDATE_MAX_MB', '5000'));
        return ($mb >= 1 ? min($mb, 5000) : 5000) * 1024 * 1024;
    }

    public const LIMIT_DEFAULTS = ['max_mb' => 5000, 'php_upload_mb' => 256, 'memory_mb' => 512, 'exec_s' => 3600];

    /** تنظیمات حجم که از پنل ذخیره شده (storage/updates/limits.json) @return array<string,int> */
    public static function limits(): array
    {
        $f = self::dir() . '/limits.json';
        $j = is_file($f) ? json_decode((string) @file_get_contents($f), true) : null;
        return is_array($j) ? array_map('intval', $j) : [];
    }

    /** @return array<string,int> تنظیمات فعلی با پیش‌فرض‌ها */
    public static function limitsEffective(): array
    {
        return self::limits() + ['max_mb' => (int) (self::maxZip() >> 20)] + self::LIMIT_DEFAULTS;
    }

    /** @param array<string,mixed> $in @return array{ok:bool,errors:list<string>,written:list<string>} اعتبارسنجی + ذخیره + نوشتن .user.ini */
    public static function saveLimits(array $in): array
    {
        $rng = ['max_mb' => [1, 5000, 'سقف بسته‌ی بروزرسانی'], 'php_upload_mb' => [1, 4096, 'سقف آپلود PHP'], 'memory_mb' => [128, 4096, 'حافظه‌ی PHP'], 'exec_s' => [30, 3600, 'زمان اجرا (ثانیه)']];
        $v = [];
        $errors = [];
        foreach ($rng as $k => [$lo, $hi, $label]) {
            $raw = trim(\App\Core\Fields::digits((string) ($in[$k] ?? '')));
            if (!preg_match('/^\d{1,5}$/', $raw) || (int) $raw < $lo || (int) $raw > $hi) {
                $errors[] = $label . ': عددی بین ' . $lo . ' و ' . $hi . ' وارد کنید.';
            }
            $v[$k] = (int) $raw;
        }
        if ($errors) {
            return ['ok' => false, 'errors' => $errors, 'written' => []];
        }
        file_put_contents(self::dir() . '/limits.json', json_encode($v), LOCK_EX);
        $ini = "; ساخته‌شده از پنل (به‌روزرسانی ← تنظیمات حجم آپلود). روی PHP-FPM/CGI اعمال می‌شود؛ تا ۵ دقیقه ممکن است طول بکشد.\n"
            . 'upload_max_filesize = ' . $v['php_upload_mb'] . "M\npost_max_size = " . ($v['php_upload_mb'] + 8) . "M\n"
            . 'memory_limit = ' . $v['memory_mb'] . "M\nmax_execution_time = " . $v['exec_s'] . "\nmax_input_time = " . $v['exec_s'] . "\n";
        $written = [];
        foreach (array_unique([BASE_PATH . '/public/.user.ini', BASE_PATH . '/.user.ini']) as $f) {
            if ((is_file($f) ? is_writable($f) : is_writable(dirname($f))) && @file_put_contents($f, $ini, LOCK_EX) !== false) {
                $written[] = str_replace(BASE_PATH . '/', '', $f);
            }
        }
        return ['ok' => true, 'errors' => [], 'written' => $written];
    }

    /** مقدار ini مثل «64M» / «1G» / «512K» به بایت؛ 0 یا -1 = نامحدود */
    public static function iniBytes(string $v): int
    {
        $v = trim($v);
        if ($v === '' || $v === '-1' || $v === '0') {
            return PHP_INT_MAX;
        }
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) {
            'g' => $n << 30,
            'm' => $n << 20,
            'k' => $n << 10,
            default => $n,
        };
    }

    /** سقف واقعی آپلود در PHP = کمینه‌ی upload_max_filesize و post_max_size (بایت) */
    public static function phpLimit(): int
    {
        return min(self::iniBytes((string) ini_get('upload_max_filesize')), self::iniBytes((string) ini_get('post_max_size')));
    }

    /** اندازه‌ی هر تکه در آپلود تکه‌ای: حداکثر ۲ مگابایت و کمتر از سقف PHP (بایت) */
    public static function chunkBytes(): int
    {
        $php = self::phpLimit();
        if ($php >= PHP_INT_MAX / 2) {
            return 2 * 1024 * 1024;
        }
        // Keep multipart overhead well below post_max_size; never return a chunk
        // larger than the actual PHP request limit.
        return max(8 * 1024, min(2 * 1024 * 1024, (int) floor($php * 0.60)));
    }

    /** تعداد تکه‌های لازم برای اندازه‌ی مشخص؛ تابع خالص برای آزمون و اعتبارسنجی سمت سرور. */
    public static function expectedChunkCount(int $totalBytes, int $chunkBytes): int
    {
        if ($totalBytes < 1 || $chunkBytes < 1) return 0;
        return intdiv($totalBytes + $chunkBytes - 1, $chunkBytes);
    }

    /** اندازه‌ی دقیق تکه‌ی شماره‌دار؛ برای اندیس خارج از محدوده صفر برمی‌گرداند. */
    public static function expectedChunkSize(int $totalBytes, int $chunkBytes, int $index): int
    {
        $count = self::expectedChunkCount($totalBytes, $chunkBytes);
        if ($count < 1 || $index < 0 || $index >= $count) return 0;
        return min($chunkBytes, $totalBytes - ($index * $chunkBytes));
    }

    /** طرح آپلود معتبر است اگر تعداد تکه‌ها دقیقاً با اندازه‌ی کل فایل برابر باشد. */
    public static function validChunkPlan(int $totalBytes, int $chunkBytes, int $count): bool
    {
        return $count > 0 && self::expectedChunkCount($totalBytes, $chunkBytes) === $count;
    }

    /** فایل‌های ZIP گذاشته‌شده با FTP/File Manager در storage/updates/incoming @return list<array{name:string,size:int}> */
    public static function incoming(): array
    {
        $out = [];
        foreach (glob(self::dir('incoming') . '/*.zip') ?: [] as $f) {
            if (is_file($f) && preg_match('/^[A-Za-z0-9._\-]{1,100}\.zip$/', basename($f))) {
                $out[] = ['name' => basename($f), 'size' => (int) filesize($f)];
            }
        }
        return $out;
    }

    /** سقف مؤثر آپلود = کمینه‌ی سقف برنامه و سقف PHP (بایت) */
    public static function effectiveLimit(): int
    {
        return self::maxZip();
    }
    public const MAX_UNPACKED = 5000 * 1024 * 1024;
    // Per-entry caps keep ZipArchive reads below PHP memory limits while allowing a 5GB multi-file package.
    public const MAX_ENTRY_BYTES = 128 * 1024 * 1024;
    public const MAX_CODE_ENTRY_BYTES = 16 * 1024 * 1024;
    public const MAX_FILES = 2000;
    private const ROOTS = ['app/', 'resources/', 'routes/', 'public/assets/', 'database/migrations/', 'bin/', 'tests/', 'docs/'];
    private const EXACT = ['README.md', 'DEPLOY.md', 'CHANGELOG.md'];
    private const EXT = ['php', 'js', 'css', 'sql', 'md', 'json', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'woff2', 'txt', 'sh', 'bat', 'html'];

    public static function enabled(): bool
    {
        return Env::get('UPDATE_ENABLED') === '1';
    }

    private static function key(): string
    {
        return (string) Env::get('UPDATE_SIGNING_KEY', '');
    }

    public static function signingRequired(): bool
    {
        return strlen(self::key()) >= 32;
    }

    /** استخراج نسخه فقط از برچسب رسمی انتشار. */
    public static function releaseVersionFromTag(string $tag): ?string
    {
        return preg_match('/^diginilepay-v(\d+\.\d+\.\d+)-build-\d+$/', $tag, $m) ? $m[1] : null;
    }

    /** خواندن SHA-256 از فایل checksum با یا بدون نام فایل. */
    public static function checksumFromText(string $text): ?string
    {
        return preg_match('/^([a-f0-9]{64})(?:\s+[* ]?.*)?$/i', trim($text), $m)
            ? strtolower($m[1])
            : null;
    }

    /** فقط URL مستقیم asset از صفحه انتشار رسمی همین مخزن مجاز است. */
    public static function isOfficialReleaseAssetUrl(string $url): bool
    {
        $parts = parse_url($url);
        if (!is_array($parts)
            || ($parts['scheme'] ?? '') !== 'https'
            || strtolower((string) ($parts['host'] ?? '')) !== 'github.com'
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])
            || isset($parts['query']) || isset($parts['fragment'])) {
            return false;
        }
        return (bool) preg_match(
            '#^/digibile/diginilepay/releases/download/diginilepay-v\d+\.\d+\.\d+-build-\d+/diginilepay-\d+\.\d+\.\d+-update\.zip(?:\.sha256)?$#',
            (string) ($parts['path'] ?? '')
        );
    }

    /**
     * دریافت آخرین انتشار رسمی GitHub، کنترل SHA-256 و بررسی بسته بدون نصب.
     * این متد فقط بسته را به pending منتقل می‌کند؛ نصب همچنان به تأیید جداگانه مدیر نیاز دارد.
     *
     * @return array{ok:bool,token:string,version:string,tag:string,source_commit:string,sha256:string,asset_size:int,inspection:array}
     */
    public static function fetchLatestRelease(): array
    {
        if (!self::enabled()) {
            throw new \RuntimeException('به‌روزرسانی از پنل غیرفعال است (UPDATE_ENABLED=1).');
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('افزونه cURL برای دریافت انتشار رسمی فعال نیست.');
        }

        if (!self::signingRequired()) {
            throw new \RuntimeException('برای دریافت خودکار انتشار رسمی، ابتدا UPDATE_SIGNING_KEY معتبر با حداقل ۳۲ نویسه در تنظیمات سرور لازم است.');
        }

        $api = 'https://api.github.com/repos/digibile/diginilepay/releases/latest';
        $ch = curl_init($api);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPGET => true,
            CURLOPT_HTTPHEADER => [
                'Accept: application/vnd.github+json',
                'X-GitHub-Api-Version: 2022-11-28',
                'User-Agent: DigiNilePay-Official-Updater',
            ],
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        if (!is_string($body) || $status !== 200 || strlen($body) > 2 * 1024 * 1024) {
            throw new \RuntimeException('دریافت اطلاعات آخرین انتشار GitHub ناموفق بود (HTTP ' . $status . '). ' . ($error !== '' ? $error : ''));
        }
        $release = json_decode($body, true);
        if (!is_array($release) || !empty($release['draft']) || !empty($release['prerelease'])) {
            throw new \RuntimeException('پاسخ انتشار رسمی نامعتبر است یا انتشار آزمایشی/پیش‌نویس است.');
        }

        $tag = (string) ($release['tag_name'] ?? '');
        $version = self::releaseVersionFromTag($tag);
        if ($version === null) {
            throw new \RuntimeException('برچسب آخرین انتشار با الگوی نسخه رسمی DigiNilePay مطابقت ندارد.');
        }
        if (version_compare($version, \App\Core\Version::CURRENT) < 0) {
            throw new \RuntimeException('آخرین انتشار GitHub از نسخه نصب‌شده قدیمی‌تر است؛ برای جلوگیری از بازگشت ناخواسته متوقف شد.');
        }
        $assets = is_array($release['assets'] ?? null) ? $release['assets'] : [];
        $zipName = 'diginilepay-' . $version . '-update.zip';
        $sumName = $zipName . '.sha256';
        $zipAsset = null;
        $sumAsset = null;
        foreach ($assets as $asset) {
            if (($asset['name'] ?? '') === $zipName) $zipAsset = $asset;
            if (($asset['name'] ?? '') === $sumName) $sumAsset = $asset;
        }
        if (!is_array($zipAsset) || !is_array($sumAsset)) {
            throw new \RuntimeException('بسته نصب مستقیم یا فایل SHA-256 در آخرین انتشار پیدا نشد.');
        }
        $assetUrl = (string) ($zipAsset['browser_download_url'] ?? '');
        $sumUrl = (string) ($sumAsset['browser_download_url'] ?? '');
        foreach ([$assetUrl, $sumUrl] as $url) {
            if (!self::isOfficialReleaseAssetUrl($url)) {
                throw new \RuntimeException('نشانی فایل انتشار خارج از مخزن رسمی است؛ دریافت متوقف شد.');
            }
        }

        $size = (int) ($zipAsset['size'] ?? 0);
        if ($size < 100 || $size > self::maxZip()) {
            throw new \RuntimeException('حجم بسته انتشار از سقف مجاز این سرور بیشتر است.');
        }
        $expectedDigest = strtolower((string) ($zipAsset['digest'] ?? ''));
        if ($expectedDigest !== '' && !preg_match('/^sha256:[a-f0-9]{64}$/', $expectedDigest)) {
            throw new \RuntimeException('قالب هش ثبت‌شده برای فایل انتشار معتبر نیست.');
        }

        $id = bin2hex(random_bytes(12));
        $zipPath = self::dir('pending') . '/latest-' . $id . '.zip';
        $sumPath = self::dir('pending') . '/latest-' . $id . '.sha256';
        $download = static function (string $url, string $path, int $limit): int {
            $fp = @fopen($path, 'wb');
            if (!$fp) throw new \RuntimeException('ساخت فایل موقت دریافت انتشار ممکن نشد.');
            $written = 0;
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_FILE => $fp,
                CURLOPT_FOLLOWLOCATION => true,
                CURLOPT_MAXREDIRS => 4,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_CONNECTTIMEOUT => 20,
                CURLOPT_TIMEOUT => 3600,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'DigiNilePay-Official-Updater',
                CURLOPT_WRITEFUNCTION => static function ($curl, string $data) use ($fp, &$written, $limit): int {
                    $length = strlen($data);
                    if ($written + $length > $limit) return 0;
                    $n = fwrite($fp, $data);
                    if ($n === false) return 0;
                    $written += $n;
                    return $n;
                },
            ]);
            $ok = curl_exec($ch);
            $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $effective = (string) curl_getinfo($ch, CURLINFO_EFFECTIVE_URL);
            $host = strtolower((string) parse_url($effective, PHP_URL_HOST));
            $error = curl_error($ch);
            curl_close($ch);
            fclose($fp);
            if ($ok !== true || $status !== 200
                || !in_array($host, ['github.com', 'release-assets.githubusercontent.com', 'objects.githubusercontent.com'], true)) {
                @unlink($path);
                throw new \RuntimeException('دریافت امن فایل انتشار ناموفق بود (HTTP ' . $status . '). ' . ($error !== '' ? $error : ''));
            }
            return $written;
        };

        try {
            $download($sumUrl, $sumPath, 2048);
            $sumText = (string) @file_get_contents($sumPath);
            $expected = self::checksumFromText($sumText);
            if ($expected === null) {
                throw new \RuntimeException('فایل SHA-256 انتشار قالب معتبر ندارد.');
            }
            if ($expectedDigest !== '' && !hash_equals(substr($expectedDigest, 7), $expected)) {
                throw new \RuntimeException('هش فایل checksum با متادیتای GitHub یکسان نیست.');
            }

            $downloaded = $download($assetUrl, $zipPath, self::maxZip());
            if ($downloaded !== $size || (int) @filesize($zipPath) !== $size) {
                throw new \RuntimeException('اندازه بسته دریافت‌شده با اندازه ثبت‌شده در GitHub مطابقت ندارد.');
            }
            $actual = strtolower((string) @hash_file('sha256', $zipPath));
            if ($actual === '' || !hash_equals($expected, $actual)) {
                throw new \RuntimeException('SHA-256 بسته با فایل checksum انتشار مطابقت ندارد.');
            }

            $inspection = self::inspect($zipPath);
            if (empty($inspection['ok'])) {
                throw new \RuntimeException('اعتبارسنجی بسته آخرین انتشار ناموفق بود: ' . implode(' | ', array_slice($inspection['errors'] ?? [], 0, 8)));
            }
            $manifestVersion = (string) ($inspection['manifest']['version'] ?? '');
            $sourceCommit = strtolower((string) ($inspection['manifest']['source_commit'] ?? ''));
            $targetCommit = strtolower((string) ($release['target_commitish'] ?? ''));
            if ($manifestVersion !== $version || !preg_match('/^[a-f0-9]{40}$/', $sourceCommit)) {
                $pending = self::pendingPath((string) ($inspection['token'] ?? ''));
                if ($pending) @unlink($pending);
                throw new \RuntimeException('نسخه یا شناسه commit داخل بسته با انتشار رسمی قابل تطبیق نیست.');
            }
            if (preg_match('/^[a-f0-9]{40}$/', $targetCommit) && !hash_equals($targetCommit, $sourceCommit)) {
                $pending = self::pendingPath((string) ($inspection['token'] ?? ''));
                if ($pending) @unlink($pending);
                throw new \RuntimeException('commit داخل بسته با commit مقصد انتشار GitHub یکسان نیست.');
            }
            return [
                'ok' => true,
                'token' => (string) $inspection['token'],
                'version' => $version,
                'tag' => $tag,
                'source_commit' => $sourceCommit,
                'sha256' => $actual,
                'asset_size' => $size,
                'inspection' => $inspection,
            ];
        } finally {
            @unlink($zipPath);
            @unlink($sumPath);
        }
    }

    public static function dir(string $sub = ''): string
    {
        $d = BASE_PATH . '/storage/updates' . ($sub !== '' ? '/' . $sub : '');
        if (!is_dir($d)) {
            @mkdir($d, 0750, true);
        }
        return $d;
    }

    /** مسیر هدف مجاز است؟ (بدون traversal، بدون فایل مخفی/.env/storage) */
    public static function pathAllowed(string $p, bool $forDelete = false): bool
    {
        if (!preg_match('#^[A-Za-z0-9._\-/]{1,200}$#', $p) || str_contains($p, '..') || str_starts_with($p, '/') || str_contains($p, '//')) {
            return false;
        }
        foreach (explode('/', $p) as $seg) {
            if ($seg === '' || $seg[0] === '.') {
                return false;
            }
        }
        if ($p === 'public/index.php' || str_starts_with($p, 'storage/')) {
            return false;
        }
        if (str_starts_with($p, 'public/') && in_array(strtolower(pathinfo($p, PATHINFO_EXTENSION)), ['php', 'sh', 'bat', 'html'], true)) {
            return false;   // هیچ فایل اجرایی در ریشه‌ی وب نصب نمی‌شود (جلوگیری از وب‌شل)
        }
        if ($forDelete && str_starts_with($p, 'database/migrations/')) {
            return false;   // مهاجرت‌ها هرگز حذف نمی‌شوند
        }
        if (!in_array(strtolower(pathinfo($p, PATHINFO_EXTENSION)), self::EXT, true)) {
            return false;
        }
        if (in_array($p, self::EXACT, true)) {
            return true;
        }
        foreach (self::ROOTS as $r) {
            if (str_starts_with($p, $r)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Resolve an update path without following symlinks outside the application root.
     * The final target may not itself be a symlink.
     */
    private static function safeTarget(string $relative): ?string
    {
        $base = realpath(BASE_PATH);
        if ($base === false || !self::pathAllowed($relative)) {
            return null;
        }
        $parts = explode('/', $relative);
        $walk = $base;
        $last = array_pop($parts);
        foreach ($parts as $part) {
            $next = $walk . '/' . $part;
            if (is_link($next)) {
                return null;
            }
            if (is_dir($next)) {
                $real = realpath($next);
                if ($real === false || ($real !== $base && !str_starts_with($real, $base . DIRECTORY_SEPARATOR))) {
                    return null;
                }
                $walk = $real;
            } elseif (file_exists($next)) {
                return null;
            } else {
                $walk = $next;
            }
        }
        $target = $walk . '/' . $last;
        return is_link($target) ? null : $target;
    }

    /** سیاست نسخه: بسته قدیمی فقط برای تکمیل فایل‌های غایب مجاز است. */
    public static function modeAllowed(string $mode, string $packageVersion, string $installedVersion): bool
    {
        $cmp = version_compare($packageVersion, $installedVersion);
        return match ($mode) {
            'upgrade' => $cmp > 0,
            'repair', 'reinstall' => $cmp === 0,
            'reconcile' => $cmp <= 0,
            'downgrade' => false,
            default => false,
        };
    }

    /** تصمیم مستقل برای هر فایل بر اساس وضعیت واقعی مقصد. */
    public static function fileAction(string $mode, string $packageVersion, string $installedVersion, string $status): string
    {
        if ($mode === 'preview') {
            $cmp = version_compare($packageVersion, $installedVersion);
            $mode = $cmp > 0 ? 'upgrade' : ($cmp === 0 ? 'repair' : 'reconcile');
        }
        if ($status === 'same') return 'skip';
        if (!self::modeAllowed($mode, $packageVersion, $installedVersion)) return 'protect';
        if ($mode === 'reconcile' || version_compare($packageVersion, $installedVersion) < 0) {
            return $status === 'new' ? 'apply' : 'protect';
        }
        return in_array($mode, ['upgrade', 'repair', 'reinstall'], true) ? 'apply' : 'protect';
    }

    /** بسته قدیمی هرگز اجازه حذف فایل‌های فعلی را ندارد. */
    public static function shouldDeleteFiles(string $mode, string $packageVersion, string $installedVersion): bool
    {
        if ($mode === 'preview') {
            $cmp = version_compare($packageVersion, $installedVersion);
            $mode = $cmp > 0 ? 'upgrade' : ($cmp === 0 ? 'repair' : 'reconcile');
        }
        return $mode !== 'reconcile'
            && version_compare($packageVersion, $installedVersion) >= 0
            && self::modeAllowed($mode, $packageVersion, $installedVersion);
    }

    /** دستورهای حذف صریح داده/ساختار در migration جدید را پیش از نصب رد می‌کند. */
    public static function migrationIsSafe(string $path, string $contents): bool
    {
        if (!str_starts_with($path, 'database/migrations/')) {
            return true;
        }
        return !preg_match('/\\b(?:DROP\\s+TABLE|TRUNCATE(?:\\s+TABLE)?|DELETE\\s+FROM|DROP\\s+COLUMN|DROP\\s+DATABASE)\\b/i', $contents);
    }

    /** فقط مهاجرت‌های صریح همین بسته و ثبت‌نشده در schema_migrations اجرا می‌شوند. */
    public static function shouldRunMigrations(string $mode, string $packageVersion, string $installedVersion): bool
    {
        // Reconcile only fills missing files from an older package; its migrations
        // must never run against a newer installed database/application version.
        return $mode !== 'reconcile' && self::modeAllowed($mode, $packageVersion, $installedVersion);
    }

    /**
     * بررسی بدون نصب. فایل zip به storage/updates/pending/<token>.zip منتقل می‌شود.
     * @return array{ok:bool,errors:list<string>,warnings:list<string>,token:string,manifest:array,files:list<array{path:string,status:string,php:bool}>,migrations:list<string>,sha256:string,signed:bool}
     */
    public static function inspect(string $zipFile, ?string $token = null, string $mode = 'preview'): array
    {
        if (!in_array($mode, ['preview', 'upgrade', 'repair', 'reinstall', 'reconcile'], true)) $mode = 'preview';
        $res = ['ok' => false, 'errors' => [], 'warnings' => [], 'token' => '', 'manifest' => [], 'files' => [], 'migrations' => [], 'sha256' => '', 'signed' => false, 'mode' => $mode];
        $err = static function (string $m) use (&$res): array {
            $res['errors'][] = $m;
            return $res;
        };
        if (!class_exists(\ZipArchive::class)) {
            return $err('افزونه‌ی zip در PHP این سرور فعال نیست.');
        }
        $size = (int) @filesize($zipFile);
        if ($size < 100 || $size > self::maxZip()) {
            return $err('اندازه‌ی فایل نامعتبر است (حداکثر ' . (self::maxZip() >> 20) . ' مگابایت).');
        }
        if (file_get_contents($zipFile, false, null, 0, 2) !== 'PK') {
            return $err('فایل ZIP نیست.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($zipFile) !== true) {
            return $err('فایل ZIP باز نشد یا خراب است.');
        }
        try {
            if ($zip->numFiles < 2 || $zip->numFiles > self::MAX_FILES) {
                return $err('تعداد فایل‌های بسته نامعتبر است.');
            }
            $unpacked = 0;
            $payload = [];
            $seenEntries = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $st = $zip->statIndex($i);
                $n = (string) ($st['name'] ?? '');
                $entryBytes = (int) ($st['size'] ?? 0);
                if ($entryBytes > self::MAX_ENTRY_BYTES) {
                    $res['errors'][] = 'اندازه‌ی یک فایل داخل بسته از سقف ۱۲۸ مگابایت بیشتر است: ' . self::safe($n);
                    continue;
                }
                if (isset($seenEntries[$n])) {
                    $res['errors'][] = 'ورودی تکراری در ZIP مجاز نیست: ' . self::safe($n);
                    continue;
                }
                $seenEntries[$n] = true;
                if (str_ends_with($n, '/')) {
                    continue;
                }
                $unpacked += $entryBytes;
                $opsys = 0;
                $attributes = 0;
                if ($zip->getExternalAttributesIndex($i, $opsys, $attributes)
                    && (((($attributes >> 16) & 0170000) === 0120000))) {
                    $res['errors'][] = 'فایل پیوندی (symlink) در بسته مجاز نیست: ' . self::safe($n);
                    continue;
                }
                if ($n === 'manifest.json' || $n === 'manifest.sig') {
                    continue;
                }
                if (!str_starts_with($n, 'payload/')) {
                    $res['errors'][] = 'مسیر غیرمجاز در بسته: ' . self::safe($n);
                    continue;
                }
                $relative = substr($n, 8);
                if ((str_ends_with($relative, '.php') || str_ends_with($relative, '.sql')) && $entryBytes > self::MAX_CODE_ENTRY_BYTES) {
                    $res['errors'][] = 'اندازه‌ی فایل کد یا مهاجرت از سقف ۱۶ مگابایت بیشتر است: ' . self::safe($relative);
                    continue;
                }
                if ($relative === '' || isset($payload[$relative])) {
                    $res['errors'][] = 'مسیر فایل تکراری یا خالی در بسته: ' . self::safe($n);
                    continue;
                }
                $payload[$relative] = $i;
            }
            if ($unpacked > self::MAX_UNPACKED) {
                return $err('حجم بازشده‌ی بسته بیش از حد مجاز است.');
            }
            $raw = $zip->getFromName('manifest.json');
            $m = is_string($raw) && strlen($raw) < 500000 ? json_decode($raw, true) : null;
            if (!is_array($m)) {
                return $err('manifest.json یافت نشد یا نامعتبر است.');
            }
            $name = (string) ($m['name'] ?? '');
            $ver = (string) ($m['version'] ?? '');
            if ($name === '' || mb_strlen($name) > 80 || !preg_match('/^[0-9A-Za-z._\-]{1,30}$/', $ver)) {
                $res['errors'][] = 'نام (حداکثر 80 نویسه) یا نسخه (حروف لاتین/عدد، حداکثر 30) نامعتبر است.';
            }
            $res['manifest'] = ['name' => mb_substr($name, 0, 80), 'version' => $ver, 'description' => mb_substr((string) ($m['description'] ?? ''), 0, 500), 'created_at' => (string) ($m['created_at'] ?? ''), 'source_commit' => (string) ($m['source_commit'] ?? ''), 'source_ref' => mb_substr((string) ($m['source_ref'] ?? ''), 0, 120), 'release_notes' => (is_array($m['release_notes'] ?? null) ? $m['release_notes'] : []), 'delete' => []];
            $formatVersion = (int) ($m['format_version'] ?? 1);
            if ($formatVersion >= 2 && !preg_match('/^[a-f0-9]{40}$/i', (string) ($m['source_commit'] ?? ''))) {
                $res['errors'][] = 'بسته‌ی جدید فاقد شناسه‌ی معتبر commit منبع است؛ بسته قابل اعتماد نیست.';
            } elseif ($formatVersion < 2) {
                $res['warnings'][] = 'این بسته با قالب قدیمی ساخته شده و شناسه‌ی commit منبع ندارد؛ اصالت snapshot تاریخی آن قابل تأیید نیست.';
            }
            // بسته‌ی جدید باید Version.php را در payload و manifest داشته باشد؛
            // در غیر این صورت شماره نسخه قابل جعل است و نصب متوقف می‌شود.
            if ($formatVersion >= 2 && (!isset($m['files']['app/Core/Version.php']) || !isset($payload['app/Core/Version.php']))) {
                $res['errors'][] = 'بسته‌ی جدید باید app/Core/Version.php را هم در manifest و هم در payload داشته باشد.';
            }
            if (isset($m['files']['app/Core/Version.php']) && isset($payload['app/Core/Version.php'])) {
                $versionSource = (string) $zip->getFromIndex($payload['app/Core/Version.php']);
                if (!preg_match("~CURRENT\\s*=\\s*['\"]([^'\"]+)['\"]~", $versionSource, $vm) || $vm[1] !== $ver) {
                    $res['errors'][] = 'شماره‌ی نسخه‌ی manifest با app/Core/Version.php داخل ZIP یکسان نیست.';
                }
            }
            // امضا اجباری است؛ نبود کلید معتبر نیز باید fail-closed باشد.
            $sig = $zip->getFromName('manifest.sig');
            if (!self::signingRequired()) {
                $res['errors'][] = 'کلید امضای سرور (UPDATE_SIGNING_KEY) تنظیم نشده یا کمتر از ۳۲ نویسه است؛ نصب بسته متوقف شد.';
            } else {
                $calc = hash_hmac('sha256', (string) $raw, self::key());
                if (!is_string($sig) || !hash_equals($calc, trim($sig))) {
                    $res['errors'][] = 'امضای بسته با کلید سرور (UPDATE_SIGNING_KEY) نمی‌خواند؛ بسته معتبر نیست.';
                } else {
                    $res['signed'] = true;
                }
            }
            // فایل‌ها و هش‌ها
            $files = is_array($m['files'] ?? null) ? $m['files'] : [];
            $deletions = is_array($m['delete'] ?? null) ? $m['delete'] : [];
            if (count($files) > self::MAX_FILES || count($deletions) > self::MAX_FILES) {
                $res['errors'][] = 'تعداد فایل‌های تغییر یا حذف در manifest بیش از حد مجاز است.';
            }
            if (!$files && !$deletions) {
                $res['errors'][] = 'بسته فایلی ندارد.';
            }
            foreach ($files as $p => $h) {
                $p = (string) $p;
                if (!self::pathAllowed($p)) {
                    $res['errors'][] = 'مسیر غیرمجاز: ' . self::safe($p);
                    continue;
                }
                if (!isset($payload[$p])) {
                    $res['errors'][] = 'فایل در بسته نیست: ' . $p;
                    continue;
                }
                $data = (string) $zip->getFromIndex($payload[$p]);
                // جلوگیری از حذف/خالی‌کردن داده‌های موجود توسط migrationهای همراه بسته.
                // این بررسی قبل از هر نوشتن روی سرور انجام می‌شود.
                if (!self::migrationIsSafe($p, $data)) {
                    $res['errors'][] = 'مهاجرت دارای دستور مخرب حذف ساختار یا داده است و نصب آن مسدود شد: ' . self::safe($p);
                    continue;
                }
                if (!is_string($h) || !hash_equals(strtolower($h), hash('sha256', $data))) {
                    $res['errors'][] = 'هش فایل نمی‌خواند (بسته دستکاری یا خراب است): ' . $p;
                    continue;
                }
                if (str_ends_with($p, '.php')) {
                    try {
                        token_get_all($data, TOKEN_PARSE);
                    } catch (\ParseError $e) {
                        $res['errors'][] = 'خطای نحو PHP در ' . $p . ' (خط ' . $e->getLine() . '): ' . mb_substr($e->getMessage(), 0, 120);
                    }
                }
                $dest = self::safeTarget($p);
                if ($dest === null) {
                    $res['errors'][] = 'مسیر مقصد شامل پیوند نمادین یا مسیر خارج از ریشه‌ی برنامه است: ' . self::safe($p);
                    continue;
                }
                $status = !is_file($dest) ? 'new' : (hash_file('sha256', $dest) === hash('sha256', $data) ? 'same' : 'changed');
                $action = self::fileAction($mode, $ver, \App\Core\Version::CURRENT, $status);
                $displayStatus = $action === 'protect' ? 'protected' : $status;
                $res['files'][] = ['path' => $p, 'status' => $displayStatus, 'source_status' => $status, 'action' => $action, 'php' => str_ends_with($p, '.php')];
                if (str_starts_with($p, 'database/migrations/') && $action !== 'protect') {
                    $res['migrations'][] = basename($p);
                }
            }
            foreach ($payload as $p => $_) {
                if (!isset($files[$p])) {
                    $res['errors'][] = 'فایل اضافه‌ی بدون ثبت در manifest: ' . self::safe($p);
                }
            }
            $allowDeletes = self::shouldDeleteFiles($mode, $ver, \App\Core\Version::CURRENT);
            if (!$allowDeletes && !empty($m['delete'])) {
                $res['warnings'][] = 'فرمان‌های حذف بسته قدیمی نادیده گرفته شدند؛ فایل‌های فعلی سامانه حفظ می‌شوند.';
            }
            if ($allowDeletes) {
                foreach ((array) ($m['delete'] ?? []) as $d) {
                    $d = (string) $d;
                    if (!self::pathAllowed($d, true)) {
                        $res['errors'][] = 'مسیر حذف غیرمجاز: ' . self::safe($d);
                    } else {
                        $target = self::safeTarget($d);
                        if ($target === null) {
                            $res['errors'][] = 'مسیر حذف از ریشه‌ی برنامه خارج است یا پیوند نمادین دارد: ' . self::safe($d);
                        } elseif (is_file($target)) {
                            $res['manifest']['delete'][] = $d;
                        }
                    }
                }
            }
            $blockedMigrations = \App\Core\Migrator::blockedNames($res['migrations']);
            if ($blockedMigrations) {
                $res['warnings'][] = 'مهاجرت‌های قدیمی‌تر به دلیل ثبت مهاجرت جدیدتر اجرا نشدند تا ترتیب پایگاه داده به‌هم نخورد: ' . implode('، ', $blockedMigrations);
            }
            $res['migrations'] = \App\Core\Migrator::pendingNames($res['migrations']);
            if ($res['errors'] === [] && $mode !== 'preview') {
                $valid = self::modeAllowed($mode, $ver, \App\Core\Version::CURRENT);
                if (!$valid) {
                    $res['errors'][] = match ($mode) {
                        'upgrade' => 'برای ارتقا، نسخه‌ی بسته باید از نسخه‌ی نصب‌شده جدیدتر باشد.',
                        'repair' => 'تعمیر فقط برای همان نسخه‌ی نصب‌شده مجاز است.',
                        'reinstall' => 'تعمیر/نصب مجدد فقط برای همان نسخه مجاز است.',
                        'reconcile' => 'بسته قدیمی فقط برای تکمیل موارد نصب‌نشده قابل استفاده است.',
                        'downgrade' => 'بازگرداندن کد به نسخه قدیمی مسدود است.',
                        default => 'حالت نصب نامعتبر است.',
                    };
                }
            }
            if ($res['errors'] === [] && $mode === 'upgrade' && DB::scalar("SELECT 1 FROM system_updates WHERE name = ? AND version = ? AND status = 'applied'", [$name, $ver])) {
                $res['errors'][] = 'این نسخه قبلاً نصب شده است؛ برای همان نسخه، حالت «تعمیر» یا «نصب مجدد» را انتخاب کنید.';
            }
            if ($mode === 'preview' && preg_match('/^\\d+\\.\\d+\\.\\d+$/', $ver) && preg_match('/^\\d+\\.\\d+\\.\\d+$/', \App\Core\Version::CURRENT)) {
                $cmp = version_compare($ver, \App\Core\Version::CURRENT);
                if ($cmp === 0) $res['warnings'][] = 'این بسته هم‌نسخه‌ی نصب‌شده است؛ تعمیر یا نصب مجدد آن مجاز است.';
                if ($cmp < 0) $res['warnings'][] = 'این بسته قدیمی‌تر است؛ می‌توانید بازگشت نسخه یا نصب مجدد صریح را انتخاب کنید. مهاجرت‌های دیتابیس به عقب برنمی‌گردند.';
            }
            if ($res['errors'] === [] && !array_filter($res['files'], static fn ($f) => ($f['action'] ?? '') === 'apply') && !$res['manifest']['delete'] && !$res['migrations']) {
                $res['warnings'][] = 'هیچ فایل یا مهاجرت نصب‌نشده‌ای برای اعمال وجود ندارد؛ وضعیت فعلی حفظ می‌شود.';
            }
        } finally {
            $zip->close();
        }
        $res['sha256'] = (string) hash_file('sha256', $zipFile);
        if ($res['errors'] === []) {
            $res['ok'] = true;
            $res['token'] = $token ?? bin2hex(random_bytes(16));
            if ($token === null) {
                $dst = self::dir('pending') . '/' . $res['token'] . '.zip';
                if (!@copy($zipFile, $dst)) {
                    $res['ok'] = false;
                    $res['errors'][] = 'ذخیره‌ی موقت بسته ممکن نشد (دسترسی نوشتن storage/updates).';
                } else {
                    @chmod($dst, 0640);
                }
            }
        }
        return $res;
    }

    private static function safe(string $s): string
    {
        return mb_substr(preg_replace('/[^\x20-\x7E\x{0600}-\x{06FF}]/u', '?', $s) ?? '', 0, 120);
    }

    public static function pendingPath(string $token): ?string
    {
        if (!preg_match('/^[a-f0-9]{32}$/', $token)) {
            return null;
        }
        $p = self::dir('pending') . '/' . $token . '.zip';
        return is_file($p) ? $p : null;
    }

    /** مسیر قطعی آرشیو هر انتشار؛ این پوشه‌ها در پاکسازی موقت‌ها دخیل نیستند. */
    public static function releasePackagePath(int $id): string
    {
        return BASE_PATH . '/storage/updates/releases/' . max(0, $id) . '/package.zip';
    }

    /** @return array{ok:bool,id:int,log:list<string>,error:string} */
    public static function install(string $token, int $userId, string $mode = 'upgrade'): array
    {
        if (!in_array($mode, ['upgrade', 'repair', 'reinstall', 'reconcile'], true)) return ['ok' => false, 'id' => 0, 'log' => [], 'error' => 'حالت نصب نامعتبر است.'];
        $out = ['ok' => false, 'id' => 0, 'log' => [], 'error' => ''];
        if (!self::enabled()) {
            $out['error'] = 'به‌روزرسانی از پنل غیرفعال است (UPDATE_ENABLED=1 در .env).';
            return $out;
        }
        $zipPath = self::pendingPath($token);
        if ($zipPath === null) {
            $out['error'] = 'بسته‌ی بررسی‌شده پیدا نشد؛ دوباره آپلود کنید.';
            return $out;
        }
        $lockF = fopen(self::dir() . '/.lock', 'c');
        if (!$lockF || !flock($lockF, LOCK_EX | LOCK_NB)) {
            $out['error'] = 'یک به‌روزرسانی دیگر در حال اجراست.';
            return $out;
        }
        $id = 0;
        $log = [];
        $say = static function (string $m) use (&$log): void {
            $log[] = '[' . date('H:i:s') . '] ' . $m;
        };
        $backup = '';
        $touched = [];   // application path => existed(bool)
        $mirrorTouched = []; // public mirror path => existed(bool)
        try {
            $ins = self::inspect($zipPath, $token, $mode);   // بازبینی کامل درست پیش از نصب
            if (!$ins['ok']) {
                throw new UserError('بررسی نهایی ناموفق: ' . implode(' | ', $ins['errors']));
            }
            $m = $ins['manifest'];
            $releaseMeta = [
                'notes' => $m['release_notes'],
                'source_commit' => (string) ($m['source_commit'] ?? ''),
                'source_ref' => (string) ($m['source_ref'] ?? ''),
                'package_created_at' => (string) ($m['created_at'] ?? ''),
                'files' => array_merge(
                    array_values(array_map(static fn ($f) => [
                        'path' => $f['path'],
                        'status' => $f['status'],
                        'action' => $f['action'] ?? '',
                    ], $ins['files'])),
                    array_values(array_map(static fn ($path) => ['path' => (string) $path, 'status' => 'deleted', 'action' => 'delete'], $m['delete']))
                ),
            ];
            $id = DB::insert('INSERT INTO system_updates (name, version, description, release_notes_json, status, files_count, migrations, package_sha256, signed, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$m['name'], $m['version'], $m['description'], json_encode($releaseMeta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'running', count($ins['files']), implode(',', $ins['migrations']), $ins['sha256'], $ins['signed'] ? 1 : 0, $userId, date('Y-m-d H:i:s')]);
            // آرشیو اصلی پیش از هر تغییر عملیاتی ذخیره می‌شود؛ هرگز در پایان نصب حذف نمی‌شود.
            $releaseDir = self::dir('releases/' . $id);
            if (!is_dir($releaseDir) && !@mkdir($releaseDir, 0750, true) && !is_dir($releaseDir)) {
                throw new \RuntimeException('ساخت پوشه‌ی آرشیو انتشار ممکن نشد؛ نصب برای جلوگیری از انتشار بدون آرشیو متوقف شد.');
            }
            $archivePath = $releaseDir . '/package.zip';
            $archiveTemp = $archivePath . '.tmp-' . bin2hex(random_bytes(4));
            if (!@copy($zipPath, $archiveTemp) || !@rename($archiveTemp, $archivePath)) {
                @unlink($archiveTemp);
                throw new \RuntimeException('ذخیره‌ی دائمی بسته‌ی انتشار ناموفق بود؛ نصب تا رفع مشکل آرشیو آغاز نشد.');
            }
            if (!hash_equals($ins['sha256'], (string) @hash_file('sha256', $archivePath))) {
                @unlink($archivePath);
                throw new \RuntimeException('بررسی سلامت آرشیو دائمی ناموفق بود؛ نصب تا رفع مشکل ذخیره‌سازی متوقف شد.');
            }
            @chmod($archivePath, 0640);
            file_put_contents($releaseDir . '/manifest.json', json_encode($m, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT), LOCK_EX);
            file_put_contents($releaseDir . '/package.sha256', $ins['sha256'] . "  package.zip\n", LOCK_EX);
            $say("شروع عملیات «{$m['name']}» نسخه‌ی {$m['version']} با حالت {$mode} (بسته {$ins['sha256']})");
            $say($ins['signed'] ? 'امضای بسته تأیید شد.' : 'هشدار: بسته بدون امضا نصب می‌شود.');
            $say('بررسی هش و نحو PHP: همه‌ی ' . count($ins['files']) . ' فایل سالم است.');
            $dbBackup = BackupService::run(30, false);
            $say('پشتیبان دیتابیس پیش از تغییر ساخته شد: ' . basename($dbBackup['file']) . '؛ جدول‌ها: ' . $dbBackup['tables'] . '؛ ردیف‌ها: ' . $dbBackup['rows'] . '؛ حجم: ' . $dbBackup['bytes'] . ' بایت.');
            $zip = new \ZipArchive();
            $zip->open($zipPath);
            $backup = self::dir('backup') . '/' . $id;
            @mkdir($backup, 0750, true);
            $changes = array_values(array_filter($ins['files'], static fn ($f) => ($f['action'] ?? '') === 'apply'));
            $protected = count(array_filter($ins['files'], static fn ($f) => ($f['action'] ?? '') === 'protect'));
            if ($protected) $say($protected . ' فایل موجود به‌دلیل قدیمی‌بودن بسته حفظ شد و بازنویسی نشد.');
            // پشتیبان از فایل‌های موجود (و ثبت فهرست فایل‌های تازه)
            foreach ($changes as $f) {
                $touched[$f['path']] = is_file(BASE_PATH . '/' . $f['path']);
                if ($touched[$f['path']]) {
                    self::copyTo(BASE_PATH . '/' . $f['path'], $backup . '/files/' . $f['path']);
                }
            }
            foreach ($m['delete'] as $d) {
                $deleteTarget = self::safeTarget($d);
                if ($deleteTarget === null || !is_file($deleteTarget)) {
                    throw new \RuntimeException('فایل حذف برای پشتیبان‌گیری پیدا نشد یا مسیر امن نیست: ' . $d);
                }
                $touched[$d] = true;
                self::copyTo($deleteTarget, $backup . '/files/' . $d);
            }
            file_put_contents($backup . '/index.json', json_encode($touched, JSON_UNESCAPED_UNICODE));
            $mirrorCandidates = array_unique(array_merge(
                array_map(static fn ($f) => $f['path'], $changes),
                $m['delete']
            ));
            foreach ($mirrorCandidates as $p) {
                $mirror = self::mirrorTarget($p);
                if ($mirror === null) {
                    continue;
                }
                $mirrorTouched[$p] = is_file($mirror);
                if ($mirrorTouched[$p]) {
                    self::copyTo($mirror, $backup . '/mirror/' . substr($p, 7));
                }
            }
            file_put_contents($backup . '/mirror-index.json', json_encode($mirrorTouched, JSON_UNESCAPED_UNICODE));
            $say('پشتیبان فایل‌های برنامه و نسخه‌ی عمومی گرفته شد (' . count($touched) . ' + ' . count($mirrorTouched) . ' مسیر) در storage/updates/backup/' . $id);
            foreach ($changes as $f) {
                $data = (string) $zip->getFromName('payload/' . $f['path']);
                $dest = self::safeTarget($f['path']);
                if ($dest === null) {
                    throw new \RuntimeException('مسیر مقصد امن نیست یا شامل پیوند نمادین است: ' . $f['path']);
                }
                if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0755, true)) {
                    throw new \RuntimeException('ساخت پوشه ممکن نشد: ' . dirname($f['path']));
                }
                $tmp = $dest . '.upd' . bin2hex(random_bytes(3));
                if (file_put_contents($tmp, $data, LOCK_EX) === false || !@rename($tmp, $dest)) {
                    @unlink($tmp);
                    throw new \RuntimeException('نوشتن فایل ناموفق (دسترسی پوشه را بررسی کنید): ' . $f['path']);
                }
                $say(($f['status'] === 'new' ? 'تازه: ' : 'به‌روز: ') . $f['path']);
                self::mirrorAsset($f['path'], $data, $say);
            }
            $zip->close();
            foreach ($m['delete'] as $d) {
                $deleteTarget = self::safeTarget($d);
                if ($deleteTarget === null || (is_file($deleteTarget) && !@unlink($deleteTarget))) {
                    throw new \RuntimeException('حذف فایل ناموفق بود: ' . $d);
                }
                $mirror = self::mirrorTarget($d);
                if ($mirror !== null && is_file($mirror) && !@unlink($mirror)) {
                    throw new \RuntimeException('حذف نسخه‌ی عمومی فایل ناموفق بود: ' . $d);
                }
                $say('حذف: ' . $d);
            }
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            if (self::shouldRunMigrations($mode, (string) $m['version'], \App\Core\Version::CURRENT)) {
                $applied = Migrator::run(BASE_PATH . '/database/migrations', $ins['migrations']);
                $say($applied ? 'مهاجرت‌های همین بسته اجرا شد: ' . implode(', ', $applied) : 'مهاجرت نصب‌نشده‌ای در این بسته باقی نمانده بود.');
            }
            // بازبینی نهایی: همه‌ی PHPهای نصب‌شده همچنان قابل‌تجزیه‌اند
            foreach ($changes as $f) {
                if ($f['php']) {
                    token_get_all((string) file_get_contents(BASE_PATH . '/' . $f['path']), TOKEN_PARSE);
                }
            }
            $say('بازبینی نهایی نحو PHP: سالم.');
            $bad = self::routeProblems();
            if ($bad) {
                throw new \RuntimeException('بازبینی مسیرها ناموفق: ' . implode('، ', array_slice($bad, 0, 5)));
            }
            $say('بازبینی کنترلرها و مسیرها: سالم.');
            $say('نصب با موفقیت پایان یافت.');
            self::finish($id, 'applied', $log);
            @unlink($zipPath); // فقط نسخه‌ی موقت pending حذف می‌شود؛ آرشیو releases/{id}/package.zip باقی می‌ماند.
            $out = ['ok' => true, 'id' => $id, 'log' => $log, 'error' => ''];
        } catch (\Throwable $e) {
            $msg = $e instanceof UserError || $e instanceof \RuntimeException || $e instanceof \ParseError ? $e->getMessage() : get_class($e) . ': ' . $e->getMessage();
            $say('خطا: ' . mb_substr($msg, 0, 400));
            if ($touched) {
                $say('بازگردانی خودکار فایل‌ها…');
                $say(self::restore($backup, $touched, $mirrorTouched) ? 'فایل‌های برنامه و نسخه‌ی عمومی به حالت قبل برگشتند.' : 'هشدار: بازگردانی کامل نشد؛ storage/updates/backup/' . $id . ' را دستی بررسی کنید.');
                if (function_exists('opcache_reset')) {
                    @opcache_reset();
                }
            }
            $say('توجه: اگر مهاجرتی از قبل اجرا شده بود، تغییر دیتابیس برنمی‌گردد؛ از دیتابیس پشتیبان دارید؟');
            if ($id > 0) {
                self::finish($id, 'failed', $log);
            } else {
                self::fileLog($log);
            }
            $out = ['ok' => false, 'id' => $id, 'log' => $log, 'error' => $msg];
        } finally {
            flock($lockF, LOCK_UN);
            fclose($lockF);
        }
        return $out;
    }

    /** بازگردانی فایل‌های آخرین به‌روزرسانی نصب‌شده (مهاجرت‌ها برنمی‌گردند). */
    public static function rollback(int $id, int $userId): array
    {
        $lockF = @fopen(self::dir() . '/.lock', 'c');
        if (!$lockF || !flock($lockF, LOCK_EX | LOCK_NB)) {
            if (is_resource($lockF)) {
                fclose($lockF);
            }
            return ['ok' => false, 'error' => 'یک عملیات به‌روزرسانی دیگر در حال اجراست؛ کمی بعد دوباره تلاش کنید.'];
        }
        try {
            $row = DB::one('SELECT * FROM system_updates WHERE id = ?', [$id]);
            if (!$row || $row['status'] !== 'applied') {
                return ['ok' => false, 'error' => 'فقط به‌روزرسانی نصب‌شده قابل بازگردانی است.'];
            }
            if (DB::scalar("SELECT 1 FROM system_updates WHERE id > ? AND status = 'applied'", [$id])) {
                return ['ok' => false, 'error' => 'فقط آخرین به‌روزرسانی نصب‌شده قابل بازگردانی است؛ ابتدا جدیدترها را برگردانید.'];
            }
            $dir = self::dir('backup') . '/' . $id;
            $idx = is_file($dir . '/index.json') ? json_decode((string) file_get_contents($dir . '/index.json'), true) : null;
            if (!is_array($idx)) {
                return ['ok' => false, 'error' => 'پشتیبان این به‌روزرسانی پیدا نشد.'];
            }
            $mirrorIndex = is_file($dir . '/mirror-index.json') ? json_decode((string) file_get_contents($dir . '/mirror-index.json'), true) : [];
            $mirrorIndex = is_array($mirrorIndex) ? $mirrorIndex : [];
            $log = (array) preg_split('/\\n/', (string) $row['log']);
            $log[] = '[' . date('H:i:s') . '] بازگردانی فایل‌ها توسط کاربر ' . $userId . ' آغاز شد.';
            try {
                $ok = self::restore($dir, $idx, $mirrorIndex);
            } catch (\Throwable $e) {
                $ok = false;
                $log[] = '[' . date('H:i:s') . '] خطای بازگردانی: ' . mb_substr($e->getMessage(), 0, 250);
            }
            $log[] = '[' . date('H:i:s') . '] ' . ($ok ? 'بازگردانی فایل‌ها کامل شد. مهاجرت‌های دیتابیس برنگشتند.' : 'بازگردانی ناقص ماند؛ دستی بررسی کنید.');
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            self::finish($id, $ok ? 'rolled_back' : 'applied', $log);
            return ['ok' => $ok, 'error' => $ok ? '' : 'بازگردانی ناقص بود.'];
        } finally {
            flock($lockF, LOCK_UN);
            fclose($lockF);
        }
    }

    /** @param array<string,bool> $touched */
    public static function downgradeAllowed(): bool
    {
        return Env::get('UPDATE_ALLOW_DOWNGRADE', '') === '1';
    }

    /** هر کنترلر/متدِ ثبت‌شده در مسیرها باید وجود داشته باشد؛ در غیر این‌صورت سایت 500 می‌دهد. */
    public static function routeProblems(): array
    {
        $r = new \App\Core\Router();
        (require BASE_PATH . '/routes/web.php')($r);
        $bad = [];
        foreach ($r->handlers() as $h) {
            if (!is_array($h) || count($h) < 2) {
                continue;
            }
            if (!class_exists((string) $h[0]) || !method_exists((string) $h[0], (string) $h[1])) {
                $bad[] = $h[0] . '::' . $h[1];
            }
        }
        return array_values(array_unique($bad));
    }

    private static function restore(string $backup, array $touched, array $mirrorTouched = []): bool
    {
        $all = true;
        foreach ($touched as $p => $existed) {
            $dest = self::safeTarget((string) $p);
            if ($dest === null) {
                $all = false;
                continue;
            }
            if ($existed) {
                $src = $backup . '/files/' . $p;
                if (!is_dir(dirname($dest))) {
                    @mkdir(dirname($dest), 0755, true);
                }
                $all = is_file($src) && @copy($src, $dest) && $all;
            } elseif (is_file($dest)) {
                $all = @unlink($dest) && $all;
            }
        }
        foreach ($mirrorTouched as $p => $existed) {
            try {
                $dest = self::mirrorTarget((string) $p);
            } catch (\Throwable $e) {
                $all = false;
                continue;
            }
            if ($dest === null) {
                $all = false;
                continue;
            }
            if ($existed) {
                $src = $backup . '/mirror/' . substr((string) $p, 7);
                if (!is_dir(dirname($dest))) {
                    @mkdir(dirname($dest), 0755, true);
                }
                $all = is_file($src) && @copy($src, $dest) && $all;
            } elseif (is_file($dest)) {
                $all = @unlink($dest) && $all;
            }
        }
        return $all;
    }

    /**
     * چیدمان «dbp + public_html جدا»: فایل‌های public/assets/ را به PUBLIC_MIRROR (مثلاً .../public_html) هم کپی می‌کند
     * تا CSS/JS سایت همراه بروزرسانی عوض شوند. اختیاری و فقط وقتی PUBLIC_MIRROR در .env باشد.
     */
    private static function mirrorTarget(string $path): ?string
    {
        if (!str_starts_with($path, 'public/assets/')) {
            return null;
        }
        $configured = rtrim((string) Env::get('PUBLIC_MIRROR', ''), '/');
        if ($configured === '') {
            return null;
        }
        $root = realpath($configured);
        if ($root === false || !is_dir($root)) {
            throw new \RuntimeException('PUBLIC_MIRROR تنظیم شده اما پوشه‌ی مقصد در دسترس نیست.');
        }
        $relative = substr($path, 7);
        if ($relative === '' || str_contains($relative, '..') || str_starts_with($relative, '/')) {
            throw new \RuntimeException('مسیر فایل عمومی نامعتبر است: ' . $path);
        }
        $parts = explode('/', $relative);
        $last = array_pop($parts);
        $walk = $root;
        foreach ($parts as $part) {
            $next = $walk . '/' . $part;
            if (is_link($next)) {
                throw new \RuntimeException('مسیر نسخه‌ی عمومی شامل پیوند نمادین است: ' . $path);
            }
            if (is_dir($next)) {
                $real = realpath($next);
                if ($real === false || ($real !== $root && !str_starts_with($real, $root . DIRECTORY_SEPARATOR))) {
                    throw new \RuntimeException('مسیر نسخه‌ی عمومی از ریشه خارج شده است: ' . $path);
                }
                $walk = $real;
            } elseif (file_exists($next)) {
                throw new \RuntimeException('یکی از پوشه‌های نسخه‌ی عمومی فایل است: ' . $path);
            } else {
                $walk = $next;
            }
        }
        $dest = $walk . '/' . $last;
        if (is_link($dest)) {
            throw new \RuntimeException('مقصد نسخه‌ی عمومی پیوند نمادین است: ' . $path);
        }
        return $dest;
    }

    private static function mirrorAsset(string $path, string $data, callable $say): void
    {
        $dest = self::mirrorTarget($path);
        if ($dest === null) {
            return;
        }
        if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0755, true)) {
            throw new \RuntimeException('ساخت پوشه‌ی نسخه‌ی عمومی ممکن نشد: ' . $path);
        }
        $tmp = $dest . '.upd' . bin2hex(random_bytes(3));
        if (@file_put_contents($tmp, $data, LOCK_EX) === false || !@rename($tmp, $dest)) {
            @unlink($tmp);
            throw new \RuntimeException('کپی اتمیک فایل در PUBLIC_MIRROR ناموفق بود: ' . $path);
        }
        @chmod($dest, 0644);
        $say('نسخه‌ی عمومی همگام شد: ' . $path);
    }

    private static function copyTo(string $src, string $dst): void
    {
        if (!is_dir(dirname($dst))) {
            @mkdir(dirname($dst), 0750, true);
        }
        if (!@copy($src, $dst)) {
            throw new \RuntimeException('پشتیبان‌گیری از فایل ممکن نشد: ' . basename($src));
        }
    }

    /** @param list<string> $log */
    private static function finish(int $id, string $status, array $log): void
    {
        DB::exec('UPDATE system_updates SET status = ?, log = ?, finished_at = ? WHERE id = ?', [$status, implode("\n", $log), date('Y-m-d H:i:s'), $id]);
        self::fileLog($log, $id);
    }

    /** @param list<string> $log */
    private static function fileLog(array $log, int $id = 0): void
    {
        @file_put_contents(BASE_PATH . '/storage/logs/update.log', '== ' . date('c') . ($id ? " update#$id" : '') . "\n" . implode("\n", $log) . "\n", FILE_APPEND | LOCK_EX);
    }
}
