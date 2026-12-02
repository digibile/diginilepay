<?php
declare(strict_types=1);

// محاسبه روزانه جریمه تأخیر برای همه شرکت‌های فعال. نمونه کرون (DirectAdmin): 10 0 * * * php /path/bin/accrue-late-fees.php
require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database as DB;
use App\Services\LateFeeService;

foreach (DB::all("SELECT id, code FROM companies WHERE status = 'active'") as $c) {
    $r = DB::tx(fn () => LateFeeService::accrue((int) $c['id']));
    echo $c['code'] . ': ' . $r['installments'] . " installments, " . $r['total'] . " rial\n";
}
