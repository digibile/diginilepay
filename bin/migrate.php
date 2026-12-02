<?php
declare(strict_types=1);

// اجرا: php bin/migrate.php  (قبل از اجرا از دیتابیس نسخه پشتیبان بگیرید)
require dirname(__DIR__) . '/app/bootstrap.php';

$applied = \App\Core\Migrator::run(BASE_PATH . '/database/migrations');
echo $applied ? "Applied:\n  " . implode("\n  ", $applied) . "\n" : "Nothing to migrate.\n";
