<?php
declare(strict_types=1);

// آزمون خالص سرویس به‌روزرسانی روی یک پوشه‌ی پروژه‌ی موقت (BASE_PATH جداگانه): مسیر مجاز، امضا، هش، نحو، نصب، خطا و بازگردانی.
putenv('DB_DSN=sqlite::memory:');
putenv('APP_ENV=local');
putenv('UPDATE_ENABLED=1');
putenv('UPDATE_SIGNING_KEY=' . str_repeat('k', 40));
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database as DB;
use App\Core\Migrator;
use App\Services\UpdateService as U;

$fails = 0;
$total = 0;
function check(string $n, bool $ok): void { global $fails, $total; $total++; if (!$ok) { $fails++; echo "FAIL  $n\n"; } }

Migrator::run(BASE_PATH . '/database/migrations');
$legacyUpdateId = DB::insert("INSERT INTO system_updates (name, version, description, status, files_count, migrations, package_sha256, signed, log, created_at) VALUES (?, ?, ?, 'applied', 0, '', ?, 0, '', ?)", ['legacy-release', '1.0.76', 'legacy', str_repeat('a', 64), date('Y-m-d H:i:s')]);
$backfillSql = (string) file_get_contents(BASE_PATH . '/database/migrations/105_persistent_update_release_archive.sql');
DB::exec("DELETE FROM schema_migrations WHERE version = ?", ['105_persistent_update_release_archive.sql']);
Migrator::run(BASE_PATH . '/database/migrations', ['105_persistent_update_release_archive.sql']);
$backfilledCommit = DB::scalar("SELECT json_extract(release_notes_json, '$.source_commit') FROM system_updates WHERE id = ?", [$legacyUpdateId]);
check('migration 105: legacy 1.0.76 release source commit is backfilled', $backfilledCommit === '8e1175651018e900093455ddf42244cab8186a72');
DB::exec("DELETE FROM schema_migrations WHERE version = ?", ['105_persistent_update_release_archive.sql']);
Migrator::run(BASE_PATH . '/database/migrations', ['105_persistent_update_release_archive.sql']);
check('migration 105: backfill is idempotent', DB::scalar("SELECT json_extract(release_notes_json, '$.source_commit') FROM system_updates WHERE id = ?", [$legacyUpdateId]) === $backfilledCommit);
// سیاست reconcile: فقط فایل‌های غایب، هرگز migration بسته‌ی قدیمی را اجرا نکن.
$policyVersion = \App\Core\Version::CURRENT;
check('version policy: reconcile never runs migrations from an older package', !U::shouldRunMigrations('reconcile', '1.0.0', $policyVersion));
check('version policy: newer upgrade still runs migrations', U::shouldRunMigrations('upgrade', '999.0.0', $policyVersion));
// مسیرهای مجاز
check('path: app file ok', U::pathAllowed('app/Services/X.php'));
check('path: traversal rejected', !U::pathAllowed('app/../.env') && !U::pathAllowed('../x.php') && !U::pathAllowed('app//x.php'));
check('path: .env/hidden/storage/index rejected', !U::pathAllowed('.env') && !U::pathAllowed('app/.hidden.php') && !U::pathAllowed('storage/x.php') && !U::pathAllowed('public/index.php'));
check('path: outside roots / bad ext rejected', !U::pathAllowed('vendor/x.php') && !U::pathAllowed('app/x.exe') && !U::pathAllowed('public/shell.php'));
check('path: no executable files in web root', !U::pathAllowed('public/assets/x.php') && !U::pathAllowed('public/assets/x.html') && U::pathAllowed('public/assets/js/x.js'));
check('path: migrations never deletable', U::pathAllowed('database/migrations/900_x.sql') && !U::pathAllowed('database/migrations/900_x.sql', true));

