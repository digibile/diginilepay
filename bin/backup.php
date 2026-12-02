<?php
declare(strict_types=1);

// اجرا: php bin/backup.php [روزهای نگه‌داری=14]    پیشنهاد Cron: 30 2 * * * php /مسیر/bin/backup.php
require dirname(__DIR__) . '/app/bootstrap.php';

$keep = max(1, (int) ($argv[1] ?? 14));
try {
    $r = \App\Services\BackupService::run($keep);
    printf("[ OK ] %s\n  %d جدول، %d ردیف، %s KB\n", $r['file'], $r['tables'], $r['rows'], number_format($r['bytes'] / 1024, 1));
} catch (Throwable $e) {
    fwrite(STDERR, '[FAIL] ' . $e->getMessage() . "\n");
    exit(1);
}
