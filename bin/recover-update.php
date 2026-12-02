<?php
declare(strict_types=1);

/**
 * بازیابی اضطراری فایل‌های پروژه و PUBLIC_MIRROR بدون بوت‌استرپ یا دیتابیس.
 * اجرا از ریشه پروژه: php bin/recover-update.php <update-id>
 * مهاجرت دیتابیس را معکوس نمی‌کند.
 */
$root = dirname(__DIR__);
$base = realpath($root);
$id = $argv[1] ?? '';
if ($base === false || !preg_match('/^[1-9][0-9]{0,18}$/', $id)) {
    fwrite(STDERR, "شناسه به‌روزرسانی یا ریشه پروژه نامعتبر است.\n");
    exit(2);
}
$backupBase = $base . '/storage/updates/backup';
$backup = $backupBase . '/' . $id;
$backupReal = realpath($backup);
if (is_link($backup) || $backupReal === false || !str_starts_with($backupReal, $backupBase . DIRECTORY_SEPARATOR)) {
    fwrite(STDERR, "پوشه پشتیبان پیدا نشد یا خارج از مسیر مجاز است.\n");
    exit(3);
}
$indexFile = $backupReal . '/index.json';
if (!is_file($indexFile) || is_link($indexFile)) {
    fwrite(STDERR, "فهرست پشتیبان پیدا نشد یا امن نیست.\n");
    exit(3);
}
$index = json_decode((string) file_get_contents($indexFile), true);
if (!is_array($index) || $index === []) {
    fwrite(STDERR, "فهرست پشتیبان خالی یا خراب است.\n");
    exit(4);
}
// نسخه‌های قدیمی index یک آرایه ساده بودند؛ نسخه ۲ پروژه و mirror را جدا ثبت می‌کند.
$project = isset($index['project']) && is_array($index['project']) ? $index['project'] : $index;
$mirrors = isset($index['mirrors']) && is_array($index['mirrors']) ? $index['mirrors'] : [];
$failed = [];
$validRelative = static function ($relative): bool {
    return is_string($relative) && $relative !== '' &&
        !str_contains($relative, "\0") && !str_starts_with($relative, '/') &&
        !str_contains($relative, '..') && !str_contains($relative, '//') &&
        (bool) preg_match('~^[A-Za-z0-9._/-]{1,200}$~', $relative);
};
$restoreSet = static function (array $items, string $destinationRoot, string $backupFiles, string $label) use ($base, &$failed, $validRelative): void {
    $destRootReal = realpath($destinationRoot);
    if ($destRootReal === false || !is_dir($destRootReal)) {
        $failed[] = "ریشه مقصد {$label} در دسترس نیست.";
        return;
    }
    foreach ($items as $relative => $existed) {
        if (!$validRelative($relative)) {
            $failed[] = "مسیر نامعتبر در {$label}: " . (string) $relative;
            continue;
        }
        $target = $destRootReal . '/' . $relative;
        if (is_link($target)) {
            $failed[] = "مقصد پیوند نمادین است و رد شد: {$relative}";
            continue;
        }
        $parent = dirname($target);
        $parentReal = realpath($parent);
        if ($parentReal !== false && $parentReal !== $destRootReal && !str_starts_with($parentReal, $destRootReal . DIRECTORY_SEPARATOR)) {
            $failed[] = "مسیر مقصد خارج از ریشه است: {$relative}";
            continue;
        }
        if ($existed) {
            $source = $backupFiles . '/' . $relative;
            if (!is_file($source) || is_link($source)) {
                $failed[] = "فایل پشتیبان موجود نیست: {$relative}";
                continue;
            }
            $sourceReal = realpath($source);
            $backupReal = realpath($backupFiles);
            if ($sourceReal === false || $backupReal === false || !str_starts_with($sourceReal, $backupReal . DIRECTORY_SEPARATOR)) {
                $failed[] = "مسیر فایل پشتیبان خارج از محدوده است: {$relative}";
                continue;
            }
            if (!is_dir($parent) && !mkdir($parent, 0755, true) && !is_dir($parent)) {
                $failed[] = "ساخت پوشه ممکن نشد: {$relative}";
                continue;
            }
            $parentReal = realpath($parent);
            if ($parentReal === false || ($parentReal !== $destRootReal && !str_starts_with($parentReal, $destRootReal . DIRECTORY_SEPARATOR))) {
                $failed[] = "پوشه مقصد از ریشه مجاز خارج شد: {$relative}";
                continue;
            }
            $tmp = $target . '.restore-' . bin2hex(random_bytes(4));
            if (!copy($sourceReal, $tmp) || !rename($tmp, $target)) {
                @unlink($tmp);
                $failed[] = "بازگردانی ناموفق: {$relative}";
                continue;
            }
        } elseif (is_file($target) && !unlink($target)) {
            $failed[] = "حذف فایل تازه نصب‌شده ناموفق: {$relative}";
        }
    }
};
$allowedRoots = ['app/', 'resources/', 'routes/', 'public/assets/', 'database/migrations/', 'bin/', 'tests/', 'docs/'];
$allowedExact = ['README.md', 'DEPLOY.md', 'CHANGELOG.md'];
foreach ($project as $path => $_) {
    $allowed = is_string($path) && (in_array($path, $allowedExact, true) || array_filter($allowedRoots, static fn ($prefix) => str_starts_with($path, $prefix)) !== []);
    $extension = is_string($path) ? strtolower(pathinfo($path, PATHINFO_EXTENSION)) : '';
    if (!$allowed || $path === 'public/index.php' || str_starts_with((string) $path, 'storage/') ||
        !in_array($extension, ['php', 'js', 'css', 'sql', 'md', 'json', 'svg', 'png', 'jpg', 'jpeg', 'webp', 'woff2', 'txt', 'sh', 'bat', 'html'], true) ||
        (str_starts_with((string) $path, 'public/') && in_array($extension, ['php', 'sh', 'bat', 'html'], true))) {
        $failed[] = "مسیر خارج از محدوده مجاز پروژه: " . (string) $path;
        unset($project[$path]);
    }
}
foreach ($mirrors as $path => $_) {
    if (!$validRelative($path) || !str_starts_with((string) $path, 'assets/')) {
        $failed[] = "مسیر نامعتبر در PUBLIC_MIRROR: " . (string) $path;
        unset($mirrors[$path]);
    }
}
$restoreSet($project, $base, $backupReal . '/files', 'پروژه');
if ($mirrors !== []) {
    $mirrorRoot = (string) ($index['mirror_root'] ?? '');
    $mirrorReal = $mirrorRoot !== '' ? realpath($mirrorRoot) : false;
    if ($mirrorReal === false || !is_dir($mirrorReal)) {
        $failed[] = "ریشه PUBLIC_MIRROR ثبت‌شده در پشتیبان پیدا نشد؛ mirror بازگردانی نشد.";
    } else {
        $restoreSet($mirrors, $mirrorReal, $backupReal . '/mirror/files', 'PUBLIC_MIRROR');
    }
}
$logDir = $base . '/storage/logs';
if (!is_dir($logDir)) @mkdir($logDir, 0750, true);
$log = '[' . date('c') . '] Emergency recovery #' . $id . ': ' . ($failed ? 'PARTIAL' : 'OK') . "\n" . implode("\n", $failed) . "\n";
@file_put_contents($logDir . '/update-recovery.log', $log, FILE_APPEND | LOCK_EX);
if (function_exists('opcache_reset')) @opcache_reset();
if ($failed) {
    fwrite(STDERR, implode("\n", $failed) . "\n");
    fwrite(STDERR, "بازیابی کامل نشد. دیتابیس همچنان جداگانه باید بررسی شود.\n");
    exit(5);
}
echo "فایل‌های پروژه و PUBLIC_MIRROR برای به‌روزرسانی #{$id} بازیابی شدند.\n";
echo "توجه: این فرمان دیتابیس و مهاجرت‌ها را بازنمی‌گرداند.\n";
