<?php
declare(strict_types=1);

use App\Core\Database as DB;

// مجوزهای جدا برای برداشت و قفل کیف پول؛ برای حفظ رفتار فعلی، هر نقشی که «شارژ کیف پول» دارد هر دو را هم می‌گیرد (ایدمپوتنت)
return static function (): void {
    foreach (DB::all("SELECT role_id FROM role_permissions WHERE permission = 'wallet.topup'") as $r) {
        foreach (['wallet.withdraw', 'wallet.lock'] as $perm) {
            if (!DB::scalar('SELECT 1 FROM role_permissions WHERE role_id = ? AND permission = ?', [$r['role_id'], $perm])) {
                DB::exec('INSERT INTO role_permissions (role_id, permission) VALUES (?, ?)', [$r['role_id'], $perm]);
            }
        }
    }
};
