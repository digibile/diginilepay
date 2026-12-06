<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;

/**
 * پشتیبان‌گیری منطقی بدون نیاز به mysqldump: ساختار (SHOW CREATE TABLE) و داده‌ها به‌صورت INSERT دسته‌ای در یک فایل فشرده‌ی .sql.gz.
 * فایل‌ها در storage/backups (بیرون از وب‌روت، مجوز 0640) نگه‌داری و فایل‌های قدیمی‌تر از مهلت نگه‌داری حذف می‌شوند.
 * بازیابی: gunzip < فایل | mysql دیتابیس  (برای SQLite: فقط برای تست؛ بازیابی با ابزار sqlite3).
 */
final class BackupService
{
    private const BATCH = 200;

    public static function dir(): string
    {
        return BASE_PATH . '/storage/backups';
    }

    /** @return array{file:string,tables:int,rows:int,bytes:int} */
    public static function run(int $keepDays = 14, bool $pruneOldBackups = true): array
    {
        $dir = self::dir();
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('پوشه‌ی storage/backups قابل ساخت نیست.');
        }
        $file = $dir . '/backup-' . date('Ymd-His') . '.sql.gz';
        $tmpFile = $file . '.tmp-' . bin2hex(random_bytes(6));
        $gz = gzopen($tmpFile, 'wb6');
        if (!$gz) {
            throw new \RuntimeException('ساخت فایل پشتیبان ناموفق بود.');
        }
        $pdo = DB::pdo();
        $sqlite = DB::isSqlite();
        gzwrite($gz, "-- دیجی بایل پی؛ پشتیبان " . date('c') . "\n");
        if (!$sqlite) {
            gzwrite($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
        }
        $tables = $sqlite
            ? array_column(DB::all("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name"), 'name')
            : array_map('current', $pdo->query('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"')->fetchAll(\PDO::FETCH_NUM));
        $rows = 0;
        foreach ($tables as $t) {
            $q = $sqlite ? '"' . str_replace('"', '""', $t) . '"' : '`' . str_replace('`', '``', $t) . '`';
            if ($sqlite) {
                $ddl = (string) DB::scalar("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$t]);
            } else {
                $ddl = (string) $pdo->query("SHOW CREATE TABLE $q")->fetch(\PDO::FETCH_NUM)[1];
            }
            gzwrite($gz, "DROP TABLE IF EXISTS $q;\n$ddl;\n\n");
            $st = $pdo->query("SELECT * FROM $q");
            $batch = [];
            $cols = null;
            while ($r = $st->fetch(\PDO::FETCH_ASSOC)) {
                $cols ??= implode(', ', array_map(static fn ($c) => $sqlite ? '"' . $c . '"' : '`' . $c . '`', array_keys($r)));
                $batch[] = '(' . implode(', ', array_map(static fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $r)) . ')';
                $rows++;
                if (count($batch) >= self::BATCH) {
                    gzwrite($gz, "INSERT INTO $q ($cols) VALUES\n" . implode(",\n", $batch) . ";\n");
                    $batch = [];
                }
            }
            if ($batch) {
                gzwrite($gz, "INSERT INTO $q ($cols) VALUES\n" . implode(",\n", $batch) . ";\n");
            }
            gzwrite($gz, "\n");
        }
        if (!$sqlite) {
            gzwrite($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
        }
        gzwrite($gz, "-- پایان پشتیبان\n");
        if (!gzclose($gz)) {
            @unlink($tmpFile);
            throw new \RuntimeException('بستن فایل فشرده‌ی پشتیبان ناموفق بود.');
        }
        if (!is_file($tmpFile) || (int) filesize($tmpFile) < 32) {
            @unlink($tmpFile);
            throw new \RuntimeException('فایل پشتیبان خروجی خالی یا ناقص است.');
        }
        $verify = @gzopen($tmpFile, 'rb');
        if (!$verify) {
            @unlink($tmpFile);
            throw new \RuntimeException('بازخوانی پشتیبان فشرده برای بررسی سلامت ناموفق بود.');
        }
        $readOk = true;
        while (!gzeof($verify)) {
            if (gzread($verify, 1024 * 1024) === false) {
                $readOk = false;
                break;
            }
        }
        $gzipError = gzerror($verify);
        gzclose($verify);
        if (!$readOk || $gzipError !== '') {
            @unlink($tmpFile);
            throw new \RuntimeException('آزمون سلامت gzip پشتیبان ناموفق بود.');
        }
        if (!@rename($tmpFile, $file)) {
            @unlink($tmpFile);
            throw new \RuntimeException('انتقال پشتیبان تأییدشده به نام نهایی ناموفق بود.');
        }
        @chmod($file, 0640);
        $sha256 = (string) hash_file('sha256', $file);
        $shaFile = $file . '.sha256';
        $shaTmp = $shaFile . '.tmp';
        if ($sha256 !== '' && @file_put_contents($shaTmp, $sha256 . '  ' . basename($file) . "\\n", LOCK_EX) !== false) {
            @chmod($shaTmp, 0640);
            @rename($shaTmp, $shaFile);
        } else {
            @unlink($shaTmp);
        }
        if ($pruneOldBackups) {
            self::prune($keepDays);
        }
        return ['file' => $file, 'tables' => count($tables), 'rows' => $rows, 'bytes' => (int) filesize($file), 'sha256' => $sha256];
    }

    public static function prune(int $keepDays): int
    {
        $n = 0;
        foreach (glob(self::dir() . '/backup-*.sql.gz') ?: [] as $f) {
            if (filemtime($f) < time() - $keepDays * 86400 && @unlink($f)) {
                @unlink($f . '.sha256');
                $n++;
            }
        }
        return $n;
    }
}
