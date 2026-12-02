<?php
declare(strict_types=1);

use App\Core\Database as DB;

// مجوزهای تیکت، سیاست اعتباری و مرجوعی؛ ایدمپوتنت.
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
    $grant('customers.manage', ['tickets.view', 'tickets.manage']);
    $grant('users.manage', ['tickets.view', 'tickets.manage', 'credit.policy', 'orders.refund']);
    $grant('settlements.manage', ['orders.refund']);
};
