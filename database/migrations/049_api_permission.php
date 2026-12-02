<?php
declare(strict_types=1);

use App\Core\Database as DB;

// api.manage: هر نقشی که integrations.manage دارد؛ ایدمپوتنت.
return static function (): void {
    foreach (DB::all("SELECT DISTINCT role_id FROM role_permissions WHERE permission = 'integrations.manage'") as $r) {
        if (!DB::scalar("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = 'api.manage'", [$r['role_id']])) {
            DB::exec("INSERT INTO role_permissions (role_id, permission) VALUES (?, 'api.manage')", [$r['role_id']]);
        }
    }
};
