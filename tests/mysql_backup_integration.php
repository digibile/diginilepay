<?php
declare(strict_types=1);

putenv('DB_DSN=mysql:host=127.0.0.1;port=3306;dbname=diginilepay_test;charset=utf8mb4');
putenv('DB_USER=root');
putenv('DB_PASS=root');
putenv('APP_ENV=local');
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database as DB;
use App\Services\BackupService;
use App\Services\FullBackupService;

$pdo = DB::pdo();
if (DB::isSqlite()) {
    throw new RuntimeException('MariaDB integration test unexpectedly connected to SQLite.');
}
$pdo->exec('DROP TABLE IF EXISTS backup_probe');
$pdo->exec('CREATE TABLE backup_probe (id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, label VARCHAR(190) NOT NULL, notes TEXT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
$insert = $pdo->prepare('INSERT INTO backup_probe (label, notes) VALUES (?, ?)');
$insert->execute(["O'Reilly / فارسی", "line one\nline two"]);
$insert->execute(['second row', null]);

$uploadDir = dirname(__DIR__) . '/storage/uploads';
if (!is_dir($uploadDir) && !mkdir($uploadDir, 0750, true) && !is_dir($uploadDir)) {
    throw new RuntimeException('Could not create temporary uploads directory.');
}
$uploadProbe = $uploadDir . '/__full-backup-mariadb-test.txt';
file_put_contents($uploadProbe, "uploaded file / فارسی\n");
$beforeBackups = glob(BackupService::dir() . '/backup-*.sql.gz') ?: [];
$restoreDb = 'diginilepay_restore_' . bin2hex(random_bytes(4));
$restoreFullDb = 'diginilepay_full_restore_' . bin2hex(random_bytes(4));
$fullResult = null;
$dbResult = null;

try {
    $dbResult = BackupService::run(14, false);
    $raw = file_get_contents($dbResult['file']);
    $sql = is_string($raw) ? gzdecode($raw) : false;
    if (!is_string($sql) || !str_contains($sql, 'CREATE TABLE')) {
        throw new RuntimeException('MariaDB SQL backup could not be decoded or has no schema.');
    }

    $pdo->exec('CREATE DATABASE ' . $restoreDb . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    $restore = new PDO('mysql:host=127.0.0.1;port=3306;dbname=' . $restoreDb . ';charset=utf8mb4', 'root', 'root', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $restore->exec("SET SESSION sql_mode = CONCAT(REPLACE(REPLACE(@@sql_mode, 'ONLY_FULL_GROUP_BY,', ''), 'ONLY_FULL_GROUP_BY', ''), ',NO_UNSIGNED_SUBTRACTION')");
    $statements = preg_split('/;\\s*\\n/', trim($sql) . chr(10)) ?: [];
    foreach ($statements as $statement) {
        $statement = trim($statement);
        if ($statement !== '') $restore->exec($statement);
    }
    $rows = $restore->query('SELECT label, notes FROM backup_probe ORDER BY id')->fetchAll();
    if (count($rows) !== 2 || $rows[0]['label'] !== "O'Reilly / فارسی"
        || $rows[0]['notes'] !== "line one\nline two" || $rows[1]['notes'] !== null) {
        throw new RuntimeException('MariaDB dump restore did not reproduce the original rows.');
    }

    $fullResult = FullBackupService::run();
    $zip = new ZipArchive();
    if ($zip->open($fullResult['file']) !== true) {
        throw new RuntimeException('Full backup ZIP generated from MariaDB could not be reopened.');
    }
    try {
        foreach (['database/database.sql.gz', 'backup-manifest.json', 'storage/uploads/__full-backup-mariadb-test.txt'] as $required) {
            if ($zip->locateName($required) === false) {
                throw new RuntimeException('Full MariaDB backup is missing ' . $required);
            }
        }
        $embedded = $zip->getFromName('database/database.sql.gz');
        $embeddedSql = is_string($embedded) ? gzdecode($embedded) : false;
        if (!is_string($embeddedSql) || !str_contains($embeddedSql, 'backup_probe')) {
            throw new RuntimeException('Full archive does not contain a valid MariaDB database backup.');
        }
        $pdo->exec('CREATE DATABASE ' . $restoreFullDb . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
        $fullRestore = new PDO('mysql:host=127.0.0.1;port=3306;dbname=' . $restoreFullDb . ';charset=utf8mb4', 'root', 'root', [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $statements = preg_split('/;\\s*\\n/', trim($embeddedSql) . chr(10)) ?: [];
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if ($statement !== '') $fullRestore->exec($statement);
        }
        $fullRows = $fullRestore->query('SELECT label, notes FROM backup_probe ORDER BY id')->fetchAll();
        if (count($fullRows) !== 2 || $fullRows[0]['label'] !== "O'Reilly / فارسی"
            || $fullRows[0]['notes'] !== "line one\\nline two" || $fullRows[1]['notes'] !== null) {
            throw new RuntimeException('Database embedded in full ZIP did not restore to the isolated MariaDB database: ' . json_encode($fullRows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }
    } finally {
        $zip->close();
    }

    $sidecar = trim((string) file_get_contents($fullResult['file'] . '.sha256'));
    $parts = preg_split('/\s+/', $sidecar, 2);
    if (!hash_equals($fullResult['sha256'], (string) ($parts[0] ?? ''))
        || !hash_equals(hash_file('sha256', $fullResult['file']), $fullResult['sha256'])) {
        throw new RuntimeException('Full MariaDB archive SHA-256 does not match.');
    }

    echo "MariaDB backup OK: live PDO dump, SQL restore to isolated database, full ZIP, uploaded file, and checksum.\n";
} finally {
    try {
        $pdo->exec('DROP TABLE IF EXISTS backup_probe');
        $pdo->exec('DROP DATABASE IF EXISTS ' . $restoreDb);
        $pdo->exec('DROP DATABASE IF EXISTS ' . $restoreFullDb);
    } catch (Throwable) {
    }
    if (is_file($uploadProbe)) unlink($uploadProbe);
    if ($fullResult && is_file($fullResult['file'])) unlink($fullResult['file']);
    if ($fullResult && is_file($fullResult['file'] . '.sha256')) unlink($fullResult['file'] . '.sha256');
    $afterBackups = glob(BackupService::dir() . '/backup-*.sql.gz') ?: [];
    foreach (array_diff($afterBackups, $beforeBackups) as $path) {
        @unlink($path);
        @unlink($path . '.sha256');
    }
}
