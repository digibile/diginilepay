<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/Services/UpdateService.php';
require dirname(__DIR__) . '/app/Core/Migrator.php';

use App\Services\UpdateService;

$modeCases = [
    ['upgrade', '1.0.76', '1.0.75', true],
    ['upgrade', '1.0.78', '1.0.77', true],
    ['upgrade', '1.0.77', '1.0.78', false],
    ['upgrade', '1.0.75', '1.0.75', false],
    ['repair', '1.0.75', '1.0.75', true],
    ['reinstall', '1.0.75', '1.0.75', true],
    ['repair', '1.0.70', '1.0.75', false],
    ['reinstall', '1.0.70', '1.0.75', false],
    ['reconcile', '1.0.70', '1.0.75', true],
    ['reconcile', '1.0.77', '1.0.78', true],
    ['reconcile', '1.0.75', '1.0.75', true],
    ['reconcile', '1.0.76', '1.0.75', false],
    ['downgrade', '1.0.70', '1.0.75', false],
    ['unknown', '1.0.70', '1.0.75', false],
];
foreach ($modeCases as [$mode, $package, $installed, $expected]) {
    if (UpdateService::modeAllowed($mode, $package, $installed) !== $expected) {
        throw new RuntimeException("Mode policy failed: {$mode} {$package} vs {$installed}");
    }
}

$previewCases = [
    ['preview', '1.0.70', '1.0.75', 'new', 'apply'],
    ['preview', '1.0.70', '1.0.75', 'changed', 'protect'],
    ['preview', '1.0.76', '1.0.75', 'changed', 'apply'],
];
foreach ($previewCases as [$mode, $package, $installed, $status, $expected]) {
    if (UpdateService::fileAction($mode, $package, $installed, $status) !== $expected) {
        throw new RuntimeException("Preview policy failed: {$mode}/{$status}");
    }
}
if (UpdateService::shouldDeleteFiles('preview', '1.0.70', '1.0.75')) {
    throw new RuntimeException('Preview of an old package must not delete current files.');
}

$fileCases = [
    ['reconcile', '1.0.70', '1.0.75', 'new', 'apply'],
    ['reconcile', '1.0.70', '1.0.75', 'same', 'skip'],
    ['reconcile', '1.0.70', '1.0.75', 'changed', 'protect'],
    ['reconcile', '1.0.77', '1.0.78', 'changed', 'protect'],
    ['repair', '1.0.75', '1.0.75', 'changed', 'apply'],
    ['repair', '1.0.75', '1.0.75', 'new', 'apply'],
    ['upgrade', '1.0.76', '1.0.75', 'changed', 'apply'],
    ['upgrade', '1.0.78', '1.0.77', 'changed', 'apply'],
    ['upgrade', '1.0.76', '1.0.75', 'same', 'skip'],
];
foreach ($fileCases as [$mode, $package, $installed, $status, $expected]) {
    $actual = UpdateService::fileAction($mode, $package, $installed, $status);
    if ($actual !== $expected) throw new RuntimeException("File policy failed: {$mode}/{$status}; expected {$expected}, got {$actual}");
}

if (UpdateService::shouldDeleteFiles('reconcile', '1.0.70', '1.0.75')) {
    throw new RuntimeException('An old package must never delete current files.');
}
if (!UpdateService::shouldDeleteFiles('upgrade', '1.0.76', '1.0.75')) {
    throw new RuntimeException('A validated newer release may apply explicit deletions.');
}
if (UpdateService::shouldRunMigrations('reconcile', '1.0.70', '1.0.75')) {
    throw new RuntimeException('Migrations from an older package must never run during reconcile.');
}
if (!UpdateService::shouldRunMigrations('upgrade', '1.0.76', '1.0.75')) {
    throw new RuntimeException('Migrations in a validated newer package must remain eligible for execution.');
}

$orderCases = [
    ['090_old.sql', ['100_new.sql'], false],
    ['100_new.sql', ['090_old.sql'], true],
    ['090_old.sql', ['080_prior.sql'], true],
    ['legacy_name.sql', ['100_new.sql'], true],
];
foreach ($orderCases as [$candidate, $applied, $expected]) {
    if (\App\Core\Migrator::migrationOrderAllowed($candidate, $applied) !== $expected) {
        throw new RuntimeException("Migration ordering failed: {$candidate}");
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
    if (UpdateService::migrationIsSafe($path, $contents) !== $expected) {
        throw new RuntimeException("Migration safety failed: {$path}");
    }
}
$releaseHash = str_repeat('a', 64);
$releaseCases = [
    ['tag: official version parsed', \App\Services\UpdateService::releaseVersionFromTag('diginilepay-v1.0.80-build-230') === '1.0.80'],
    ['tag: malformed tag rejected', \App\Services\UpdateService::releaseVersionFromTag('v1.0.80') === null],
    ['tag: unexpected repository prefix rejected', \App\Services\UpdateService::releaseVersionFromTag('other-v1.0.80-build-230') === null],
    ['checksum: standard sha256sum format parsed', \App\Services\UpdateService::checksumFromText($releaseHash . '  diginilepay-1.0.80-update.zip') === $releaseHash],
    ['checksum: bare hash parsed', \App\Services\UpdateService::checksumFromText($releaseHash) === $releaseHash],
    ['checksum: malformed hash rejected', \App\Services\UpdateService::checksumFromText('not-a-checksum') === null],
    ['asset URL: official release ZIP accepted', \App\Services\UpdateService::isOfficialReleaseAssetUrl('https://github.com/digibile/diginilepay/releases/download/diginilepay-v1.0.80-build-230/diginilepay-1.0.80-update.zip')],
    ['asset URL: official checksum accepted', \App\Services\UpdateService::isOfficialReleaseAssetUrl('https://github.com/digibile/diginilepay/releases/download/diginilepay-v1.0.80-build-230/diginilepay-1.0.80-update.zip.sha256')],
    ['asset URL: external host rejected', !\App\Services\UpdateService::isOfficialReleaseAssetUrl('https://evil.example/digibile/diginilepay/releases/download/diginilepay-v1.0.80-build-230/diginilepay-1.0.80-update.zip')],
    ['asset URL: userinfo spoof rejected', !\App\Services\UpdateService::isOfficialReleaseAssetUrl('https://github.com@evil.example/digibile/diginilepay/releases/download/diginilepay-v1.0.80-build-230/diginilepay-1.0.80-update.zip')],
    ['asset URL: query string rejected', !\App\Services\UpdateService::isOfficialReleaseAssetUrl('https://github.com/digibile/diginilepay/releases/download/diginilepay-v1.0.80-build-230/diginilepay-1.0.80-update.zip?x=1')],
];
foreach ($releaseCases as [$name, $ok]) {
    if (!$ok) throw new RuntimeException("Official release validation failed: {$name}");
}
echo 'Incremental updater policy OK: ' . count($modeCases) . ' mode cases, ' . count($fileCases) . ' file cases, ' . count($safetyCases) . ' SQL safety cases, ' . count($releaseCases) . " official release cases.\n";
