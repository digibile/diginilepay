#!/usr/bin/env php
<?php
declare(strict_types=1);

/**
 * ساخت بسته‌ی به‌روزرسانی امضاشده برای نصب از پنل (/updates).
 *   php bin/make-update.php --name="نام" --version=2026.11.25 --out=update.zip [--desc="توضیح"] [--delete=مسیر ...] مسیر1 مسیر2 ...
 * مسیرها نسبت به ریشه‌ی پروژه‌اند (فایل یا پوشه). کلید UPDATE_SIGNING_KEY حداقل ۳۲ نویسه و برای ساخت بسته الزامی است.
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\UpdateService;

$opt = ['name' => '', 'version' => '', 'out' => 'update.zip', 'desc' => ''];
$paths = [];
$del = [];
$unsignedDev = in_array('--unsigned-dev', $argv, true);
if ($unsignedDev && getenv('UPDATE_ALLOW_UNSIGNED') !== '1') {
    fwrite(STDERR, "حالت بسته‌ی بدون امضا فقط با UPDATE_ALLOW_UNSIGNED=1 و برای توسعه مجاز است.\\n");
    exit(1);
}
foreach (array_slice($argv, 1) as $a) {
    if (preg_match('/^--(name|version|out|desc)=(.*)$/s', $a, $m)) {
        $opt[$m[1]] = $m[2];
    } elseif ($a === '--unsigned-dev') {
        continue;
    } elseif (str_starts_with($a, '--delete=')) {
        $del[] = substr($a, 9);
    } else {
        $paths[] = $a;
    }
}
if ($opt['name'] === '' || !preg_match('/^[0-9A-Za-z._\-]{1,30}$/', $opt['version']) || (!$paths && !$del)) {
    fwrite(STDERR, "استفاده: php bin/make-update.php --name=NAME --version=1.0.1 [--out=update.zip] [--desc=...] [--delete=path] path...\n");
    exit(1);
}
$root = BASE_PATH;
$files = [];
$add = static function (string $rel) use (&$files, $root): void {
    $rel = ltrim(str_replace('\\', '/', $rel), './');
    $full = $root . '/' . $rel;
    if (is_link($full)) {
        fwrite(STDERR, "پیوند نمادین در ورودی بسته مجاز نیست: $rel\n");
        exit(1);
    }
    if (is_dir($full)) {
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($full, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            $path = $f->getPathname();
            if (is_link($path)) {
                fwrite(STDERR, "پوشه یا فایل پیوند نمادین در ورودی بسته مجاز نیست: " . substr($path, strlen($root) + 1) . "\n");
                exit(1);
            }
            if ($f->isFile()) {
                $files[substr($path, strlen($root) + 1)] = true;
            }
        }
    } elseif (is_file($full)) {
        $files[$rel] = true;
    } else {
        fwrite(STDERR, "پیدا نشد: $rel\n");
        exit(1);
    }
};
foreach ($paths as $p) {
    $add($p);
}
ksort($files);
$manifest = ['name' => $opt['name'], 'version' => $opt['version'], 'description' => $opt['desc'], 'created_at' => date('c'), 'files' => [], 'delete' => array_values($del)];
foreach (array_keys($files) as $p) {
    if (!UpdateService::pathAllowed($p)) {
        fwrite(STDERR, "مسیر مجاز نیست (نادیده گرفته شد): $p\n");
        unset($files[$p]);
        continue;
    }
    $manifest['files'][$p] = hash_file('sha256', $root . '/' . $p);
}
foreach ($del as $d) {
    if (!UpdateService::pathAllowed($d, true)) {
        fwrite(STDERR, "مسیر حذف مجاز نیست: $d\n");
        exit(1);
    }
}
if ($manifest['files'] === [] && $del === []) {
    fwrite(STDERR, "هیچ فایل مجازی برای بسته باقی نمانده است.\n");
    exit(1);
}
$key = (string) (getenv('UPDATE_SIGNING_KEY') ?: \App\Core\Env::get('UPDATE_SIGNING_KEY', ''));
if (!$unsignedDev && strlen($key) < 32) {
    fwrite(STDERR, "خطا: UPDATE_SIGNING_KEY باید حداقل ۳۲ نویسه باشد؛ بسته بدون امضا ساخته نمی‌شود.\n");
    exit(1);
}
$json = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
if (!is_string($json)) {
    fwrite(STDERR, "ساخت manifest ناموفق بود.\n");
    exit(1);
}
$zip = new ZipArchive();
@unlink($opt['out']);
if ($zip->open($opt['out'], ZipArchive::CREATE) !== true) {
    fwrite(STDERR, "ساخت zip ممکن نشد\n");
    exit(1);
}
$ok = $zip->addFromString('manifest.json', $json);
if (!$unsignedDev) {
    $ok = $zip->addFromString('manifest.sig', hash_hmac('sha256', $json, $key)) && $ok;
}
foreach (array_keys($files) as $p) {
    $ok = $zip->addFile($root . '/' . $p, 'payload/' . $p) && $ok;
}
if (!$ok || !$zip->close()) {
    @unlink($opt['out']);
    fwrite(STDERR, "نوشتن کامل بسته ZIP ناموفق بود.\n");
    exit(1);
}
echo 'بسته ساخته شد: ' . $opt['out'] . ' (' . count($files) . " فایل، " . ($unsignedDev ? 'بدون امضا (فقط توسعه)' : 'امضاشده') . ")\n";
