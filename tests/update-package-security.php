<?php
declare(strict_types=1);

use App\Core\Version;
use App\Services\UpdateService;

require dirname(__DIR__) . '/app/bootstrap.php';

$key = (string) (getenv('UPDATE_SIGNING_KEY') ?: '');
if (strlen($key) < 32) {
    fwrite(STDERR, "A temporary UPDATE_SIGNING_KEY is required for updater security tests.\n");
    exit(2);
}

$makePackage = static function (string $path, string $payload, ?string $signingKey = null): string {
    $manifest = [
        'name' => 'updater-security-test',
        'version' => Version::CURRENT,
        'description' => 'Automated updater security fixture',
        'created_at' => date(DATE_ATOM),
        'files' => [$path => hash('sha256', $payload)],
        'delete' => [],
    ];
    $raw = json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (!is_string($raw)) {
        throw new RuntimeException('Could not encode test manifest.');
    }
    $zipPath = sys_get_temp_dir() . '/diginilepay-updater-test-' . bin2hex(random_bytes(8)) . '.zip';
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
        throw new RuntimeException('Could not create test ZIP.');
    }
    $signature = hash_hmac('sha256', $raw, $signingKey ?? $GLOBALS['updater_test_key']);
    $ok = $zip->addFromString('manifest.json', $raw)
        && $zip->addFromString('manifest.sig', $signature)
        && $zip->addFromString('payload/' . $path, $payload);
    if (!$ok || !$zip->close()) {
        @unlink($zipPath);
        throw new RuntimeException('Could not write test ZIP.');
    }
    return $zipPath;
};

$GLOBALS['updater_test_key'] = $key;
$temporary = [];
$symlinkPath = BASE_PATH . '/app/update-security-probe-' . bin2hex(random_bytes(6)) . '.txt';
$targetPath = sys_get_temp_dir() . '/diginilepay-updater-target-' . bin2hex(random_bytes(6)) . '.txt';

try {
    // A correctly signed, in-policy package must pass the real installer inspector.
    $valid = $makePackage('app/Core/Version.php', (string) file_get_contents(BASE_PATH . '/app/Core/Version.php'));
    $temporary[] = $valid;
    $validResult = UpdateService::inspect($valid, null, 'preview');
    if (!$validResult['ok'] || !$validResult['signed']) {
        throw new RuntimeException('Valid signed package was rejected: ' . implode(' | ', $validResult['errors']));
    }
    $pending = UpdateService::pendingPath($validResult['token']);
    if ($pending !== null) {
        @unlink($pending);
    }

    // A signature mismatch must be rejected.
    $badSignature = $makePackage('app/Core/Version.php', (string) file_get_contents(BASE_PATH . '/app/Core/Version.php'), str_repeat('x', 64));
    $temporary[] = $badSignature;
    $badResult = UpdateService::inspect($badSignature, null, 'preview');
    if ($badResult['ok'] || !array_filter($badResult['errors'], static fn ($error) => str_contains($error, 'امضای بسته'))) {
        throw new RuntimeException('Package with an invalid HMAC signature was not rejected.');
    }

    // Existing symlink destinations must never be accepted, even when the path itself is allowed.
    if (!file_put_contents($targetPath, 'outside-project') || !symlink($targetPath, $symlinkPath)) {
        throw new RuntimeException('Could not create symlink fixture.');
    }
    $symlinkPackage = $makePackage(substr($symlinkPath, strlen(BASE_PATH) + 1), 'attacker-controlled');
    $temporary[] = $symlinkPackage;
    $symlinkResult = UpdateService::inspect($symlinkPackage, null, 'preview');
    if ($symlinkResult['ok'] || !array_filter($symlinkResult['errors'], static fn ($error) => str_contains($error, 'پیوند نمادین'))) {
        throw new RuntimeException('Package targeting a symlink was not rejected.');
    }

    echo "Updater security tests passed: valid HMAC, invalid HMAC, symlink destination.\n";
} finally {
    @unlink($symlinkPath);
    @unlink($targetPath);
    foreach ($temporary as $file) {
        @unlink($file);
    }
}
