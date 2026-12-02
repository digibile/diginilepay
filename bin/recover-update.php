<?php
declare(strict_types=1);

/**
 * بازیابی اضطراری فایل‌های یک به‌روزرسانی، بدون بارگذاری برنامه یا اتصال دیتابیس.
 * اجرا از ریشه پروژه: php bin/recover-update.php <update-id>
 * این ابزار فقط فایل‌ها را برمی‌گرداند؛ مهاجرت‌های دیتابیس را معکوس نمی‌کند.
 */
$root = dirname(__DIR__);
$base = realpath($root);
$id = $argv[1] ?? '';
if (!preg_match('/^[1-9][0-9]{0,18}$/', $id)) {
    fwrite(STDERR, "شناسه به‌روزرسانی نامعتبر است.\n");
    exit(2);
}
$backup = $root . '/storage/updates/backup/' . $id;
$indexFile = $backup . '/index.json';
if (!is_file($indexFile) || is_link($indexFile)) {
    fwrite(STDERR, "فهرست پشتیبان پیدا نشد یا امن نیست: {$indexFile}\n");
    exit(3);
}
$index = json_decode((string) file_get_contents($indexFile), true);
if (!is_array($index) || $index === []) {
    fwrite(STDERR, "فهرست پشتیبان خالی یا خراب است.\n");
    exit(4);
}
$failed = [];
foreach ($index as $relative => $existed) {
    if (!is_string($relative) || $relative === '' || str_contains($relative, "\0") ||
        str_starts_with($relative, '/') || preg_match('~(^|/)\.\.?(/|$)~', $relative) ||
        !preg_match('~^[A-Za-z0-9._/-]{1,200}$~', $relative)) {
        $failed[] = "مسیر نامعتبر: " . (string) $relative;
        continue;
    }
    $target = $root . '/' . $relative;
    if (is_link($target)) {
        $failed[] = "مقصد پیوند نمادین است و برای امنیت رد شد: {$relative}";
        continue;
    }
    $parent = dirname($target);
    $parentReal = realpath($parent);
    if ($parentReal !== false && ($parentReal !== $base && !str_starts_with($parentReal, $base . DIRECTORY_SEPARATOR))) {
        $failed[] = "مسیر خارج از پروژه: {$relative}";
        continue;
    }
    if ($existed) {
        $source = $backup . '/files/' . $relative;
        if (!is_file($source) || is_link($source)) {
            $failed[] = "فایل پشتیبان موجود نیست: {$relative}";
            continue;
        }
        if (!is_dir($parent) && !mkdir($parent, 0755, true) && !is_dir($parent)) {
            $failed[] = "ساخت پوشه ممکن نشد: {$relative}";
            continue;
        }
        $tmp = $target . '.restore-' . bin2hex(random_bytes(4));
        if (!copy($source, $tmp) || !rename($tmp, $target)) {
            @unlink($tmp);
            $failed[] = "بازگردانی ناموفق: {$relative}";
            continue;
        }
    } elseif (is_file($target) && !unlink($target)) {
        $failed[] = "حذف فایل تازه نصب‌شده ناموفق: {$relative}";
    }
}
$log = '[' . date('c') . '] Emergency file recovery #' . $id . ': ' . ($failed ? 'PARTIAL' : 'OK') . "\n" . implode("\n", $failed) . "\n";
@file_put_contents($root . '/storage/logs/update-recovery.log', $log, FILE_APPEND | LOCK_EX);
if (function_exists('opcache_reset')) {
    @opcache_reset();
}
if ($failed) {
    fwrite(STDERR, implode("\n", $failed) . "\n");
    fwrite(STDERR, "بازیابی کامل نشد. دیتابیس و مسیر PUBLIC_MIRROR جداگانه بررسی شوند.\n");
    exit(5);
}
echo "فایل‌های نسخه پیشین برای به‌روزرسانی #{$id} بازیابی شدند.\n";
echo "توجه: این فرمان دیتابیس و PUBLIC_MIRROR را بازنمی‌گرداند.\n";
