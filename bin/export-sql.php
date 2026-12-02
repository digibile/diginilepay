<?php
declare(strict_types=1);

/**
 * ساخت فایل‌های نصب آماده‌ی phpMyAdmin در database/install/:
 *   schema.sql  ← مجموع Migrationهای MySQL به ترتیب + ثبت نسخه‌ها در schema_migrations
 *   data.sql    ← داده‌ی اولیه (شرکت‌ها، نقش‌ها و مجوزها، سرفصل حسابداری، دو کاربر مدیر) از یک دیتابیس seed‌شده
 * استفاده:   DB_DSN=sqlite:/tmp/x.db php bin/migrate.php && DB_DSN=sqlite:/tmp/x.db php bin/seed.php && DB_DSN=sqlite:/tmp/x.db php bin/export-sql.php
 *   php bin/export-sql.php --check   ← فهرست جدول‌های schema.sql را با دیتابیس مهاجرت‌شده مقایسه می‌کند (برای تست)
 */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database as DB;

$dir = BASE_PATH . '/database/migrations';
$out = BASE_PATH . '/database/install';
$files = array_merge(glob("$dir/*.sql") ?: [], glob("$dir/*.php") ?: []);
usort($files, static fn ($a, $b) => strcmp(basename($a), basename($b)));

if (in_array('--check', $argv, true)) {
    $schema = (string) file_get_contents("$out/schema.sql");
    preg_match_all('/CREATE TABLE (?:IF NOT EXISTS )?`?(\w+)`?/i', $schema, $m);
    $inSql = array_unique($m[1]);
    $inDb = array_column(DB::all("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"), 'name');
    $missing = array_diff($inDb, $inSql, ['schema_migrations']);
    $extra = array_diff($inSql, $inDb, ['schema_migrations']);
    $versions = count($files);
    preg_match_all("/INSERT INTO schema_migrations .*?\('([^']+)'/", $schema, $mv);
    $okVer = count(array_unique($mv[1])) >= $versions;
    echo $missing || $extra || !$okVer ? 'install-sql: MISMATCH missing=' . implode(',', $missing) . ' extra=' . implode(',', $extra) . ' versions=' . count($mv[1]) . "/$versions\n" : 'install-sql: schema.sql matches migrated schema (' . count($inDb) . " tables, $versions versions)\n";
    exit($missing || $extra || !$okVer ? 1 : 0);
}

// ---- schema.sql
$s = "-- دیجی بایل پی — ساختار کامل دیتابیس (MySQL 8 / MariaDB 10.4+)\n-- تولیدشده توسط bin/export-sql.php از Migrationهای نسخه‌بندی‌شده؛ دستی ویرایش نکنید.\n"
    . "-- روش ورود: phpMyAdmin → دیتابیس خالی را انتخاب کنید → Import → ابتدا schema.sql و بعد data.sql\n"
    . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n"
    . "CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;\n\n";
foreach ($files as $f) {
    $v = basename($f);
    if (str_ends_with($f, '.sql')) {
        $s .= "-- ===== $v =====\n" . rtrim((string) file_get_contents($f)) . "\n\n";
    } elseif ($v === '064_loan_cancel.php') {
        $s .= "-- ===== $v =====\nALTER TABLE loans MODIFY COLUMN status VARCHAR(20) NOT NULL DEFAULT 'pending';\n\n";
    } elseif ($v === '062_wallet_withdraw.php') {
        // اثر ساختاری این مهاجرت PHP (فقط MySQL): نوع تراکنش کیف پول از ENUM به VARCHAR
        $s .= "-- ===== $v =====\nALTER TABLE wallet_transactions MODIFY COLUMN type VARCHAR(20) NOT NULL;\n\n";
    } else {
        $s .= "-- ===== $v (مهاجرت داده‌ای PHP؛ اثر آن در data.sql است) =====\n\n";
    }
    $s .= "INSERT INTO schema_migrations (version, applied_at) VALUES ('$v', NOW());\n\n";
}
$s .= "SET FOREIGN_KEY_CHECKS = 1;\n";
file_put_contents("$out/schema.sql", $s);

// ---- data.sql (از دیتابیس seed‌شده)
$tables = array_column(DB::all("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"), 'name');
$skip = ['menu_items', 'schema_migrations', 'audit_logs', 'sessions', 'login_attempts', 'api_rate'];
$d = "-- دیجی بایل پی — داده‌ی اولیه (شرکت مادر + برند، نقش‌ها و مجوزها، سرفصل حسابداری، کاربران مدیر)\n-- رمز کاربران مدیر هش‌شده است؛ رمز اولیه جداگانه به شما تحویل داده می‌شود و باید بلافاصله پس از ورود تغییر کند.\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";
$esc = static fn (string $v): string => "'" . str_replace(["\\", "'", "\0", "\n", "\r", "\x1a"], ['\\\\', "''", '\\0', '\\n', '\\r', '\\Z'], $v) . "'";
foreach ($tables as $t) {
    if (in_array($t, $skip, true)) {
        continue;
    }
    $rows = DB::all("SELECT * FROM \"$t\" ORDER BY 1");
    if (!$rows) {
        continue;
    }
    $cols = '`' . implode('`, `', array_keys($rows[0])) . '`';
    foreach (array_chunk($rows, 100) as $chunk) {
        $vals = array_map(static fn ($r) => '(' . implode(', ', array_map(static fn ($v) => $v === null ? 'NULL' : (is_int($v) || is_float($v) ? (string) $v : $esc((string) $v)), $r)) . ')', $chunk);
        $d .= "INSERT INTO `$t` ($cols) VALUES\n" . implode(",\n", $vals) . ";\n";
    }
    $d .= "\n";
}
$d .= "SET FOREIGN_KEY_CHECKS = 1;\n";
file_put_contents("$out/data.sql", $d);
echo "Wrote $out/schema.sql (" . strlen($s) . " bytes) and data.sql (" . strlen($d) . " bytes)\n";
