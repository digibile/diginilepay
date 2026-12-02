<?php
declare(strict_types=1);

/** اجرای اسناد دوره‌ای سررسیدشده برای همه‌ی شرکت‌ها (Cron روزانه): php bin/run-recurring.php */
require dirname(__DIR__) . '/app/bootstrap.php';

use App\Core\Database as DB;
use App\Services\RecurringService;

$total = 0;
foreach (DB::all("SELECT DISTINCT company_id FROM recurring_entries WHERE status = 'active' AND next_date <= ?", [date('Y-m-d')]) as $c) {
    $uid = (int) DB::scalar('SELECT id FROM users WHERE company_id = ? ORDER BY id LIMIT 1', [$c['company_id']]);
    $r = RecurringService::runDue((int) $c['company_id'], date('Y-m-d'), $uid);
    $total += $r['created'];
    foreach ($r['errors'] as $e) {
        fwrite(STDERR, "company {$c['company_id']}: $e\n");
    }
}
foreach (DB::all('SELECT DISTINCT company_id FROM email_outbox WHERE status = \'queued\'') as $__e) { \App\Services\EmailService::flush((int) $__e['company_id'], 50); }
if (class_exists(\App\Services\Voice\VoiceService::class)) { \App\Services\Voice\VoiceService::purge(); }
echo "recurring: $total draft entries created\n";
