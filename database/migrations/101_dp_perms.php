<?php
declare(strict_types=1);

use App\Core\Database as DB;

// مشاهده و مدیریت ماژول‌ها از مجوزهای موجود؛ پشتیبان کامل فقط برای مدیر ارشد دارای system.update
return static function (): void {
    $grant = static function (string $perm, array $sources): void {
        $roles = [];
        foreach ($sources as $src) {
            foreach (DB::all('SELECT role_id FROM role_permissions WHERE permission = ?', [$src]) as $r) {
                $roles[(int) $r['role_id']] = true;
            }
        }
        foreach (array_keys($roles) as $rid) {
            if (!DB::scalar('SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = ?', [$rid, $perm])) {
                DB::exec('INSERT INTO role_permissions (role_id, permission) VALUES (?, ?)', [$rid, $perm]);
            }
        }
    };
    $grant('dp.view', ['dashboard.view']);
    $grant('dp.manage', ['integrations.manage', 'accounting.post']);
    $grant('dp.backup.manage', ['system.update']);
};
