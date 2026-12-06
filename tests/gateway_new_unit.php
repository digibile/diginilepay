<?php
declare(strict_types=1);

// آزمون بدون شبکه‌ی درگاه‌های وندار و پی‌پینگ: لغو/تقلب بدون تماس با سرویس رد می‌شود؛ درگاه در کاتالوگ و Gateways ثبت است.
putenv('DB_DSN=sqlite::memory:');
putenv('APP_ENV=local');
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Services\Gateway\GatewayCatalog;
use App\Services\Gateway\Gateways;
use App\Services\Gateway\PaypingGateway;
use App\Services\Gateway\VandarGateway;

$fails = 0;
function check(string $n, bool $ok): void
{
    global $fails;
    echo ($ok ? 'ok   ' : 'FAIL ') . $n . "\n";
    $fails += $ok ? 0 : 1;
}
$cat = GatewayCatalog::providers();
check('catalog vandar/payping implemented', $cat['vandar']['status'] === 'implemented' && $cat['payping']['status'] === 'implemented');
check('driverFor returns drivers', Gateways::driverFor('vandar', 1) instanceof VandarGateway && Gateways::driverFor('payping', 1) instanceof PaypingGateway);
check('callbackId vandar/payping', Gateways::callbackId('vandar', ['token' => 'T1']) === 'T1' && Gateways::callbackId('payping', ['clientrefid' => 'C1']) === 'C1');
$req = ['id' => 5, 'amount' => 1000000, 'authority' => 'TOK123'];
$v = (new VandarGateway(1))->verify($req, ['payment_status' => 'FAILED', 'token' => 'TOK123']);
check('vandar cancelled rejected offline', $v['ok'] === false);
$v = (new VandarGateway(1))->verify($req, ['payment_status' => 'OK', 'token' => 'OTHER']);
check('vandar foreign token rejected offline', $v['ok'] === false);
$v = (new PaypingGateway(1))->verify(['id' => 5, 'amount' => 1000000, 'authority' => 'PR5-abc'], ['refid' => '123', 'clientrefid' => 'PR5-zzz']);
check('payping foreign clientrefid rejected offline', $v['ok'] === false);
$v = (new PaypingGateway(1))->verify(['id' => 5, 'amount' => 1000000, 'authority' => 'PR5-abc'], ['clientrefid' => 'PR5-abc']);
check('payping missing refid rejected offline', $v['ok'] === false);
echo $fails ? "gateway_new_unit: $fails FAILED\n" : "gateway_new_unit: all passed\n";
exit($fails ? 1 : 0);
