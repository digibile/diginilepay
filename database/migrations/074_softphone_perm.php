<?php
declare(strict_types=1);

use App\Core\Database as DB;

// «softphone.use» برای نقش‌هایی که مدیریت پیامک (sms.manage) دارند.
return static function (): void {
    foreach (DB::all("SELECT role_id FROM role_permissions WHERE permission = 'sms.manage'") as $r) {
        if (!DB::scalar("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = 'softphone.use'", [$r['role_id']])) {
            DB::exec("INSERT INTO role_permissions (role_id, permission) VALUES (?, 'softphone.use')", [$r['role_id']]);
        }
    }
};
