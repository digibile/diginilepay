<?php
declare(strict_types=1);

use App\Core\Database as DB;

// دسترسی ai.use: هر نقشی که داشبورد را می‌بیند؛ ایدمپوتنت.
return static function (): void {
    foreach (DB::all("SELECT DISTINCT role_id FROM role_permissions WHERE permission = 'dashboard.view'") as $r) {
        if (!DB::scalar("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = 'ai.use'", [$r['role_id']])) {
            DB::exec("INSERT INTO role_permissions (role_id, permission) VALUES (?, 'ai.use')", [$r['role_id']]);
        }
    }
};
