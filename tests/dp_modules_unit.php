<?php
declare(strict_types=1);
// ماژول‌های دیجی‌پی: ستون‌های تعریف = ستون‌های جدول، نمونه‌ها معتبر، درج/خروجی/ورودی Excel، تکراری
putenv('DB_DSN=sqlite::memory:'); putenv('APP_ENV=local');
require dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Database as DB; use App\Services\ModuleDefs as M; use App\Services\DataExchange as X;
$fail = 0; function check(string $n, bool $ok): void { global $fail; echo ($ok ? 'ok    ' : 'FAIL  ') . $n . "\n"; if (!$ok) { $fail++; } }
\App\Core\Migrator::run(BASE_PATH . '/database/migrations');
if (!DB::scalar('SELECT COUNT(*) FROM companies')) { DB::exec("INSERT INTO companies (code, name, status) VALUES ('T','T','active')"); }
$cid = (int) DB::scalar('SELECT MIN(id) FROM companies');
DB::exec("INSERT INTO customers (company_id, national_code, full_name, mobile, credit_limit, status, created_at) VALUES ($cid, '0012345678', 'علی رضایی', '09121234567', 0, 'active', '2026-01-01 00:00:00')");
foreach (M::all() as $slug => $def) {
    $cols = array_column(DB::all('PRAGMA table_info(' . $def['table'] . ')'), 'name');
    $miss = [];
    foreach ($def['fields'] as $f) { $c = $f['col'] ?? $f['k']; if (!in_array($c, $cols, true)) { $miss[] = $c; } }
    check("$slug: columns exist" . ($miss ? ' (' . implode(',', $miss) . ')' : ''), !$miss);
    $sample = []; foreach (M::inputs($def) as $f) { $sample[$f['k']] = $f['s'] ?? ($f['default'] ?? ''); }
    $cache = [];
    [$d, $errs] = M::clean($def, static fn ($k) => (string) ($sample[$k] ?? ''), $cid, $cache);
    check("$slug: sample valid" . ($errs ? ' ' . implode('|', $errs) : ''), !$errs);
    if ($errs) { continue; }
    $id = M::insertRow($def, $cid, $d, null);
    check("$slug: insert", $id > 0);
    check("$slug: export row", count(iterator_to_array(M::exportRows($def, $cid), false)) === 1);
    [, $bad] = M::clean($def, static fn ($k) => '', $cid, $cache);
    $req = count(array_filter(M::inputs($def), static fn ($f) => $f['r']));
    check("$slug: empty row -> $req required errors", count($bad) === $req);
}
$csv = tempnam(sys_get_temp_dir(), 'm');
file_put_contents($csv, "\xEF\xBB\xBFشماره سفارش,تأمین‌کننده,تاریخ,مبلغ کل (ریال)\nPO-9,الف,1405/09/10,\"۱۰٬۰۰۰\"\nPO-2,ب,1405/13/10,5000\nPO-1001,تکراری,1405/09/10,100\n");
$r = X::process('dp-erp-purchase', $csv, $cid, true, null);
check('import: 1 inserted, 1 bad, 1 existing', $r['inserted'] === 1 && $r['bad'] === 1 && $r['existing'] === 1);
check('sales total computed', (int) DB::scalar('SELECT total FROM dp_sales_invoices LIMIT 1') === 109000000);
check('card stores last4 only', (string) DB::scalar('SELECT last4 FROM dp_cards LIMIT 1') === '6037');
[, $e] = M::clean(M::get('cards'), static fn ($k) => $k === 'last4' ? '6037123412341234' : ($k === 'customer_nc' ? '0012345678' : 'x'), $cid);
check('full card number rejected', (bool) array_filter($e, static fn ($x) => str_contains($x, '۴ رقم')));
echo $fail ? "dp_modules_unit: $fail FAILED\n" : "dp_modules_unit: all passed\n"; exit($fail ? 1 : 0);
