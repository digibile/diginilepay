<?php
declare(strict_types=1);

// اجرای دوره‌ای (cron هر ساعت یا هر روز صبح): تولید یادآوری اقساط و ارسال صف پیامک برای همه‌ی شرکت‌های فعال.
// نمونه: 0 9 * * * php /path/to/bin/notify.php
require __DIR__ . '/../app/bootstrap.php';

use App\Core\Database as DB;
use App\Services\NotificationService;

foreach (DB::all("SELECT id, name FROM companies WHERE status = 'active'") as $c) {
    $made = NotificationService::generateReminders((int) $c['id']);
    $r = NotificationService::dispatch((int) $c['id'], 200);
    \App\Services\MessengerService::flush((int) $c['id'], 100);
    \App\Services\WebhookService::flush((int) $c['id'], 100);
    echo "{$c['name']}: queued=$made sent={$r['sent']} failed={$r['failed']} pending={$r['pending']}\n";
}
@file_put_contents(__DIR__ . '/../storage/logs/notify.last', date('c') . "\n");
