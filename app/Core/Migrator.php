<?php
declare(strict_types=1);

namespace App\Core;

/** اجرای Migrationهای نسخه‌بندی‌شده. روی MySQL مستقیم؛ روی SQLite (فقط برای تست) با ترجمه ساده DDL. */
final class Migrator
{
    public static function migrationOrderAllowed(string $candidate, array $applied): bool
    {
        if (!preg_match('/^(\\d+)/', basename($candidate), $candidateMatch)) return true;
        $number = (int) $candidateMatch[1];
        foreach ($applied as $name) {
            if (preg_match('/^(\\d+)/', basename((string) $name), $appliedMatch)
                && (int) $appliedMatch[1] > $number) {
                return false;
            }
        }
        return true;
    }

    /** نام‌های ثبت‌نشده‌ای که ترتیب اجرای آن‌ها با تاریخچه پایگاه داده سازگار است. */
    public static function pendingNames(array $names): array
    {
        if (!$names) return [];
        $pdo = Database::pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL)');
        $done = array_column(Database::all('SELECT version FROM schema_migrations'), 'version');
        return array_values(array_filter(array_unique($names), static fn ($name) =>
            !in_array($name, $done, true) && self::migrationOrderAllowed((string) $name, $done)
        ));
    }

    /** مهاجرت‌های قدیمیِ ثبت‌نشده که به دلیل ثبت مهاجرت جدیدتر باید متوقف شوند. */
    public static function blockedNames(array $names): array
    {
        if (!$names) return [];
        $pdo = Database::pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL)');
        $done = array_column(Database::all('SELECT version FROM schema_migrations'), 'version');
        return array_values(array_filter(array_unique($names), static fn ($name) =>
            !in_array($name, $done, true) && !self::migrationOrderAllowed((string) $name, $done)
        ));
    }

    /** اجرای همه مهاجرت‌ها یا فقط فهرست صریح همین بسته. */
    public static function run(string $dir, ?array $only = null): array
    {
        $pdo = Database::pdo();
        $pdo->exec(
            'CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at DATETIME NOT NULL)'
        );
        $done = array_column(Database::all('SELECT version FROM schema_migrations'), 'version');
        $files = array_merge(glob(rtrim($dir, '/') . '/*.sql') ?: [], glob(rtrim($dir, '/') . '/*.php') ?: []);
        if ($only !== null) {
            $allowed = array_fill_keys($only, true);
            $files = array_values(array_filter($files, static fn ($file) => isset($allowed[basename($file)])));
        }
        usort($files, static fn ($a, $b) => strcmp(basename($a), basename($b)));
        $applied = [];
        foreach ($files as $file) {
            $version = basename($file);
            if (in_array($version, $done, true)) {
                continue;
            }
            if (str_ends_with($file, '.php')) {
                // مهاجرت داده‌ای: فایل PHP یک Closure برمی‌گرداند (برای کارهایی که با SQL خالص قابل حمل بین MySQL و SQLite نیست)
                (require $file)();
            } else {
                foreach (self::statements((string) file_get_contents($file)) as $n => $sql) {
                    try {
                        $pdo->exec(Database::isSqlite() ? self::toSqlite($sql) : $sql);
                    } catch (\PDOException $e) {
                        // DDL در MySQL تراکنشی نیست: اگر اجرای قبلی همین فایل نیمه‌کاره مانده، ساختارِ موجود را رد می‌کنیم تا اجرای دوباره ممکن باشد
                        if (self::isAlreadyApplied($e)) {
                            continue;
                        }
                        throw new \RuntimeException("مهاجرت {$version}، دستور شماره " . ($n + 1) . ' ناموفق بود: ' . $e->getMessage()
                            . ' — دستورهای قبلی همین فایل ممکن است اعمال شده باشند؛ پس از رفع علت، همان فرمان را دوباره اجرا کنید.', 0, $e);
                    }
                }
            }
            Database::exec('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)', [$version, date('Y-m-d H:i:s')]);
            $applied[] = $version;
        }
        return $applied;
    }

    /** MySQL: 1050 جدول موجود، 1060 ستون تکراری، 1061 نام ایندکس تکراری؛ SQLite: «already exists» / «duplicate column» */
    public static function isAlreadyApplied(\PDOException $e): bool
    {
        $code = (int) ($e->errorInfo[1] ?? 0);
        if (in_array($code, [1050, 1060, 1061], true)) {
            return true;
        }
        return !Database::isSqlite() ? false : (bool) preg_match('/already exists|duplicate column/i', $e->getMessage());
    }

    private static function statements(string $sql): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', $sql) ?? $sql;
        $parts = preg_split('/;\s*\n/', trim($sql) . "\n") ?: [];
        return array_values(array_filter(array_map(static fn ($s) => trim($s, " \t\n\r;"), $parts), static fn ($s) => $s !== ''));
    }

    private static function toSqlite(string $sql): string
    {
        // SQLite does not implement MySQL's MODIFY COLUMN. VARCHAR length is not enforced by SQLite,
        // so the length-only migration is a no-op in the SQLite test adapter.
        if (preg_match('/^\s*ALTER\s+TABLE\s+\w+\s+MODIFY\s+COLUMN\s+\w+\s+.+$/is', trim($sql))) {
            return 'SELECT 1';
        }
        // SQLite accepts ADD COLUMN but not MySQL's physical column-order clause.
        $sql = preg_replace('/\s+AFTER\s+\w+\s*$/i', '', $sql) ?? $sql;
        // MySQL IF(condition, yes, no) maps to SQLite IIF(condition, yes, no).
        $sql = preg_replace('/\\bIF\\s*\\(/i', 'IIF(', $sql) ?? $sql;
        // MySQL's INSERT IGNORE has the same conflict-avoidance intent as SQLite's OR IGNORE.
        $sql = preg_replace('/^\\s*INSERT\\s+IGNORE\\s+INTO\\b/i', 'INSERT OR IGNORE INTO', $sql) ?? $sql;
        // SQLite does not accept MySQL's ADD COLUMN IF NOT EXISTS syntax.
        // Duplicate-column errors are already treated as idempotent by isAlreadyApplied().
        $sql = preg_replace('/\\bADD\\s+COLUMN\\s+IF\\s+NOT\\s+EXISTS\\b/i', 'ADD COLUMN', $sql) ?? $sql;
        $sql = preg_replace('/(\w+) BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,/', '$1 INTEGER PRIMARY KEY AUTOINCREMENT,', $sql);
        $sql = preg_replace('/,\s*PRIMARY KEY \(id\)\s*\n\)/', "\n)", $sql);
        $sql = preg_replace('/\n\s*PRIMARY KEY \(id\),/', '', $sql);
        $sql = preg_replace('/\)\s*ENGINE=[^\n]*/', ')', $sql);
        $sql = preg_replace('/\s+ON UPDATE CURRENT_TIMESTAMP/', '', $sql);
        $sql = preg_replace('/ENUM\([^)]*\)/', 'VARCHAR(20)', $sql);
        $sql = preg_replace('/^DROP INDEX (\w+) ON \w+$/', 'DROP INDEX $1', (string) $sql);
        return str_replace(' UNSIGNED', '', (string) $sql);
    }
}
