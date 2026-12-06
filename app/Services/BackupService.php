<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;

/**
 * Logical SQL backup stored outside the web root, verified before atomic publication.
 */
final class BackupService
{
    private const BATCH = 200;

    public static function dir(): string
    {
        return BASE_PATH . '/storage/backups';
    }

    /** @return array{file:string,tables:int,rows:int,bytes:int,sha256:string} */
    public static function run(int $keepDays = 14, bool $pruneOldBackups = true): array
    {
        $dir = self::dir();
        if (is_link($dir)) {
            throw new \RuntimeException('مسیر پشتیبان دیتابیس نباید symlink باشد.');
        }
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('پوشه‌ی storage/backups قابل ساخت نیست.');
        }
        @chmod($dir, 0750);

        $file = $dir . '/backup-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3)) . '.sql.gz';
        $tmpFile = $file . '.tmp-' . bin2hex(random_bytes(6));
        $gz = @gzopen($tmpFile, 'wb6');
        if (!$gz) {
            throw new \RuntimeException('ساخت فایل پشتیبان ناموفق بود.');
        }

        $pdo = null;
        $transaction = false;
        try {
            $pdo = DB::pdo();
            $sqlite = DB::isSqlite();
            if ($pdo->inTransaction()) {
                throw new \RuntimeException('برای جلوگیری از پشتیبان ناسازگار، ساخت پشتیبان داخل تراکنش باز برنامه مجاز نیست.');
            }
            if (!$sqlite) {
                $pdo->exec('SET TRANSACTION ISOLATION LEVEL REPEATABLE READ');
            }
            if (!$pdo->beginTransaction()) {
                throw new \RuntimeException('شروع تراکنش snapshot برای پشتیبان دیتابیس ناموفق بود.');
            }
            $transaction = true;
            self::write($gz, "-- دیجی بایل پی؛ پشتیبان " . date('c') . "\n");
            if (!$sqlite) {
                self::write($gz, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n\n");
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
                    $create = $pdo->query("SHOW CREATE TABLE $q")->fetch(\PDO::FETCH_NUM);
                    $ddl = (string) ($create[1] ?? '');
                    if ($ddl === '') {
                        throw new \RuntimeException('ساختار جدول ' . $t . ' قابل خواندن نیست.');
                    }
                }
                self::write($gz, "DROP TABLE IF EXISTS $q;\n$ddl;\n\n");
                $st = $pdo->query("SELECT * FROM $q");
                $batch = [];
                $cols = null;
                while ($r = $st->fetch(\PDO::FETCH_ASSOC)) {
                    $cols ??= implode(', ', array_map(
                        static fn ($c) => $sqlite ? '"' . str_replace('"', '""', (string) $c) . '"' : '`' . str_replace('`', '``', (string) $c) . '`',
                        array_keys($r)
                    ));
                    $batch[] = '(' . implode(', ', array_map(static fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), $r)) . ')';
                    $rows++;
                    if (count($batch) >= self::BATCH) {
                        self::write($gz, "INSERT INTO $q ($cols) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }
                if ($batch) {
                    self::write($gz, "INSERT INTO $q ($cols) VALUES\n" . implode(",\n", $batch) . ";\n");
                }
                self::write($gz, "\n");
            }

            if (!$sqlite) {
                self::write($gz, "SET FOREIGN_KEY_CHECKS=1;\n");
            }
            self::write($gz, "-- پایان پشتیبان\n");
            if (!$pdo->commit()) {
                throw new \RuntimeException('پایان تراکنش snapshot پشتیبان ناموفق بود.');
            }
            $transaction = false;

            if (!gzclose($gz)) {
                $gz = null;
                throw new \RuntimeException('بستن فایل فشرده‌ی پشتیبان ناموفق بود.');
            }
            $gz = null;

            if (!is_file($tmpFile) || (int) filesize($tmpFile) < 32) {
                throw new \RuntimeException('فایل پشتیبان خروجی خالی یا ناقص است.');
            }

            $verify = @gzopen($tmpFile, 'rb');
            if (!$verify) {
                throw new \RuntimeException('بازخوانی پشتیبان فشرده برای بررسی سلامت ناموفق بود.');
            }
            $readOk = true;
            $closeOk = false;
            try {
                while (!gzeof($verify)) {
                    $chunk = gzread($verify, 1024 * 1024);
                    if ($chunk === false) {
                        $readOk = false;
                        break;
                    }
                    if ($chunk === '' && !gzeof($verify)) {
                        $readOk = false;
                        break;
                    }
                }
            } finally {
                $closeOk = gzclose($verify);
            }
            if (!$readOk || !$closeOk) {
                throw new \RuntimeException('آزمون سلامت gzip پشتیبان ناموفق بود.');
            }

            if (!@rename($tmpFile, $file)) {
                throw new \RuntimeException('انتقال پشتیبان تأییدشده به نام نهایی ناموفق بود.');
            }
            @chmod($file, 0640);

            $sha256 = hash_file('sha256', $file);
            if (!is_string($sha256) || !preg_match('/^[a-f0-9]{64}$/', $sha256)) {
                @unlink($file);
                throw new \RuntimeException('محاسبه‌ی SHA-256 پشتیبان ناموفق بود.');
            }

            $shaFile = $file . '.sha256';
            $shaTmp = $shaFile . '.tmp-' . bin2hex(random_bytes(4));
            $sidecar = $sha256 . '  ' . basename($file) . "\n";
            $written = @file_put_contents($shaTmp, $sidecar, LOCK_EX);
            if ($written !== strlen($sidecar) || !@rename($shaTmp, $shaFile)) {
                @unlink($shaTmp);
                @unlink($file);
                throw new \RuntimeException('ثبت امن فایل checksum پشتیبان ناموفق بود.');
            }
            @chmod($shaFile, 0640);

            if ($pruneOldBackups) {
                self::prune($keepDays);
            }
            return ['file' => $file, 'tables' => count($tables), 'rows' => $rows, 'bytes' => (int) filesize($file), 'sha256' => $sha256];
        } finally {
            if ($transaction && $pdo instanceof \PDO && $pdo->inTransaction()) {
                try { $pdo->rollBack(); } catch (\Throwable) {}
            }
            if (is_resource($gz)) {
                @gzclose($gz);
            }
            if (is_file($tmpFile)) {
                @unlink($tmpFile);
            }
        }
    }

    /** Write all bytes or fail; disk-full and short-write conditions must not create a valid-looking backup. */
    private static function write($gz, string $data): void
    {
        $length = strlen($data);
        $offset = 0;
        while ($offset < $length) {
            $written = gzwrite($gz, substr($data, $offset));
            if (!is_int($written) || $written < 1) {
                throw new \RuntimeException('نوشتن داده در فایل پشتیبان ناقص یا ناموفق بود؛ فضای دیسک و مجوزها را بررسی کنید.');
            }
            $offset += $written;
        }
    }

    public static function prune(int $keepDays): int
    {
        $n = 0;
        foreach (glob(self::dir() . '/backup-*.sql.gz') ?: [] as $f) {
            if (is_file($f) && filemtime($f) < time() - max(1, $keepDays) * 86400 && @unlink($f)) {
                @unlink($f . '.sha256');
                $n++;
            }
        }
        return $n;
    }
}
