<?php
declare(strict_types=1);
// منوهای دیجی‌پی: هر مقصد غیر /dp باید مسیر GET ثبت‌شده داشته باشد و هر /dp/<slug> صفحه‌ی تعریف‌شده
require dirname(__DIR__) . '/app/bootstrap.php';
use App\Services\LegacyModules as L;
$fail = 0; function check(string $n, bool $ok): void { global $fail; echo ($ok ? 'ok    ' : 'FAIL  ') . $n . "\n"; if (!$ok) { $fail++; } }
$router = new \App\Core\Router(); (require BASE_PATH . '/routes/web.php')($router);
$rc = (new ReflectionClass($router))->getProperty('routes'); $rc->setAccessible(true); $routes = $rc->getValue($router);
$match = static function (string $url) use ($routes): bool { foreach ($routes as $r) { if ($r['method'] === 'GET' && preg_match($r['regex'], $url)) { return true; } } return false; };
$pages = L::pages(); $keys = [];
foreach (L::menu() as [$k, $t, $ic, $url, $perm, $g]) {
    $keys[$k] = true;
    check("$k not legacy placeholder", !str_starts_with($url, '/dp/'));
    check("$k -> $url routed", $match($url));
}
check('unique keys', count($keys) === count(L::menu()));
echo $fail ? "legacy_menu_unit: $fail FAILED\n" : "legacy_menu_unit: all passed\n"; exit($fail ? 1 : 0);
