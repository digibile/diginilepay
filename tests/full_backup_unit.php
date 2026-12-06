<?php
declare(strict_types=1);

namespace App\Core {
    final class Database
    {
        private static ?\PDO $connection = null;
        public static function connect(\PDO $pdo): void { self::$connection = $pdo; }
        public static function pdo(): \PDO { return self::$connection ?? throw new \RuntimeException('Test DB is not connected.'); }
        public static function isSqlite(): bool { return true; }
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
    final class Version { public const CURRENT = 'test-backup'; }
}

namespace {
    use App\Core\Database;
    use App\Services\FullBackupService;

    $root = sys_get_temp_dir() . '/diginilepay-full-backup-' . bin2hex(random_bytes(6));
    $restoreRoot = sys_get_temp_dir() . '/diginilepay-full-restore-' . bin2hex(random_bytes(6));
    foreach (['app/Services', 'resources', 'storage/uploads/1', 'storage/logs', 'storage/backups', 'storage/updates/pending', '.ssh'] as $dir) {
        if (!is_dir($root . '/' . $dir) && !mkdir($root . '/' . $dir, 0750, true) && !is_dir($root . '/' . $dir)) {
            throw new RuntimeException('Could not create isolated full-backup test tree.');
        }
    }
    define('BASE_PATH', $root);
    file_put_contents($root . '/.env', "DB_PASSWORD=do-not-archive\n");
    file_put_contents($root . '/.npmrc', "//registry.example/:_authToken=do-not-archive\n");
    file_put_contents($root . '/.env.example', "DB_PASSWORD=example\n");
    file_put_contents($root . '/app/index.php', "<?php echo 'source';\n");
    file_put_contents($root . '/resources/readme.txt', "application resource\n");
    file_put_contents($root . '/storage/uploads/1/receipt.txt', "customer upload / فارسی\n");
    file_put_contents($root . '/storage/logs/private.log', "secret log\n");
    file_put_contents($root . '/storage/updates/pending/unreviewed.zip', "pending package\n");
    file_put_contents($root . '/app/private-key.pem', "PRIVATE KEY MUST NOT BE INCLUDED\n");
    file_put_contents($root . '/storage/app.key', "APP KEY MUST NOT BE INCLUDED\n");
    file_put_contents($root . '/.ssh/id_ed25519', "OPENSSH PRIVATE KEY MUST NOT BE INCLUDED\n");
    file_put_contents($root . '/storage/uploads/1/.env.example', "nested env template must not be included\n");
    @symlink($root . '/app/index.php', $root . '/storage/uploads/1/symlinked.php');
    require dirname(__DIR__) . '/app/Services/BackupService.php';
    require dirname(__DIR__) . '/app/Services/FullBackupService.php';

    try {
        $pdo = new PDO('sqlite::memory:');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE full_backup_probe (id INTEGER PRIMARY KEY, label TEXT NOT NULL)');
        $pdo->prepare('INSERT INTO full_backup_probe (label) VALUES (?)')->execute(['database restored']);
        Database::connect($pdo);

        $result = FullBackupService::run();
        if (!is_file($result['file']) || $result['files'] < 3 || $result['bytes'] < 100) {
            throw new RuntimeException('Full backup archive was not published with expected files.');
        }
        $zip = new ZipArchive();
        if ($zip->open($result['file']) !== true) {
            throw new RuntimeException('Full backup archive cannot be reopened.');
        }
        try {
            $names = [];
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $names[] = $zip->getNameIndex($i);
            }
            foreach (['app/index.php', 'resources/readme.txt', 'storage/uploads/1/receipt.txt', '.env.example', 'database/database.sql.gz', 'backup-manifest.json'] as $required) {
                if (!in_array($required, $names, true)) {
                    throw new RuntimeException('Full backup is missing ' . $required);
                }
            }
            foreach (['.env', 'app/private-key.pem', 'storage/app.key', '.ssh/id_ed25519', 'storage/uploads/1/.env.example', 'storage/logs/private.log', 'storage/updates/pending/unreviewed.zip', 'storage/uploads/1/symlinked.php'] as $forbidden) {
                if (in_array($forbidden, $names, true)) {
                    throw new RuntimeException('Sensitive or temporary path was included: ' . $forbidden);
                }
            }
            if (!is_dir($restoreRoot) && !mkdir($restoreRoot, 0700, true) && !is_dir($restoreRoot)) {
                throw new RuntimeException('Could not create isolated restore directory.');
            }
            if (!$zip->extractTo($restoreRoot)) {
                throw new RuntimeException('Full backup archive could not be extracted to the isolated restore directory.');
            }
        } finally {
            $zip->close();
        }

        $manifest = json_decode((string) file_get_contents($restoreRoot . '/backup-manifest.json'), true);
        if (!is_array($manifest) || ($manifest['application_version'] ?? '') !== 'test-backup') {
            throw new RuntimeException('Full backup manifest is missing or invalid.');
        }
        if (file_get_contents($restoreRoot . '/storage/uploads/1/receipt.txt') !== "customer upload / فارسی\n") {
            throw new RuntimeException('Uploaded file did not survive full backup and restore.');
        }

        $dbRaw = file_get_contents($restoreRoot . '/database/database.sql.gz');
        $dbSql = is_string($dbRaw) ? gzdecode($dbRaw) : false;
        if (!is_string($dbSql)) {
            throw new RuntimeException('Embedded database backup could not be decompressed.');
        }
        $restored = new PDO('sqlite::memory:');
        $restored->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $restored->exec($dbSql);
        if ($restored->query('SELECT label FROM full_backup_probe')->fetchColumn() !== 'database restored') {
            throw new RuntimeException('Embedded database backup did not restore its data.');
        }

        $sidecar = trim((string) file_get_contents($result['file'] . '.sha256'));
        $parts = preg_split('/\s+/', $sidecar, 2);
        if (!hash_equals($result['sha256'], (string) ($parts[0] ?? ''))
            || !hash_equals(hash_file('sha256', $result['file']), $result['sha256'])) {
            throw new RuntimeException('Full backup archive checksum is invalid.');
        }
        echo "Full backup OK: source, uploads, secret exclusions, embedded DB, extraction restore, and SHA-256.\n";
    } finally {
        foreach ([$root, $restoreRoot] as $tree) {
            if (!is_dir($tree)) continue;
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($tree, FilesystemIterator::SKIP_DOTS),
                RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($it as $entry) {
                $entry->isDir() ? rmdir($entry->getPathname()) : unlink($entry->getPathname());
            }
            rmdir($tree);
        }
    }
}
