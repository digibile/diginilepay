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

echo 'Update version mode policy OK: ' . count($cases) . ' mode cases; migration policy OK: ' . count($migrationCases) . " cases\n";
