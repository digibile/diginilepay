<?php
declare(strict_types=1);

/**
 * نصب‌کننده‌ی وب (یک‌بار مصرف): بررسی نیازمندی‌ها ← اتصال دیتابیس ← ساخت .env ← جدول‌ها ← کاربران مدیر.
 * پس از نصب قفل می‌شود (storage/install.lock) و خودش را حذف می‌کند؛ اگر حذف نشد، دستی پاک کنید.
 */

// ریشه‌ی پروژه: حالت عادی = پوشه‌ی بالاتر از public؛ حالت «public_html جدا» = پوشه‌ی dbp کنار public_html
define('BASE_PATH', is_file(dirname(__DIR__) . '/app/bootstrap.php') ? dirname(__DIR__) : dirname(__DIR__) . '/dbp');
require BASE_PATH . '/app/bootstrap.php';

use App\Core\Env;

header('Content-Type: text/html; charset=utf-8');
header("Content-Security-Policy: default-src 'none'; style-src 'self'; img-src 'self' data:; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$lock = BASE_PATH . '/storage/install.lock';
$envFile = BASE_PATH . '/.env';
$local = Env::get('APP_ENV') === 'local';

function h(string $s): string
{
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function page(string $title, string $body, int $code = 200): never
{
    http_response_code($code);
    echo '<!doctype html><html lang="fa" dir="rtl"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex">'
        . '<title>' . h($title) . '</title><link rel="stylesheet" href="/assets/css/pages/install.css"></head><body><main class="ins">'
        . '<h1>نصب دیجی بایل پی</h1>' . $body . '</main></body></html>';
    exit;
}

if (is_file($lock)) {
    page('نصب انجام شده', '<p class="ins__msg">نصب قبلاً انجام شده است. این فایل (<code>public/install.php</code>) را از سرور حذف کنید.</p>', 410);
}

// نیازمندی‌ها
$checks = [];
$checks[] = ['PHP 8.1 یا بالاتر (فعلی: ' . PHP_VERSION . ')', PHP_VERSION_ID >= 80100, true];
foreach (['pdo_mysql', 'mbstring', 'openssl', 'curl', 'fileinfo', 'gd', 'zip'] as $ext) {
    $checks[] = ['افزونه‌ی ' . $ext, extension_loaded($ext), in_array($ext, ['pdo_mysql', 'mbstring', 'openssl'], true)];
}
$checks[] = ['نوشتن در storage/', is_writable(BASE_PATH . '/storage'), true];
$checks[] = ['نوشتن .env در ریشه‌ی پروژه', is_file($envFile) ? is_writable($envFile) : is_writable(BASE_PATH), true];
$ready = true;
foreach ($checks as [, $ok, $must]) {
    if ($must && !$ok) {
        $ready = false;
    }
}

// اگر .env از قبل دیتابیس دارد، نصب‌کننده را نمی‌پذیریم (جلوگیری از بازنویسی)
if (is_file($envFile) && trim((string) Env::get('DB_NAME', '')) !== '' && !$local) {
    page('پیکربندی موجود', '<p class="ins__msg">فایل <code>.env</code> از قبل دیتابیس دارد. برای نصب دستی از <code>php bin/migrate.php</code> و <code>php bin/seed.php</code> استفاده کنید، یا .env را پاک کنید و دوباره بیایید.</p>', 409);
}

session_set_cookie_params(['httponly' => true, 'samesite' => 'Strict', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
$_SESSION['t'] ??= bin2hex(random_bytes(16));

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$f = ['host' => 'localhost', 'port' => '3306', 'name' => '', 'user' => '', 'url' => $scheme . '://' . preg_replace('/[^A-Za-z0-9.\-:]/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''))];
$err = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $ready) {
    foreach (['host', 'port', 'name', 'user', 'url'] as $k) {
        $f[$k] = trim((string) ($_POST[$k] ?? $f[$k]));
    }
    $pass = (string) ($_POST['pass'] ?? '');
    do {
        if (!hash_equals($_SESSION['t'], (string) ($_POST['t'] ?? ''))) {
            $err = 'نشست منقضی شده؛ صفحه را دوباره باز کنید.';
            break;
        }
        foreach ([$f['host'], $f['port'], $f['name'], $f['user'], $pass, $f['url']] as $v) {
            if (preg_match('/[\r\n\0]/', $v)) {
                $err = 'مقدارها نباید خط جدید داشته باشند.';
                break 2;
            }
        }
        if (!preg_match('/^[A-Za-z0-9.\-_]{1,128}$/', $f['host']) || !preg_match('/^\d{2,5}$/', $f['port']) || !preg_match('/^[A-Za-z0-9_\-]{1,64}$/', $f['name']) || $f['user'] === '') {
            $err = 'مشخصات دیتابیس نامعتبر است (میزبان، پورت، نام دیتابیس، کاربر).';
            break;
        }
        if (!preg_match('#^https?://[A-Za-z0-9.\-]+(:\d{2,5})?$#', $f['url'])) {
            $err = 'آدرس سایت نامعتبر است (مثل https://pay.example.ir بدون / آخر).';
            break;
        }
        if (!$local && !str_starts_with($f['url'], 'https://')) {
            $err = 'آدرس سایت باید https باشد. ابتدا SSL دامنه را فعال کنید.';
            break;
        }
        $dsn = $local && ($t = getenv('INSTALL_TEST_DSN')) ? $t : sprintf('mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4', $f['host'], $f['port'], $f['name']);
        try {
            $pdo = new PDO($dsn, $f['user'], $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 8]);
            $has = $pdo->query(str_starts_with($dsn, 'sqlite') ? "SELECT COUNT(*) FROM sqlite_master WHERE name = 'companies'" : "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = 'companies'")->fetchColumn();
        } catch (Throwable $e) {
            $err = 'اتصال به دیتابیس ممکن نشد. نام دیتابیس، کاربر، رمز و میزبان را بررسی کنید و مطمئن شوید کاربر به دیتابیس دسترسی کامل دارد. (' . h(preg_replace('/\s+/', ' ', mb_substr($e->getMessage(), 0, 160))) . ')';
            break;
        }
        if ((int) $has > 0) {
            $err = 'این دیتابیس از قبل جدول دارد. دیتابیس خالی بسازید (برای دیتابیس دارای داده از «php bin/migrate.php» استفاده کنید).';
            break;
        }
        // نوشتن .env
        $tpl = is_file(BASE_PATH . '/.env.example') ? (string) file_get_contents(BASE_PATH . '/.env.example') : '';
        $vals = ['APP_ENV' => $local ? 'local' : 'production', 'APP_DEBUG' => '0', 'DB_HOST' => $f['host'], 'DB_PORT' => $f['port'], 'DB_NAME' => $f['name'], 'DB_USER' => $f['user'], 'DB_PASS' => $pass, 'APP_URL' => $f['url'], 'APP_KEY' => bin2hex(random_bytes(32)), 'UPDATE_ENABLED' => '1'];
        if ($local && ($t = getenv('INSTALL_TEST_DSN'))) {
            $vals['DB_DSN'] = $t;
        }
        $lines = [];
        $seen = [];
        foreach (preg_split('/\R/', $tpl) as $ln) {
            if (preg_match('/^([A-Z_]+)=/', $ln, $m) && isset($vals[$m[1]])) {
                $lines[] = $m[1] . '=' . $vals[$m[1]];
                $seen[$m[1]] = true;
            } else {
                $lines[] = $ln;
            }
        }
        foreach ($vals as $k => $v) {
            if (!isset($seen[$k])) {
                $lines[] = $k . '=' . $v;
            }
        }
        if (file_put_contents($envFile, implode("\n", $lines) . "\n", LOCK_EX) === false) {
            $err = 'نوشتن فایل .env ممکن نشد؛ دسترسی پوشه‌ی ریشه را بررسی کنید.';
            break;
        }
        @chmod($envFile, 0600);
        Env::load($envFile);
        @set_time_limit(300);
        try {
            \App\Core\Migrator::run(BASE_PATH . '/database/migrations');
            $pw = \App\Services\InitialSeed::run();
        } catch (Throwable $e) {
            @unlink($envFile);
            $err = 'ساخت جدول‌ها خطا داد: ' . h(preg_replace('/\s+/', ' ', mb_substr($e->getMessage(), 0, 300))) . ' — دیتابیس را خالی کنید و دوباره تلاش کنید.';
            break;
        }
        if ($pw === null) {
            $err = 'داده‌ی اولیه قبلاً وجود دارد.';
            break;
        }
        file_put_contents($lock, date('c') . "\n");
        $self = @unlink(__FILE__);
        session_destroy();
        $rows = '';
        foreach ($pw as $u => $p) {
            $rows .= '<tr><th>' . h($u) . '</th><td><code class="ltr">' . h($p) . '</code></td></tr>';
        }
        page('نصب کامل شد', '<p class="ins__ok">نصب با موفقیت انجام شد.</p><p>رمزهای اولیه را <b>همین حالا</b> ذخیره کنید؛ دوباره نمایش داده نمی‌شوند. بعد از ورود، رمز را عوض و تأیید دومرحله‌ای را فعال کنید.</p><table class="ins__t">' . $rows . '</table>'
            . '<p><a class="ins__btn" href="/login">ورود به سامانه</a></p>'
            . '<p class="ins__hint">' . ($self ? 'فایل نصب‌کننده خودکار حذف شد.' : '<b>هشدار:</b> فایل <code>public/install.php</code> حذف نشد؛ آن را دستی پاک کنید (با وجود قفل، غیرفعال است).') . ' گام‌های بعدی: کرون‌ها طبق DEPLOY.md و ثبت کلیدها در «تنظیمات ارتباطات».</p>');
    } while (false);
}

$li = '';
foreach ($checks as [$label, $ok, $must]) {
    $li .= '<li class="' . ($ok ? 'ok' : ($must ? 'bad' : 'warn')) . '">' . h($label) . ($ok ? '' : ($must ? ' — لازم است' : ' — توصیه می‌شود')) . '</li>';
}
$form = '';
if ($ready) {
    $in = static fn (string $n, string $label, string $v, string $extra = '') => '<label>' . h($label) . '<input name="' . $n . '" value="' . h($v) . '" ' . $extra . ' required></label>';
    $form = '<form method="post" autocomplete="off"><input type="hidden" name="t" value="' . h($_SESSION['t']) . '">'
        . '<h2>اتصال دیتابیس MySQL</h2>'
        . '<div class="ins__g">' . $in('host', 'میزبان', $f['host'], 'dir="ltr"') . $in('port', 'پورت', $f['port'], 'dir="ltr" inputmode="numeric"') . '</div>'
        . '<div class="ins__g">' . $in('name', 'نام دیتابیس', $f['name'], 'dir="ltr"') . $in('user', 'کاربر دیتابیس', $f['user'], 'dir="ltr"') . '</div>'
        . '<label>رمز دیتابیس<input type="password" name="pass" dir="ltr" autocomplete="new-password"></label>'
        . '<h2>آدرس سایت</h2>' . $in('url', 'آدرس کامل (https)', $f['url'], 'dir="ltr"')
        . '<button class="ins__btn" type="submit">نصب</button></form>';
}
page('نصب دیجی بایل پی', ($err !== '' ? '<p class="ins__err">' . $err . '</p>' : '') . '<h2>بررسی نیازمندی‌ها</h2><ul class="ins__c">' . $li . '</ul>' . ($ready ? '' : '<p class="ins__err">موارد «لازم است» را در تنظیمات PHP/دسترسی‌ها رفع کنید و صفحه را تازه کنید.</p>') . $form
    . '<p class="ins__hint">قبل از نصب: دیتابیس خالی با کدگذاری utf8mb4 و کاربر آن را در DirectAdmin بسازید، و Document Root دامنه را روی پوشه‌ی <code>public/</code> بگذارید.</p>');
