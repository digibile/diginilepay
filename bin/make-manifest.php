#!/usr/bin/env php
<?php
declare(strict_types=1);

/** فهرست SHA-256 همه‌ی فایل‌های برنامه را در app/Core/files.json می‌نویسد (برای «بررسی سلامت فایل‌ها»). پیش از ساخت بسته اجرا شود. */
$root = dirname(__DIR__);
$roots = ['app', 'resources', 'routes', 'public/assets', 'database/migrations', 'bin'];
$out = [];
foreach ($roots as $r) {
    if (!is_dir("$root/$r")) {
        continue;
    }
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/$r", FilesystemIterator::SKIP_DOTS)) as $f) {
        $rel = substr($f->getPathname(), strlen($root) + 1);
        if ($f->isFile() && $rel !== 'app/Core/files.json') {
            $out[$rel] = hash_file('sha256', $f->getPathname());
        }
    }
}
ksort($out);
file_put_contents("$root/app/Core/files.json", json_encode($out, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) . "\n");
echo count($out) . " فایل ثبت شد.\n";
