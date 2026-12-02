<?php
declare(strict_types=1);

use App\Core\Database as DB;

// مجوز «system.update» فقط برای نقش‌هایی که «مدیریت شرکت‌ها (همه مستأجرها)» دارند (مدیر ارشد).
return static function (): void {
    foreach (DB::all("SELECT role_id FROM role_permissions WHERE permission = 'companies.manage'") as $r) {
        if (!DB::scalar("SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = 'system.update'", [$r['role_id']])) {
            DB::exec("INSERT INTO role_permissions (role_id, permission) VALUES (?, 'system.update')", [$r['role_id']]);
        }
    }
};
