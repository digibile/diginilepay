<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;

/** داده‌ی اولیه‌ی سیستمی (شرکت مادر، برند، نقش‌ها، سرفصل‌ها و دو کاربر مدیر با رمز تصادفی). مشترک بین bin/seed.php و نصب‌کننده‌ی وب. */
final class InitialSeed
{
    private static function strongPassword(): string
    {
        return substr(bin2hex(random_bytes(8)), 0, 12) . 'Aa1';
    }

    /** @return array<string,string>|null  null اگر قبلاً شرکتی وجود دارد */
    public static function run(): ?array
    {
        if ((int) DB::scalar('SELECT COUNT(*) FROM companies') > 0) {
            return null;
        }
        return DB::tx(static function () {
            $parent = DB::insert("INSERT INTO companies (code, name, brand_name) VALUES ('NAFI', 'نگار آذین فدک ایران', NULL)");
            $brand = DB::insert("INSERT INTO companies (parent_id, code, name, brand_name) VALUES (?, 'DBP', 'دیجی بایل پی', 'دیجی بایل پی')", [$parent]);

            $parentRoles = TenantProvisioner::createDefaultRoles($parent, true);
            $brandRoles = TenantProvisioner::createDefaultRoles($brand);
            TenantProvisioner::createDefaultAccounts($parent);
            TenantProvisioner::createDefaultAccounts($brand);

            $p1 = self::strongPassword();
            $p2 = self::strongPassword();
            TenantProvisioner::createUser($parent, $parentRoles['super_admin'], 'superadmin', 'مدیرکل سامانه', $p1);
            TenantProvisioner::createUser($brand, $brandRoles['company_admin'], 'dbp_admin', 'مدیر دیجی بایل پی', $p2);
            return ['superadmin' => $p1, 'dbp_admin' => $p2];
        });
    }
}
