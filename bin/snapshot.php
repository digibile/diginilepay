<?php
declare(strict_types=1);

// اسنپ‌شات شبانه‌ی پرتفوی همه‌ی شرکت‌های فعال. نمونه‌ی cron:  5 0 * * * php /path/bin/snapshot.php
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database as DB;
use App\Services\PortfolioService;

$n = 0;
foreach (DB::all("SELECT id FROM companies WHERE status = 'active'") as $c) {
    PortfolioService::snapshot((int) $c['id']);
    $n++;
}
echo "Snapshots recorded for $n companies.\n";
