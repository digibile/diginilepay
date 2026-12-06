<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Services/UpdateService.php';

use App\Services\UpdateService;

$cases = [
    ['downgrade', '1.0.68', '1.0.72', true],
    ['reinstall', '1.0.68', '1.0.72', true],
    ['upgrade', '1.0.68', '1.0.72', false],
    ['repair', '1.0.68', '1.0.72', false],
    ['repair', '1.0.72', '1.0.72', true],
    ['reinstall', '1.0.72', '1.0.72', true],
    ['upgrade', '1.0.72', '1.0.72', false],
    ['downgrade', '1.0.72', '1.0.72', false],
    ['upgrade', '1.0.73', '1.0.72', true],
    ['reinstall', '1.0.73', '1.0.72', true],
    ['downgrade', '1.0.73', '1.0.72', false],
    ['unknown', '1.0.68', '1.0.72', false],
];

foreach ($cases as [$mode, $package, $installed, $expected]) {
    $actual = UpdateService::modeAllowed($mode, $package, $installed);
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL: {$mode} {$package} vs {$installed}; expected " . ($expected ? 'true' : 'false') . ", got " . ($actual ? 'true' : 'false') . PHP_EOL);
        exit(1);
    }
}

$migrationCases = [
    ['downgrade', '1.0.68', '1.0.72', false],
    ['reinstall', '1.0.68', '1.0.72', false],
    ['reinstall', '1.0.72', '1.0.72', true],
    ['reinstall', '1.0.73', '1.0.72', true],
    ['upgrade', '1.0.73', '1.0.72', true],
    ['repair', '1.0.72', '1.0.72', true],
];

foreach ($migrationCases as [$mode, $package, $installed, $expected]) {
    $actual = UpdateService::shouldRunMigrations($mode, $package, $installed);
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL migration policy: {$mode} {$package} vs {$installed}; expected " . ($expected ? 'true' : 'false') . ", got " . ($actual ? 'true' : 'false') . PHP_EOL);
        exit(1);
    }
}

$safetyCases = [
    ['database/migrations/101.sql', 'DROP TABLE customers', false],
    ['database/migrations/102.sql', 'TRUNCATE TABLE customers', false],
    ['database/migrations/103.sql', 'DELETE FROM customers WHERE id = 1', false],
    ['database/migrations/104.sql', 'ALTER TABLE customers DROP COLUMN email', false],
    ['database/migrations/105.sql', 'DROP DATABASE app', false],
    ['database/migrations/106.sql', 'DROP INDEX idx_customers_email ON customers', true],
    ['database/migrations/107.sql', 'ALTER TABLE customers ADD COLUMN note TEXT', true],
    ['app/Services/CustomerService.php', 'DELETE FROM customers', true],
];

foreach ($safetyCases as [$path, $contents, $expected]) {
    $actual = UpdateService::migrationIsSafe($path, $contents);
    if ($actual !== $expected) {
        fwrite(STDERR, "FAIL migration safety: {$path}; expected " . ($expected ? 'safe' : 'blocked') . ", got " . ($actual ? 'safe' : 'blocked') . PHP_EOL);
        exit(1);
    }
}

echo 'Update version mode policy OK: ' . count($cases) . ' mode cases; migration policy OK: ' . count($migrationCases) . ' cases; migration safety OK: ' . count($safetyCases) . " cases\n";
