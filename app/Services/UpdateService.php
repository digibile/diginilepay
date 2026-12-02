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
    public const MAX_ZIP = 3000 * 1024 * 1024;

    /** سقف حجم بسته در برنامه: پیش‌فرض ۳۰۰۰ مگابایت؛ با UPDATE_MAX_MB در .env قابل تغییر است (حداکثر ۳۰۰۰). آپلود تکه‌ای به سقف PHP وابسته نیست. */
    public static function maxZip(): int
    {
        $mb = (int) (self::limits()['max_mb'] ?? Env::get('UPDATE_MAX_MB', '3000'));
        return ($mb >= 1 ? min($mb, 3000) : 3000) * 1024 * 1024;
    }

    public const LIMIT_DEFAULTS = ['max_mb' => 3000, 'php_upload_mb' => 256, 'memory_mb' => 512, 'exec_s' => 300];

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
        $rng = ['max_mb' => [1, 3000, 'سقف بسته‌ی بروزرسانی'], 'php_upload_mb' => [1, 4096, 'سقف آپلود PHP'], 'memory_mb' => [128, 4096, 'حافظه‌ی PHP'], 'exec_s' => [30, 3600, 'زمان اجرا (ثانیه)']];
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
        if (@file_put_contents(self::dir() . '/limits.json', json_encode($v), LOCK_EX) === false) {
            return ['ok' => false, 'errors' => ['ذخیره‌ی فایل limits.json ممکن نشد؛ دسترسی نوشتن storage/updates را بررسی کنید.'], 'written' => []];
        }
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
        return $php >= PHP_INT_MAX / 2 ? 2 * 1024 * 1024 : max(128 * 1024, min(2 * 1024 * 1024, (int) ($php * 0.7)));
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
        return min(self::maxZip(), self::phpLimit());
    }
    public const MAX_UNPACKED = 3000 * 1024 * 1024;
    public const MAX_FILES = 2000;
    public const MAX_FILE_BYTES = 64 * 1024 * 1024;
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

    public static function dir(string $sub = ''): string
    {
        $d = BASE_PATH . '/storage/updates' . ($sub !== '' ? '/' . $sub : '');
        if (!is_dir($d)) {
            @mkdir($d, 0750, true);
        }
        return $d;
    }

    /** مسیر موجود یا والد آن نباید symlink باشد تا بسته نتواند از ریشه‌ی برنامه خارج شود. */
    private static function hasSymlinkComponent(string $p): bool
    {
        $current = rtrim(BASE_PATH, '/');
        $parts = explode('/', $p);
        foreach ($parts as $i => $part) {
            $current .= '/' . $part;
            if (is_link($current)) {
                return true;
            }
            if ($i < count($parts) - 1 && file_exists($current) && !is_dir($current)) {
                return true;
            }
        }
        return false;
    }

    /** مسیر هدف مجاز است؟ (بدون traversal، symlink، فایل مخفی/.env/storage) */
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
        if (self::hasSymlinkComponent($p)) {
            return false;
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
     * بررسی بدون نصب. فایل zip به storage/updates/pending/<token>.zip منتقل می‌شود.
     * @return array{ok:bool,errors:list<string>,warnings:list<string>,token:string,manifest:array,files:list<array{path:string,status:string,php:bool}>,migrations:list<string>,sha256:string,signed:bool}
     */
    public static function inspect(string $zipFile, ?string $token = null): array
    {
        $res = ['ok' => false, 'errors' => [], 'warnings' => [], 'token' => '', 'manifest' => [], 'files' => [], 'migrations' => [], 'sha256' => '', 'signed' => false];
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
                if (!is_array($st)) {
                    $res['errors'][] = 'خواندن فهرست فایل‌های ZIP ممکن نشد.';
                    continue;
                }
                $n = (string) ($st['name'] ?? '');
                if (str_ends_with($n, '/')) {
                    continue;
                }
                if (isset($seenEntries[$n])) {
                    $res['errors'][] = 'نام تکراری در بسته: ' . self::safe($n);
                    continue;
                }
                $seenEntries[$n] = true;
                $entrySize = (int) ($st['size'] ?? 0);
                $unpacked += $entrySize;
                if ($n === 'manifest.json') {
                    if ($entrySize > 500000) {
                        $res['errors'][] = 'manifest.json بیش از حد بزرگ است.';
                    }
                    continue;
                }
                if ($n === 'manifest.sig') {
                    if ($entrySize > 256) {
                        $res['errors'][] = 'امضای بسته اندازه‌ی نامعتبر دارد.';
                    }
                    continue;
                }
                if ($entrySize < 0 || $entrySize > self::MAX_FILE_BYTES) {
                    $res['errors'][] = 'حجم فایل از سقف مجاز ۶۴ مگابایت بیشتر است: ' . self::safe($n);
                    continue;
                }
                if (!str_starts_with($n, 'payload/')) {
                    $res['errors'][] = 'مسیر غیرمجاز در بسته: ' . self::safe($n);
                    continue;
                }
                $relative = substr($n, 8);
                if (isset($payload[$relative])) {
                    $res['errors'][] = 'فایل تکراری در بسته: ' . self::safe($relative);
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
            $res['manifest'] = ['name' => mb_substr($name, 0, 80), 'version' => $ver, 'description' => mb_substr((string) ($m['description'] ?? ''), 0, 500), 'created_at' => (string) ($m['created_at'] ?? ''), 'delete' => []];
            // امضا
            $sig = $zip->getFromName('manifest.sig');
            if (self::signingRequired()) {
                $calc = hash_hmac('sha256', (string) $raw, self::key());
                if (!is_string($sig) || !hash_equals($calc, trim($sig))) {
                    $res['errors'][] = 'امضای بسته با کلید سرور (UPDATE_SIGNING_KEY) نمی‌خواند؛ بسته معتبر نیست.';
                } else {
                    $res['signed'] = true;
                }
            } else {
                $res['warnings'][] = 'امضا الزامی نیست (UPDATE_SIGNING_KEY در .env تنظیم نشده)؛ فقط بسته‌ی مطمئن نصب کنید.';
            }
            // فایل‌ها و هش‌ها
            $files = is_array($m['files'] ?? null) ? $m['files'] : [];
            if (!$files && empty($m['delete'])) {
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
                $dest = BASE_PATH . '/' . $p;
                $status = !is_file($dest) ? 'new' : (hash_file('sha256', $dest) === hash('sha256', $data) ? 'same' : 'changed');
                $res['files'][] = ['path' => $p, 'status' => $status, 'php' => str_ends_with($p, '.php')];
                if (str_starts_with($p, 'database/migrations/') && $status === 'new') {
                    $res['migrations'][] = basename($p);
                }
            }
            foreach ($payload as $p => $_) {
                if (!isset($files[$p])) {
                    $res['errors'][] = 'فایل اضافه‌ی بدون ثبت در manifest: ' . self::safe($p);
                }
            }
            foreach ((array) ($m['delete'] ?? []) as $d) {
                $d = (string) $d;
                if (!self::pathAllowed($d, true)) {
                    $res['errors'][] = 'مسیر حذف غیرمجاز: ' . self::safe($d);
                } elseif (is_file(BASE_PATH . '/' . $d)) {
                    $res['manifest']['delete'][] = $d;
                }
            }
            if ($res['errors'] === [] && !self::downgradeAllowed() && preg_match('/^\d+\.\d+\.\d+$/', $ver) && preg_match('/^\d+\.\d+\.\d+$/', \App\Core\Version::CURRENT) && version_compare($ver, \App\Core\Version::CURRENT, '<=')) {
                $res['errors'][] = 'نسخه‌ی این بسته (' . $ver . ') از نسخه‌ی نصب‌شده (' . \App\Core\Version::CURRENT . ') قدیمی‌تر یا برابر است. بسته‌ها تجمعی‌اند: فقط جدیدترین را نصب کنید؛ نصب بسته‌ی قدیمی‌تر، فایل‌های جدیدتر را با کد قدیمی جایگزین می‌کند و باعث خطای 500 می‌شود.';
            }
            if ($res['errors'] === [] && DB::scalar("SELECT 1 FROM system_updates WHERE name = ? AND version = ? AND status = 'applied'", [$name, $ver])) {
                $res['errors'][] = 'این نسخه قبلاً نصب شده است.';
            }
            if ($res['errors'] === [] && !array_filter($res['files'], static fn ($f) => $f['status'] !== 'same') && !$res['manifest']['delete']) {
                $res['warnings'][] = 'همه‌ی فایل‌ها با نسخه‌ی فعلی یکی است؛ تغییری اعمال نمی‌شود.';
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

    /** @return array{ok:bool,id:int,log:list<string>,error:string} */
    public static function install(string $token, int $userId): array
    {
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
        $touched = [];   // path => existed(bool)
        try {
            $ins = self::inspect($zipPath, $token);   // بازبینی کامل درست پیش از نصب
            if (!$ins['ok']) {
                throw new UserError('بررسی نهایی ناموفق: ' . implode(' | ', $ins['errors']));
            }
            $m = $ins['manifest'];
            $id = DB::insert('INSERT INTO system_updates (name, version, description, status, files_count, migrations, package_sha256, signed, uploaded_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [$m['name'], $m['version'], $m['description'], 'running', count($ins['files']), implode(',', $ins['migrations']), $ins['sha256'], $ins['signed'] ? 1 : 0, $userId, date('Y-m-d H:i:s')]);
            $say("شروع نصب «{$m['name']}» نسخه‌ی {$m['version']} (بسته {$ins['sha256']})");
            $say($ins['signed'] ? 'امضای بسته تأیید شد.' : 'هشدار: بسته بدون امضا نصب می‌شود.');
            $say('بررسی هش و نحو PHP: همه‌ی ' . count($ins['files']) . ' فایل سالم است.');
            $zip = new \ZipArchive();
            $zip->open($zipPath);
            $backup = self::dir('backup') . '/' . $id;
            @mkdir($backup, 0750, true);
            $changes = array_values(array_filter($ins['files'], static fn ($f) => $f['status'] !== 'same'));
            // پشتیبان از فایل‌های موجود (و ثبت فهرست فایل‌های تازه)
            foreach ($changes as $f) {
                $touched[$f['path']] = is_file(BASE_PATH . '/' . $f['path']);
                if ($touched[$f['path']]) {
                    self::copyTo(BASE_PATH . '/' . $f['path'], $backup . '/files/' . $f['path']);
                }
            }
            foreach ($m['delete'] as $d) {
                $touched[$d] = true;
                self::copyTo(BASE_PATH . '/' . $d, $backup . '/files/' . $d);
            }
            if (@file_put_contents($backup . '/index.json', json_encode($touched, JSON_UNESCAPED_UNICODE), LOCK_EX) === false) {
                throw new \RuntimeException('ثبت فهرست پشتیبان ممکن نشد؛ فضای دیسک و دسترسی storage/updates را بررسی کنید.');
            }
            $say('پشتیبان فایل‌ها گرفته شد (' . count($touched) . ' مسیر) در storage/updates/backup/' . $id);
            foreach ($changes as $f) {
                $data = (string) $zip->getFromName('payload/' . $f['path']);
                $dest = BASE_PATH . '/' . $f['path'];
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
                @unlink(BASE_PATH . '/' . $d);
                self::mirrorDelete($d, $say);
                $say('حذف: ' . $d);
            }
            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
            $applied = Migrator::run(BASE_PATH . '/database/migrations');
            $say($applied ? 'مهاجرت‌های اجراشده: ' . implode(', ', $applied) : 'مهاجرت تازه‌ای لازم نبود.');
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
            @unlink($zipPath);
            $out = ['ok' => true, 'id' => $id, 'log' => $log, 'error' => ''];
        } catch (\Throwable $e) {
            $msg = $e instanceof UserError || $e instanceof \RuntimeException || $e instanceof \ParseError ? $e->getMessage() : get_class($e) . ': ' . $e->getMessage();
            $say('خطا: ' . mb_substr($msg, 0, 400));
            if ($touched) {
                $say('بازگردانی خودکار فایل‌ها…');
                $say(self::restore($backup, $touched) ? 'فایل‌ها به حالت قبل برگشت.' : 'هشدار: بازگردانی کامل نشد؛ storage/updates/backup/' . $id . ' را دستی بررسی کنید.');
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
            return ['ok' => false, 'error' => 'یک نصب یا بازگردانی دیگر در حال اجراست.'];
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
            $log = (array) preg_split('/\n/', (string) $row['log']);
            $log[] = '[' . date('H:i:s') . '] بازگردانی فایل‌ها توسط کاربر ' . $userId . ' آغاز شد.';
            $ok = self::restore($dir, $idx);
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

    private static function restore(string $backup, array $touched): bool
    {
        $all = true;
        foreach ($touched as $p => $existed) {
            $dest = BASE_PATH . '/' . $p;
            if ($existed) {
                $src = $backup . '/files/' . $p;
                $restored = is_file($src) && @copy($src, $dest);
                $all = $restored && self::mirrorRestored((string) $p, true) && $all;
            } else {
                $removed = !is_file($dest) || @unlink($dest);
                $all = $removed && self::mirrorRestored((string) $p, false) && $all;
            }
        }
        return $all;
    }

    /**
     * چیدمان «dbp + public_html جدا»: فایل‌های public/assets/ را به PUBLIC_MIRROR (مثلاً .../public_html) هم کپی می‌کند
     * تا CSS/JS سایت همراه بروزرسانی عوض شوند. اختیاری و فقط وقتی PUBLIC_MIRROR در .env باشد.
     */
    /** همگام‌سازی فایل آینه پس از بازگردانی یا rollback */
    private static function mirrorRestored(string $path, bool $existed): bool
    {
        if (!str_starts_with($path, 'public/assets/')) {
            return true;
        }
        $root = rtrim((string) Env::get('PUBLIC_MIRROR', ''), '/');
        if ($root === '' || !is_dir($root)) {
            return true;
        }
        $dest = $root . '/' . substr($path, 7);
        if (!$existed) {
            return !is_file($dest) || @unlink($dest);
        }
        $src = BASE_PATH . '/' . $path;
        if (!is_file($src)) {
            return false;
        }
        if (!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0755, true)) {
            return false;
        }
        return @copy($src, $dest);
    }

    /** حذف فایل آینه هم‌زمان با حذف فایل public/assets در بسته */
    private static function mirrorDelete(string $path, callable $say): void
    {
        if (!str_starts_with($path, 'public/assets/')) {
            return;
        }
        $root = rtrim((string) Env::get('PUBLIC_MIRROR', ''), '/');
        if ($root === '' || !is_dir($root)) {
            return;
        }
        $dest = $root . '/' . substr($path, 7);
        if (is_file($dest) && !@unlink($dest)) {
            $say('هشدار: حذف فایل از PUBLIC_MIRROR ممکن نشد: ' . $path);
        }
    }

    private static function mirrorAsset(string $path, string $data, callable $say): void
    {
        $root = rtrim((string) \App\Core\Env::get('PUBLIC_MIRROR', ''), '/');
        if ($root === '' || !str_starts_with($path, 'public/assets/') || str_contains($path, '..') || !is_dir($root)) {
            return;
        }
        $dest = $root . '/' . substr($path, 7);
        if ((!is_dir(dirname($dest)) && !@mkdir(dirname($dest), 0755, true)) || @file_put_contents($dest, $data, LOCK_EX) === false) {
            $say('هشدار: کپی در PUBLIC_MIRROR ممکن نشد: ' . $path);
            return;
        }
        @chmod($dest, 0644);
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
