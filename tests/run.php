<?php
declare(strict_types=1);

require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database;
use App\Core\Fields;
use App\Core\Jalali;
use App\Core\Version;
use App\Services\LoanCalculator;
use App\Services\BackupService;
use App\Services\UpdateService;

$passed = 0;
$test = static function (string $name, callable $fn) use (&$passed): void {
    $fn();
    $passed++;
    echo "PASS: {$name}\n";
};
$eq = static function (mixed $expected, mixed $actual, string $name): void {
    if ($expected !== $actual) {
        throw new RuntimeException($name . ' expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
};

$test('Jalali/Gregorian new year conversion', static function () use ($eq): void {
    $eq([1405, 1, 1], Jalali::toJalali(2026, 3, 21), 'toJalali');
    $eq([2026, 3, 21], Jalali::toGregorian(1405, 1, 1), 'toGregorian');
});

$test('zero-interest loan schedule preserves principal', static function () use ($eq): void {
    $rows = LoanCalculator::schedule(1200000, 12, 0.0, '2026-01-15');
    $eq(12, count($rows), 'installment count');
    $eq(1200000, array_sum(array_column($rows, 'principal_part')), 'principal sum');
    $eq(1200000, array_sum(array_column($rows, 'amount')), 'payable sum');
});

$test('interest-bearing loan schedule totals are consistent', static function () use ($eq): void {
    $rows = LoanCalculator::schedule(1200000, 12, 24.0, '2026-01-15');
    $totals = LoanCalculator::totals($rows);
    $eq(1200000, array_sum(array_column($rows, 'principal_part')), 'principal sum');
    $eq($totals['interest'], array_sum(array_column($rows, 'interest_part')), 'interest sum');
    $eq($totals['payable'], array_sum(array_column($rows, 'amount')), 'payable sum');
});

$test('minimum installment gap is enforced', static function (): void {
    $rows = LoanCalculator::schedule(1200000, 12, 18.0, '2026-01-15', 40);
    for ($i = 1; $i < count($rows); $i++) {
        $days = (strtotime($rows[$i]['due_date']) - strtotime($rows[$i - 1]['due_date'])) / 86400;
        if ($days < 40) {
            throw new RuntimeException('minimum gap violated at installment ' . ($i + 1));
        }
    }
});

$test('Iranian mobile normalization', static function () use ($eq): void {
    $eq('09121234567', Fields::mobile('+989121234567'), 'international mobile');
    $eq('09121234567', Fields::mobile('۰۹۱۲۱۲۳۴۵۶۷'), 'Persian digits');
});

$test('update path policy blocks executable public files and traversal', static function () use ($eq): void {
    $eq(true, UpdateService::pathAllowed('app/Core/Auth.php'), 'application PHP allowed');
    $eq(true, UpdateService::pathAllowed('resources/views/pay/show.php'), 'view PHP allowed');
    $eq(false, UpdateService::pathAllowed('../.env'), 'traversal rejected');
    $eq(false, UpdateService::pathAllowed('public/install.php'), 'public PHP rejected');
    $eq(false, UpdateService::pathAllowed('storage/.env'), 'storage rejected');
});

$test('MySQL migrations and seed data exist', static function () use ($eq): void {
    $migrations = (int) Database::scalar('SELECT COUNT(*) FROM schema_migrations');
    if ($migrations < 90) {
        throw new RuntimeException('Expected at least 90 migrations, found ' . $migrations);
    }
    $eq(2, (int) Database::scalar('SELECT COUNT(*) FROM companies'), 'seeded companies');
    $eq(2, (int) Database::scalar('SELECT COUNT(*) FROM users'), 'seeded admin users');
});

$test('gzip backup is complete and readable', static function (): void {
    $backup = BackupService::run(1);
    $path = $backup['file'];
    try {
        $sql = is_file($path) ? gzdecode((string) file_get_contents($path)) : false;
        if (!is_string($sql) || !str_contains($sql, 'CREATE TABLE')) {
            throw new RuntimeException('Backup gzip could not be decoded or has no table definitions.');
        }
    } finally {
        if (is_file($path)) {
            @unlink($path);
        }
    }
});

$eq('1.0.48', Version::CURRENT, 'version');
echo "\n{$passed} test groups passed.\n";
