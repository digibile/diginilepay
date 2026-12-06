<?php
declare(strict_types=1);

putenv('DB_DSN=sqlite::memory:');
putenv('APP_ENV=local');
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database as DB;
use App\Core\Migrator;
use App\Services\Gateway\GatewayCatalog;
use App\Services\Gateway\Gateways;
use App\Services\Gateway\PaymentGateway;
use App\Services\Integrations;
use App\Services\NotificationService;
use App\Services\Sms\SmsDriver;
use App\Services\Sms\SmsProviderRegistry;

Migrator::run(BASE_PATH . '/database/migrations');
DB::exec("INSERT INTO companies (code, name, status) VALUES ('REGISTRY_TEST', 'Provider registry test', 'active')");
$cid = (int) DB::scalar("SELECT id FROM companies WHERE code = 'REGISTRY_TEST'");
$failures = [];

foreach (SmsProviderRegistry::all() as $code => $provider) {
    if ($provider['status'] === 'implemented') {
        $class = $provider['class'];
        if (!is_string($class) || !class_exists($class) || !is_subclass_of($class, SmsDriver::class)) {
            $failures[] = "SMS {$code}: implemented registry entry has no SmsDriver class.";
            continue;
        }
        if ($code !== 'log' && !array_key_exists($code, Integrations::SMS_DRIVERS)) {
            $failures[] = "SMS {$code}: driver is missing from the selectable integration list.";
        }
        if (NotificationService::driverByCode($code, $cid) === null) {
            $failures[] = "SMS {$code}: central dispatcher cannot resolve the implemented driver.";
        }
    } elseif ($provider['status'] === 'planned' && $provider['class'] !== null) {
        $failures[] = "SMS {$code}: planned provider must not advertise an executable class.";
    }
}

foreach (GatewayCatalog::providers() as $code => $provider) {
    $driver = Gateways::driverFor($code, $cid);
    if ($provider['status'] === 'implemented') {
        if (!$driver instanceof PaymentGateway) {
            $failures[] = "Gateway {$code}: implemented provider has no PaymentGateway driver.";
        }
    } elseif ($provider['status'] === 'catalog' && $driver !== null) {
        $failures[] = "Gateway {$code}: catalog-only provider unexpectedly resolves to a live driver.";
    }
}

if ($failures) {
    foreach ($failures as $failure) {
        fwrite(STDERR, "FAIL {$failure}\n");
    }
    exit(1);
}

echo 'Provider registry OK: ' . count(SmsProviderRegistry::all()) . ' SMS entries and '
    . count(GatewayCatalog::providers()) . " payment entries; implemented/catalog-only routing is consistent.\n";
