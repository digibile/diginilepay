<?php
declare(strict_types=1);

namespace App\Core {
    final class Database
    {
        private static ?\PDO $connection = null;

        public static function connect(\PDO $pdo): void
        {
            self::$connection = $pdo;
        }

        public static function pdo(): \PDO
        {
            if (!self::$connection) {
                throw new \RuntimeException('Test database is not connected.');
            }
            return self::$connection;
        }

        public static function isSqlite(): bool
        {
            return true;
        }

        public static function all(string $sql, array $params = []): array
        {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchAll(\PDO::FETCH_ASSOC);
        }

        public static function scalar(string $sql, array $params = []): mixed
        {
            $stmt = self::pdo()->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn();
        }
    }
}

namespace {
    use App\Core\Database;
    use App\Services\BackupService;

    $root = sys_get_temp_dir() . '/diginilepay-backup-test-' . bin2hex(random_bytes(6));
    if (!mkdir($root, 0700, true)) {
        throw new RuntimeException('Could not create isolated backup test directory.');
    }
    define('BASE_PATH', $root);
    require dirname(__DIR__) . '/app/Services/BackupService.php';

    try {
        $source = new PDO('sqlite::memory:');
        $source->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $source->exec('CREATE TABLE backup_probe (id INTEGER PRIMARY KEY, label TEXT NOT NULL, notes TEXT NULL)');
        $insert = $source->prepare('INSERT INTO backup_probe (label, notes) VALUES (?, ?)');
        $insert->execute(["O'Reilly / فارسی", "line one\nline two"]);
        $insert->execute(['second row', null]);
        Database::connect($source);

        $result = BackupService::run(14, false);
        if (!is_file($result['file']) || $result['bytes'] < 32) {
            throw new RuntimeException('Backup file was not published.');
        }
        $raw = file_get_contents($result['file']);
        $dump = is_string($raw) ? gzdecode($raw) : false;
        if (!is_string($dump) || !str_contains($dump, 'CREATE TABLE backup_probe')) {
            throw new RuntimeException('Backup gzip could not be decoded or schema is missing.');
        }

        $sidecar = $result['file'] . '.sha256';
        $sidecarText = is_file($sidecar) ? trim((string) file_get_contents($sidecar)) : '';
        $parts = preg_split('/\s+/', $sidecarText, 2);
        if (!hash_equals((string) $result['sha256'], (string) ($parts[0] ?? ''))
            || !hash_equals(hash_file('sha256', $result['file']), (string) $result['sha256'])) {
            throw new RuntimeException('Backup SHA-256 sidecar does not match the archive.');
        }

        $restore = new PDO('sqlite::memory:');
        $restore->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $restore->exec($dump);
        $rows = $restore->query('SELECT label, notes FROM backup_probe ORDER BY id')->fetchAll(PDO::FETCH_ASSOC);
        if (count($rows) !== 2 || $rows[0]['label'] !== "O'Reilly / فارسی"
            || $rows[0]['notes'] !== "line one\nline two" || $rows[1]['notes'] !== null) {
            throw new RuntimeException('Restored SQLite data did not match the source rows.');
        }
        if (glob($root . '/storage/backups/*.tmp-*')) {
            throw new RuntimeException('Temporary backup files were left behind after success.');
        }

        if ($source->inTransaction()) {
            throw new RuntimeException('Backup service left its consistent-read transaction open.');
        }
        $source->beginTransaction();
        try {
            $blocked = false;
            try {
                BackupService::run(14, false);
            } catch (RuntimeException) {
                $blocked = true;
            }
            if (!$blocked || !$source->inTransaction()) {
                throw new RuntimeException('Backup inside an existing application transaction was not safely rejected.');
            }
        } finally {
            $source->rollBack();
        }

        echo "Backup service OK: gzip integrity, SHA-256 sidecar, isolated SQLite restore, and transaction safety.\n";
    } finally {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($iterator as $entry) {
            $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
        }
        rmdir($root);
    }
}