function mkzip(array $files, array $opt = []): string
{
    $m = ['name' => $opt['name'] ?? 'تست', 'version' => $opt['version'] ?? \App\Core\Version::CURRENT, 'description' => 'd', 'files' => [], 'delete' => $opt['delete'] ?? []];
    foreach ($files as $p => $c) { $m['files'][$p] = $opt['badhash'] ?? hash('sha256', $c); }
    $json = json_encode($m, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $f = tempnam(sys_get_temp_dir(), 'upd') ;
    $z = new ZipArchive(); $z->open($f, ZipArchive::OVERWRITE);
    $z->addFromString('manifest.json', $json);
    if (($opt['sign'] ?? true)) { $z->addFromString('manifest.sig', hash_hmac('sha256', $json, $opt['key'] ?? str_repeat('k', 40))); }
    foreach ($files as $p => $c) { $z->addFromString('payload/' . $p, $c); }
    foreach ($opt['extra'] ?? [] as $p => $c) { $z->addFromString('payload/' . $p, $c); }
    $z->close();
    return $f;
}
$rel = 'app/Services/ZzUpdateProbe.php';
$currentParts = array_map('intval', explode('.', \App\Core\Version::CURRENT));
$currentParts[2]++;
$upgradeVersion = implode('.', $currentParts);
$good = ['<?php return 1;' . "\n", $rel];
$z = mkzip([$rel => "<?php\nreturn 'v1';\n", 'database/migrations/990_probe.sql' => "CREATE TABLE zz_probe (id INTEGER PRIMARY KEY);\n"], ['version' => $upgradeVersion]);
$r = U::inspect($z);
check('inspect: valid signed package ok', $r['ok'] && $r['signed'] && count($r['files']) === 2 && $r['migrations'] === ['990_probe.sql']);
check('inspect: pending copy stored', $r['token'] !== '' && U::pendingPath($r['token']) !== null);
check('inspect: unsigned rejected when key set', !U::inspect(mkzip([$rel => "<?php\n"], ['sign' => false]))['ok']);
putenv('UPDATE_SIGNING_KEY=');
$unsignedWithoutKey = U::inspect(mkzip([$rel => "<?php\n"], ['sign' => false]));
check('inspect: missing signing key fails closed', !$unsignedWithoutKey['ok'] && !$unsignedWithoutKey['signed']);
putenv('UPDATE_SIGNING_KEY=' . str_repeat('k', 40));
check('inspect: wrong key rejected', !U::inspect(mkzip([$rel => "<?php\n"], ['key' => str_repeat('z', 40)]))['ok']);
check('inspect: tampered hash rejected', !U::inspect(mkzip([$rel => "<?php\n"], ['badhash' => str_repeat('0', 64)]))['ok']);
check('inspect: php syntax error rejected', !U::inspect(mkzip([$rel => "<?php\nfunction ( {\n"]))['ok']);
check('inspect: .env path rejected', !U::inspect(mkzip(['.env' => 'x']))['ok']);
check('inspect: extra unlisted file rejected', !U::inspect(mkzip([$rel => "<?php\n"], ['extra' => ['app/evil.php' => '<?php']]))['ok']);
check('inspect: not a zip rejected', !U::inspect(__FILE__)['ok']);

$orig = file_exists(BASE_PATH . '/' . $rel);
$res = U::install($r['token'], 1);
check('install: success', $res['ok'] && is_file(BASE_PATH . '/' . $rel) && DB::scalar("SELECT status FROM system_updates WHERE id = " . (int) $res['id']) === 'applied');
$releaseArchive = U::releasePackagePath((int) $res['id']);
$releaseHash = (string) DB::scalar('SELECT package_sha256 FROM system_updates WHERE id = ?', [(int) $res['id']]);
check('install: original ZIP is archived with matching SHA-256', is_file($releaseArchive) && hash_equals($releaseHash, (string) hash_file('sha256', $releaseArchive)));
check('install: migration applied', (int) DB::scalar("SELECT COUNT(*) FROM schema_migrations WHERE version = '990_probe.sql'") === 1);
check('install: log has entries', count($res['log']) >= 5 && str_contains(implode("\n", $res['log']), 'نصب با موفقیت'));
check('install: duplicate upgrade blocked but explicit reinstall allowed', !U::inspect(mkzip([$rel => "<?php\nreturn 'v1';\n"]), null, 'upgrade')['ok'] && U::inspect(mkzip([$rel => "<?php\nreturn 'v1';\n"]), null, 'reinstall')['ok']);

// نصب دوم: فایل موجود را تغییر می‌دهد، مهاجرت خراب → بازگردانی خودکار فایل
$bad = mkzip([$rel => "<?php\nreturn 'v2';\n", 'database/migrations/991_bad.sql' => "CREATE TABLE zz_bad (id INTEGER); INSERT INTO nonexistent_table VALUES (1);\n"], ['version' => implode('.', [$currentParts[0], $currentParts[1], $currentParts[2] + 1])]);
$r2 = U::inspect($bad);
$res2 = U::install($r2['token'], 1);
check('install: bad migration fails', !$res2['ok'] && DB::scalar('SELECT status FROM system_updates WHERE id = ' . (int) $res2['id']) === 'failed');
$failedArchive = U::releasePackagePath((int) $res2['id']);
check('install: failed release ZIP is also retained', is_file($failedArchive) && hash_equals((string) DB::scalar('SELECT package_sha256 FROM system_updates WHERE id = ?', [(int) $res2['id']]), (string) hash_file('sha256', $failedArchive)));
check('install: files rolled back automatically', trim((string) file_get_contents(BASE_PATH . '/' . $rel)) === "<?php\nreturn 'v1';" && !is_file(BASE_PATH . '/database/migrations/991_bad.sql'));
// بازگردانی دستی آخرین نصب
$rb = U::rollback((int) $res['id'], 1);
check('rollback: removes new file, status rolled_back', $rb['ok'] && !is_file(BASE_PATH . '/' . $rel) && DB::scalar('SELECT status FROM system_updates WHERE id = ' . (int) $res['id']) === 'rolled_back');
check('rollback: release ZIP remains downloadable after rollback', is_file($releaseArchive) && hash_equals($releaseHash, (string) hash_file('sha256', $releaseArchive)));
// سقف آپلود
check('limits: ini sizes parse (K/M/G/unlimited)', U::iniBytes('512K') === 524288 && U::iniBytes('64M') === 67108864 && U::iniBytes('1G') === 1073741824 && U::iniBytes('-1') === PHP_INT_MAX && U::iniBytes('0') === PHP_INT_MAX);
check('limits: default app cap is 5000MB and chunked total is independent of PHP request cap', U::maxZip() === 5000 * 1024 * 1024 && U::effectiveLimit() === U::maxZip());
check('limits: per-file memory caps are enforced', U::MAX_ENTRY_BYTES === 128 * 1024 * 1024 && U::MAX_CODE_ENTRY_BYTES === 16 * 1024 * 1024);
check('limits: large chunked transfers allow long processing windows', U::LIMIT_DEFAULTS['exec_s'] === 3600);
check('limits: chunk size is positive, <= 2MB and below the PHP limit', U::chunkBytes() >= 128 * 1024 && U::chunkBytes() <= 2 * 1024 * 1024 && (U::phpLimit() >= PHP_INT_MAX / 2 || U::chunkBytes() < U::phpLimit()));
check('chunk plan: exact count and final partial chunk', U::expectedChunkCount(2500, 1000) === 3 && U::expectedChunkSize(2500, 1000, 2) === 500);
check('chunk plan: invalid index and count rejected', U::expectedChunkSize(2500, 1000, 3) === 0 && U::validChunkPlan(2500, 1000, 3) && !U::validChunkPlan(2500, 1000, 4));
// تنظیمات حجم قابل تغییر از پنل
$bak = []; foreach ([BASE_PATH . '/public/.user.ini', BASE_PATH . '/.user.ini'] as $f) { $bak[$f] = is_file($f) ? file_get_contents($f) : null; }
$lf = U::dir() . '/limits.json'; $lbak = is_file($lf) ? file_get_contents($lf) : null;
check('limits save: out-of-range values are rejected', !U::saveLimits(['max_mb' => '9999', 'php_upload_mb' => '64', 'memory_mb' => '512', 'exec_s' => '300'])['ok'] && !U::saveLimits(['max_mb' => 'x', 'php_upload_mb' => '64', 'memory_mb' => '512', 'exec_s' => '300'])['ok']);
$sv = U::saveLimits(['max_mb' => '١٢٠٠', 'php_upload_mb' => '64', 'memory_mb' => '1024', 'exec_s' => '600']);
check('limits save: valid values (Persian digits ok) are saved, app cap changes at once', $sv['ok'] && U::maxZip() === 1200 * 1024 * 1024 && U::limitsEffective()['php_upload_mb'] === 64);
$sv5 = U::saveLimits(['max_mb' => '5000', 'php_upload_mb' => '64', 'memory_mb' => '1024', 'exec_s' => '600']);
check('limits save: 5000MB total package cap is accepted without requiring 5000MB PHP uploads', $sv5['ok'] && U::maxZip() === 5000 * 1024 * 1024 && U::chunkBytes() <= 2 * 1024 * 1024);
$ini = (string) @file_get_contents(BASE_PATH . '/public/.user.ini');
check('limits save: .user.ini written with upload/post/memory/time values', str_contains($ini, 'upload_max_filesize = 64M') && str_contains($ini, 'post_max_size = 72M') && str_contains($ini, 'memory_limit = 1024M') && str_contains($ini, 'max_execution_time = 600'));
foreach ($bak as $f => $c) { if ($c === null) { @unlink($f); } else { file_put_contents($f, $c); } }
if ($lbak === null) { @unlink($lf); } else { file_put_contents($lf, $lbak); }
check('routes: package download route is deferred for an already-loaded legacy controller', str_contains((string) file_get_contents(BASE_PATH . '/routes/parts/updates.php'), "if (method_exists(\$c, 'downloadPackage'))"));
check('routes: every handler exists', U::routeProblems() === []);
check('version: constant is semver', (bool) preg_match('/^\d+\.\d+\.\d+$/', \App\Core\Version::CURRENT));
// پاکسازی فایل‌های آزمایشی پس از اثبات ماندگاری آرشیوها
foreach ([(int) $res['id'], (int) $res2['id']] as $releaseId) {
    $releaseDir = U::dir('releases/' . $releaseId);
    foreach (glob($releaseDir . '/*') ?: [] as $releaseFile) { @unlink($releaseFile); }
    @rmdir($releaseDir);
}
@unlink(BASE_PATH . '/database/migrations/990_probe.sql');
foreach (glob(U::dir('pending') . '/*.zip') ?: [] as $f) { @unlink($f); }
echo $fails === 0 ? "update_unit: all $total checks passed\n" : "update_unit: $fails of $total FAILED\n";
exit($fails === 0 ? 0 : 1);
