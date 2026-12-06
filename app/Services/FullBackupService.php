<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Version;
use ZipArchive;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

final class FullBackupService
{
    private const MAX_FILES = 100000;
    private const MAX_BYTES = 26843545600; // 25 GiB

    public static function dir(): string
    {
        return BASE_PATH . '/storage/backups/full';
    }

    /** @return array{file:string,files:int,bytes:int,sha256:string,database_sha256:string} */
    public static function run(): array
    {
        if (!class_exists(ZipArchive::class)) {
            throw new \RuntimeException('افزونه‌ی ZIP در PHP فعال نیست.');
        }
        $dir = self::dir();
        if (is_link($dir)) {
            throw new \RuntimeException('مسیر پشتیبان کامل نباید symlink باشد.');
        }
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('پوشه‌ی پشتیبان کامل قابل ساخت نیست.');
        }

        @chmod($dir, 0750);

        $freeBefore = @disk_free_space(BASE_PATH);
        if (is_numeric($freeBefore) && $freeBefore < 67108864) {
            throw new \RuntimeException('فضای آزاد دیسک برای شروع پشتیبان کامل کمتر از ۶۴ مگابایت است.');
        }
        $database = BackupService::run(14, false);
        $file = $dir . '/full-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.zip';
        $tmp = $file . '.tmp-' . bin2hex(random_bytes(6));
        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
            throw new \RuntimeException('ساخت آرشیو پشتیبان کامل ناموفق بود.');
        }

        $entries = [];
        $totalBytes = 0;
        $closed = false;
        try {
            $base = rtrim(BASE_PATH, DIRECTORY_SEPARATOR);
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::LEAVES_ONLY
            );
            foreach ($iterator as $info) {
                if (!$info->isFile() || $info->isLink()) {
                    continue;
                }
                $absolute = $info->getPathname();
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', substr($absolute, strlen($base) + 1));
                if (!self::includePath($relative)) {
                    continue;
                }
                $bytes = (int) $info->getSize();
                if ($bytes < 0 || $totalBytes + $bytes > self::MAX_BYTES || count($entries) >= self::MAX_FILES) {
                    throw new \RuntimeException('حجم یا تعداد فایل‌های پشتیبان از سقف ایمن عبور کرد.');
                }
                $sha = hash_file('sha256', $absolute);
                if (!is_string($sha) || !preg_match('/^[a-f0-9]{64}$/', $sha)) {
                    throw new \RuntimeException('محاسبه‌ی هش فایل ناموفق بود: ' . basename($relative));
                }
                if (!$zip->addFile($absolute, $relative)) {
                    throw new \RuntimeException('افزودن فایل به پشتیبان ناموفق بود: ' . basename($relative));
                }
                if (!$zip->setCompressionName($relative, ZipArchive::CM_DEFLATE, 6)) {
                    throw new \RuntimeException('تنظیم فشرده‌سازی فایل در آرشیو ناموفق بود: ' . basename($relative));
                }
                $entries[] = ['path' => $relative, 'bytes' => $bytes, 'sha256' => $sha];
                $totalBytes += $bytes;
            }

            $dbSha = (string) ($database['sha256'] ?? '');
            if (!preg_match('/^[a-f0-9]{64}$/', $dbSha) || !is_file($database['file'])) {
                throw new \RuntimeException('پشتیبان دیتابیس برای آرشیو کامل معتبر نیست.');
            }
            if (!$zip->addFile($database['file'], 'database/database.sql.gz')) {
                throw new \RuntimeException('افزودن پشتیبان دیتابیس به آرشیو کامل ناموفق بود.');
            }
            if (!$zip->setCompressionName('database/database.sql.gz', ZipArchive::CM_STORE)) {
                throw new \RuntimeException('تنظیم حالت ذخیره‌ی پشتیبان دیتابیس در ZIP ناموفق بود.');
            }
            $entries[] = ['path' => 'database/database.sql.gz', 'bytes' => (int) filesize($database['file']), 'sha256' => $dbSha];
            $totalBytes += (int) filesize($database['file']);
            if ($totalBytes > self::MAX_BYTES) {
                throw new \RuntimeException('حجم مجموع فایل‌ها و دیتابیس از سقف ۲۵ گیگابایت عبور کرد.');
            }
            $freeNow = @disk_free_space($dir);
            if (is_numeric($freeNow) && $freeNow < $totalBytes + 67108864) {
                throw new \RuntimeException('فضای آزاد دیسک برای تکمیل پشتیبان کامل کافی نیست؛ برای جلوگیری از پرشدن دیسک عملیات متوقف شد.');
            }

            $manifest = [
                'format' => 1,
                'created_at' => date(DATE_ATOM),
                'application_version' => Version::CURRENT,
                'database' => ['path' => 'database/database.sql.gz', 'sha256' => $dbSha],
                'excluded' => ['.env and .env.* secrets except .env.example', 'storage/backups', 'storage/logs', 'temporary update uploads', 'symlinks', 'private key and certificate files', 'SSH/GNUPG/AWS/config directories and package-manager credential files'],
                'files' => $entries,
            ];
            $json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
            if (!is_string($json) || !$zip->addFromString('backup-manifest.json', $json . "\n")) {
                throw new \RuntimeException('ثبت فهرست و هش فایل‌های پشتیبان ناموفق بود.');
            }
            if (!$zip->close()) {
                $closed = true;
                throw new \RuntimeException('بستن آرشیو پشتیبان کامل ناموفق بود.');
            }
            $closed = true;

            self::verifyArchive($tmp, $entries);
            if (!@rename($tmp, $file)) {
                throw new \RuntimeException('انتقال آرشیو تأییدشده به نام نهایی ناموفق بود.');
            }
            @chmod($file, 0640);
            $sha256 = hash_file('sha256', $file);
            if (!is_string($sha256) || !preg_match('/^[a-f0-9]{64}$/', $sha256)) {
                @unlink($file);
                throw new \\RuntimeException('محاسبه‌ی SHA-256 آرشیو کامل ناموفق بود.');
            }
            $sidecar = $file . '.sha256';
            $sidecarTmp = $sidecar . '.tmp-' . bin2hex(random_bytes(4));
            $sidecarText = $sha256 . '  ' . basename($file) . "\n";
            if (@file_put_contents($sidecarTmp, $sidecarText, LOCK_EX) !== strlen($sidecarText) || !@rename($sidecarTmp, $sidecar)) {
                @unlink($sidecarTmp);
                @unlink($file);
                throw new \\RuntimeException('ثبت checksum آرشیو کامل ناموفق بود.');
            }
            @chmod($sidecar, 0640);

            return [
                'file' => $file,
                'files' => count($entries),
                'bytes' => (int) filesize($file),
                'sha256' => $sha256,
                'database_sha256' => $dbSha,
            ];
        } finally {
            if (!$closed) {
                @$zip->close();
            }
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }

    private static function includePath(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '\\') || str_contains($path, '..')) {
            return false;
        }
        if (in_array($path, ['backup-manifest.json', 'database/database.sql.gz'], true)) return false;
        $base = basename($path);
        if ($path === '.env.example') {
            return true;
        }
        if ($base === '.env' || str_starts_with($base, '.env.')
            || in_array(strtolower($base), ['.npmrc', '.netrc', '.pypirc', '.git-credentials', '.dockerconfigjson', '.dockercfg', '.pgpass', '.my.cnf', '.htpasswd'], true)) {
            return false;
        }
        $parts = explode('/', $path);
        foreach ($parts as $part) {
            if (in_array($part, ['.git', 'node_modules', '.ssh', '.gnupg', '.aws', '.config'], true)) {
                return false;
            }
        }
        foreach ([
            'storage/backups',
            'storage/logs',
            'storage/cache',
            'storage/sessions',
            'storage/tmp',
            'storage/updates/pending',
            'storage/updates/incoming',
            'storage/updates/github',
        ] as $excluded) {
            if ($path === $excluded || str_starts_with($path, $excluded . '/')) {
                return false;
            }
        }
        if (str_contains($base, '.tmp-') || preg_match('/\.(?:pem|key|p8|p12|pfx|crt|cer|der|jks|keystore|ppk|log|sql\.gz|dump|bak)$/i', $base)) {
            return false;
        }
        return true;
    }

    /** Verify every stored file hash against the closed ZIP before publishing it. */
    private static function verifyArchive(string $path, array $entries): void
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('آرشیو پشتیبان پس از ساخت بازخوانی نشد.');
        }
        try {
            if ($zip->numFiles !== count($entries) + 1) {
                throw new \RuntimeException('تعداد ورودی‌های آرشیو با فهرست پشتیبان مطابقت ندارد.');
            }
            $manifestRaw = $zip->getFromName('backup-manifest.json');
            $manifest = is_string($manifestRaw) ? json_decode($manifestRaw, true) : null;
            if (!is_array($manifest) || !is_array($manifest['files'] ?? null)
                || count($manifest['files']) !== count($entries)) {
                throw new \RuntimeException('فهرست backup-manifest.json داخل آرشیو معتبر نیست.');
            }
            $expected = [];
            foreach ($entries as $entry) {
                $expected[$entry['path']] = ['bytes' => (int) $entry['bytes'], 'sha256' => (string) $entry['sha256']];
            }
            foreach ($manifest['files'] as $entry) {
                $path = (string) ($entry['path'] ?? '');
                if (!isset($expected[$path]) || (int) ($entry['bytes'] ?? -1) !== $expected[$path]['bytes']
                    || !hash_equals($expected[$path]['sha256'], (string) ($entry['sha256'] ?? ''))) {
                    throw new \RuntimeException('محتوای manifest با ورودی‌های آرشیو هم‌خوانی ندارد.');
                }
            }
            foreach ($entries as $entry) {
                $stream = $zip->getStream($entry['path']);
                if (!$stream) {
                    throw new \RuntimeException('فایل از آرشیو پشتیبان قابل خواندن نیست: ' . basename($entry['path']));
                }
                $ctx = hash_init('sha256');
                try {
                    $readBytes = hash_update_stream($ctx, $stream);
                } finally {
                    fclose($stream);
                }
                $actual = hash_final($ctx);
                $stat = $zip->statName($entry['path']);
                if ($readBytes !== (int) $entry['bytes'] || (int) ($stat['size'] ?? -1) !== (int) $entry['bytes']
                    || !hash_equals((string) $entry['sha256'], $actual)) {
                    throw new \RuntimeException('هش فایل داخل آرشیو با فهرست پشتیبان مطابقت ندارد: ' . basename($entry['path']));
                }
            }
        } finally {
            $zip->close();
        }
    }
}
