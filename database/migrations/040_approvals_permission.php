<?php
declare(strict_types=1);

use App\Core\Database as DB;

// approvals.decide: هر نقشی که credit.approve دارد؛ ایدمپوتنت.
return static function (): void {
    foreach (DB::all("SELECT DISTINCT role_id FROM role_permissions WHERE permission = 'credit.approve'") as $r) {
        if (!DB::scalar("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = 'approvals.decide'", [$r['role_id']])) {
            DB::exec("INSERT INTO role_permissions (role_id, permission) VALUES (?, 'approvals.decide')", [$r['role_id']]);
        }
    }
};
