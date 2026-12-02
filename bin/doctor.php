<?php
declare(strict_types=1);

// پیش‌بررسی سرور: php bin/doctor.php  (قبل از migrate اجرا شود؛ هیچ داده‌ای تغییر نمی‌کند)
define('DOCTOR', true);
$ok = true;
$line = static function (bool $pass, string $msg, bool $fatal = true) use (&$ok): void {
    if (!$pass && $fatal) {
        $ok = false;
    }
    echo ($pass ? '[ OK ] ' : ($fatal ? '[FAIL] ' : '[WARN] ')) . $msg . "\n";
};
$line(PHP_VERSION_ID >= 80100, 'PHP 8.1+ (نسخه‌ی فعلی ' . PHP_VERSION . ')');
foreach (['pdo_mysql' => true, 'mbstring' => true, 'fileinfo' => true, 'gd' => false, 'zip' => false, 'curl' => false] as $ext => $fatal) {
    $note = ['gd' => 'برای آپلود تصویر', 'zip' => 'برای Excel', 'curl' => 'برای درگاه و پیامک واقعی'][$ext] ?? 'ضروری';
    $line(extension_loaded($ext), "افزونه‌ی $ext ($note)", $fatal);
}
$base = dirname(__DIR__);
foreach (['storage', 'storage/logs', 'storage/uploads'] as $d) {
    if (!is_dir("$base/$d")) {
        @mkdir("$base/$d", 0750, true);
    }
    $line(is_dir("$base/$d") && is_writable("$base/$d"), "پوشه‌ی $d قابل نوشتن است");
}
$line(is_file("$base/.env"), 'فایل .env وجود دارد');
$line(!is_file("$base/public/install.php") || !is_file("$base/storage/install.lock") ? !is_file("$base/public/install.php") || !is_file("$base/.env") : false, 'نصب‌کننده‌ی وب (public/install.php) بعد از نصب حذف شده است', false);
if (is_file("$base/.env")) {
    $env = (string) file_get_contents("$base/.env");
    $line(!preg_match('/^APP_DEBUG\s*=\s*1/m', $env), 'APP_DEBUG خاموش است', false);
    $line(!preg_match('/^PAYMENT_GATEWAY\s*=\s*sandbox/m', $env), 'درگاه آزمایشی (sandbox) در تولید فعال نیست', false);
    $line((bool) preg_match('/^APP_URL\s*=\s*https:\/\/\S+/m', $env), 'APP_URL با https تنظیم شده است (بازگشت درگاه، لینک پرداخت و آدرس وب‌هوک)', false);
    $line(!preg_match('/^APP_ENV\s*=\s*local/m', $env), 'APP_ENV برابر local نیست (درایورهای آزمایشی فقط در local کار می‌کنند)', false);
    $scan = (bool) preg_match('/^UPLOAD_SCAN_CMD\s*=\s*\S+/m', $env);
    $line($scan, 'اسکن فایل‌های بارگذاری‌شده (UPLOAD_SCAN_CMD، مثلاً clamscan) تنظیم شده است', false);
}
try {
    require $base . '/app/bootstrap.php';
    $pdo = \App\Core\Database::pdo();
    $line(true, 'اتصال به دیتابیس برقرار است (' . $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . ')');
    if (!\App\Core\Database::isSqlite()) {
        $v = (string) $pdo->query('SELECT VERSION()')->fetchColumn();
        $line(true, "نسخه‌ی دیتابیس: $v", false);
        $cs = (string) $pdo->query('SELECT @@character_set_database')->fetchColumn();
        $line(str_starts_with($cs, 'utf8mb4'), "کدگذاری دیتابیس utf8mb4 است (فعلی: $cs)", false);
        $line(str_contains((string) $pdo->query('SELECT @@sql_mode')->fetchColumn(), 'NO_UNSIGNED_SUBTRACTION'), 'حالت NO_UNSIGNED_SUBTRACTION روی نشست فعال است');
    }
    $files = array_merge(glob("$base/database/migrations/*.sql") ?: [], glob("$base/database/migrations/*.php") ?: []);
    $names = array_map('basename', $files);
    $done = [];
    try {
        $done = array_column(\App\Core\Database::all('SELECT version FROM schema_migrations'), 'version');
    } catch (Throwable) {
    }
    $line(true, count($done) . ' از ' . count($names) . ' مهاجرت اعمال شده است', false);
    $pending = array_values(array_diff($names, $done));
    $pendingPhp = array_filter($pending, static fn ($n) => str_ends_with($n, '.php'));
    $line(!$pending, $pending ? count($pending) . ' مهاجرت اعمال‌نشده: ' . implode('، ', array_slice($pending, 0, 6)) . (count($pending) > 6 ? '…' : '') : 'همه‌ی مهاجرت‌ها اعمال شده‌اند', false);
    if ($pendingPhp) {
        $line(false, 'مهاجرت‌های «.php» (' . implode('، ', $pendingPhp) . ') فقط با php bin/migrate.php اجرا می‌شوند، نه phpMyAdmin', false);
    }
    $bks = glob("$base/storage/backups/backup-*.sql.gz") ?: [];
    $lastBk = $bks ? max(array_map('filemtime', $bks)) : 0;
    $line($lastBk > time() - 2 * 86400, $lastBk ? 'آخرین پشتیبان: ' . date('Y-m-d H:i', $lastBk) : 'هنوز پشتیبانی گرفته نشده (php bin/backup.php)', false);
    $cron = is_file("$base/storage/logs/notify.last");
    $line($cron, 'کرون bin/notify.php (پیامک، پیام‌رسان، وب‌هوک) تاکنون اجرا شده است', false);
} catch (Throwable $e) {
    $line(false, 'اتصال به دیتابیس ناموفق: ' . $e->getMessage());
}
echo $ok ? "\nهمه‌ی موارد ضروری درست است؛ می‌توانید php bin/migrate.php را اجرا کنید.\n" : "\nموارد [FAIL] را رفع کنید و دوباره اجرا کنید.\n";
exit($ok ? 0 : 1);
