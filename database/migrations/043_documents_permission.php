<?php
declare(strict_types=1);

use App\Core\Database as DB;

// documents.review: هر نقشی که loans.decide دارد؛ ایدمپوتنت.
return static function (): void {
    foreach (DB::all("SELECT DISTINCT role_id FROM role_permissions WHERE permission = 'loans.decide'") as $r) {
        if (!DB::scalar("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = 'documents.review'", [$r['role_id']])) {
            DB::exec("INSERT INTO role_permissions (role_id, permission) VALUES (?, 'documents.review')", [$r['role_id']]);
        }
    }
};
