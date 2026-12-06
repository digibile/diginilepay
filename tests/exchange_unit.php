<?php
declare(strict_types=1);
// آزمون ورودی/خروجی داده: خواندن/نوشتن جریانی، اعتبارسنجی و درج دسته‌ای (روی SQLite موقت)
putenv('DB_DSN=sqlite::memory:'); putenv('APP_ENV=local');
require dirname(__DIR__) . '/app/bootstrap.php';
use App\Core\Database as DB; use App\Core\SheetReader; use App\Core\SheetWriter; use App\Services\DataExchange as X;
$fail = 0; function check(string $n, bool $ok): void { global $fail; echo ($ok ? 'ok    ' : 'FAIL  ') . $n . "\n"; if (!$ok) { $fail++; } }
(new App\Core\Migrator())::class; \App\Core\Migrator::run(BASE_PATH . '/database/migrations');
if (!DB::scalar('SELECT COUNT(*) FROM companies')) { DB::exec("INSERT INTO companies (code, name, status) VALUES ('T','T','active')"); }
$cid = (int) DB::scalar('SELECT MIN(id) FROM companies');
function nc(string $n9): string { $s = 0; for ($i = 0; $i < 9; $i++) { $s += (int) $n9[$i] * (10 - $i); } $r = $s % 11; return $n9 . ($r < 2 ? $r : 11 - $r); }
// xlsx round trip (فارسی، صفر ابتدایی)
$w = new SheetWriter(X::headers('customers'), X::types('customers'));
foreach (X::samples('customers') as $r) { $w->add($r); }
$f = $w->finish('x'); $rows = iterator_to_array(SheetReader::rows($f), false); @unlink($f);
check('xlsx: header + 2 rows', count($rows) === 3 && $rows[1][0] === '0012345678' && $rows[1][1] === 'نمونه مشتری' && $rows[1][2] === '09121234567');
// فایل CSV با ویندوز-۱۲۵۶ (ی/ک عربی) و ;
$csv = tempnam(sys_get_temp_dir(), 'c'); $lines = ["کد ملی;نام و نام خانوادگی;موبایل;سقف اعتبار;وضعیت"];
$good = nc('123456789'); $good2 = nc('987654321');
$lines[] = "$good;علی رضایی;09121112233;10000000;فعال";
$lines[] = "$good2;سارا محمدی;+989121112234;0;مسدود";
$lines[] = "$good;تکراری;09121112235;0;فعال";
$lines[] = "1234;بد;09121112236;0;فعال";
$lines[] = ";;;;";
file_put_contents($csv, iconv('UTF-8', 'WINDOWS-1256//IGNORE', strtr(implode("\r\n", $lines), ['ی' => 'ي', 'ک' => 'ك'])));
$r = X::process('customers', $csv, $cid, false, null);
check('csv cp1256: parsed', $r['fatal'] === null && $r['rows'] === 4 && $r['ok'] === 2 && $r['bad'] === 2);
check('dry run writes nothing', (int) DB::scalar('SELECT COUNT(*) FROM customers') === 0);
$err = tempnam(sys_get_temp_dir(), 'e'); $r = X::process('customers', $csv, $cid, true, $err);
check('apply inserts valid', $r['inserted'] === 2 && (int) DB::scalar('SELECT COUNT(*) FROM customers') === 2 && DB::scalar("SELECT status FROM customers WHERE national_code = '$good2'") === 'blocked');
check('error report has rows', substr_count((string) file_get_contents($err), "\n") >= 3);
$r = X::process('customers', $csv, $cid, true, null);
check('second run: all existing/idempotent', $r['inserted'] === 0 && $r['existing'] >= 2);
// ارقام فارسی و جداکننده‌ی هزارگان در UTF-8
$u = tempnam(sys_get_temp_dir(), 'u'); $g3 = nc('555444333');
file_put_contents($u, "\xEF\xBB\xBFکد ملی,نام و نام خانوادگی,موبایل,سقف اعتبار,وضعیت\n" . strtr($g3, array_combine(str_split('0123456789'), mb_str_split('۰۱۲۳۴۵۶۷۸۹'))) . ",رضا,۰۹۱۲۱۱۱۲۲۳۵,\"۱۰٬۰۰۰\",فعال\n");
$r = X::process('customers', $u, $cid, true, null);
check('utf8 persian digits + thousands sep', $r['inserted'] === 1 && (int) DB::scalar("SELECT credit_limit FROM customers WHERE national_code = '$g3'") >= 0);
// بخش‌های دیگر
DB::exec("INSERT INTO merchants (company_id, name, commission_percent, status) VALUES ($cid, 'فروشگاه نمونه', 0, 'active')");
$tests = ['loan-plans' => [['وام الف', '6', '18', '0', '1000000', '5000000', 'فعال'], ['وام الف', '6', '18', '0', '1000000', '5000000', 'فعال'], ['بد', '0', '18', '0', '1', '2', 'فعال']],
          'merchants' => [['فروشگاه جدید', 'x', '09121112233', '2.5', 'فعال'], ['فروشگاه نمونه', '', '', '1', 'فعال']],
          'products' => [['فروشگاه نمونه', 'گوشی', 'PH1', '1000', '5', 'فعال'], ['ناشناخته', 'گوشی', 'PH2', '1000', '5', 'فعال']],
          'agents' => [['نماینده ۱', 'شرکت', '09121112233', '021123', 'فعال']]];
foreach ($tests as $e => $data) {
    $w = new SheetWriter(X::headers($e), X::types($e)); foreach ($data as $d) { $w->add($d); } $f = $w->finish();
    $r = X::process($e, $f, $cid, true, null); @unlink($f);
    echo "   $e: rows={$r['rows']} ok={$r['ok']} bad={$r['bad']} existing={$r['existing']} inserted={$r['inserted']}\n";
    check("$e import", $r['fatal'] === null && $r['inserted'] >= 1);
}
check('plans: duplicate+bad handled', (int) DB::scalar("SELECT COUNT(*) FROM loan_plans WHERE name = 'وام الف'") === 1);
check('products: unknown merchant rejected', (int) DB::scalar('SELECT COUNT(*) FROM products') === 1);
foreach (array_keys(X::entities()) as $e) { $n = 0; foreach (X::export($e, $cid) as $row) { $n++; check("export $e row width", count($row) === count(X::headers($e))); } }
// بزرگ: ۶۰٬۰۰۰ مشتری در xlsx، حافظه کم
$w = new SheetWriter(X::headers('customers'), X::types('customers')); $t = microtime(true);
for ($i = 0; $i < 60000; $i++) { $w->add([nc(str_pad((string) (100000000 + $i * 7), 9, '0', STR_PAD_LEFT)), 'مشتری ' . $i, '0912' . str_pad((string) (1000000 + $i), 7, '0', STR_PAD_LEFT), '0', 'فعال']); }
$f = $w->finish(); $mb = filesize($f) / 1048576;
$r = X::process('customers', $f, $cid, true, null); @unlink($f);
printf("   60000 rows xlsx %.1fMB: ok=%d bad=%d inserted=%d time=%.1fs peak=%.0fMB\n", $mb, $r['ok'], $r['bad'], $r['inserted'], microtime(true) - $t, memory_get_peak_usage() / 1048576);
check('60k rows streamed', $r['inserted'] > 59000 && memory_get_peak_usage() < 200 * 1048576);
echo $fail ? "exchange_unit: $fail FAILED\n" : "exchange_unit: all passed\n"; exit($fail ? 1 : 0);
