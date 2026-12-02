<?php
declare(strict_types=1);

use App\Core\Database as DB;

// مجوزهای جدید وصول و قالب پیامک؛ ایدمپوتنت.
// collections.view/manage: هر نقشی که installments.collect دارد؛ collections.assign و sms.manage: هر نقشی که users.manage دارد.
return static function (): void {
    $grant = static function (string $from, array $perms): void {
        foreach (DB::all('SELECT DISTINCT role_id FROM role_permissions WHERE permission = ?', [$from]) as $r) {
            foreach ($perms as $p) {
                if (!DB::scalar('SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = ?', [$r['role_id'], $p])) {
                    DB::exec('INSERT INTO role_permissions (role_id, permission) VALUES (?, ?)', [$r['role_id'], $p]);
                }
            }
        }
    };
    $grant('installments.collect', ['collections.view', 'collections.manage']);
    $grant('users.manage', ['collections.view', 'collections.manage', 'collections.assign', 'sms.manage']);
};
