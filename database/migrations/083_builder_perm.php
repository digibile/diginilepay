<?php
declare(strict_types=1);

use App\Core\Database as DB;

// «builder.manage» برای نقش‌هایی که مدیریت محتوای سایت (site.manage) دارند؛ اگر چنین مجوزی نبود، برای نقش‌های دارای integrations.manage.
return static function (): void {
    $src = DB::scalar("SELECT 1 FROM role_permissions WHERE permission = 'site.manage'") ? 'site.manage' : 'integrations.manage';
    foreach (DB::all('SELECT role_id FROM role_permissions WHERE permission = ?', [$src]) as $r) {
        if (!DB::scalar("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = 'builder.manage'", [$r['role_id']])) {
            DB::exec("INSERT INTO role_permissions (role_id, permission) VALUES (?, 'builder.manage')", [$r['role_id']]);
        }
    }
};
