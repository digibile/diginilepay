<?php
declare(strict_types=1);

namespace App\Core;

/** فهرست مرکزی مجوزها و قالب نقش‌های پیش‌فرض هر شرکت */
final class Permissions
{
    public static function groups(): array
    {
        return [
            'داشبورد' => ['dashboard.view' => 'مشاهده داشبورد'],
            'شرکت‌ها' => [
                'companies.view' => 'مشاهده شرکت‌ها',
                'companies.manage' => 'مدیریت شرکت‌ها (همه مستأجرها)',
            ],
            'کاربران' => [
                'users.view' => 'مشاهده کاربران',
                'users.manage' => 'مدیریت کاربران',
            ],
            'نقش‌ها' => [
                'roles.view' => 'مشاهده نقش‌ها',
                'roles.manage' => 'مدیریت نقش‌ها',
            ],
            'مشتریان' => [
                'customers.view' => 'مشاهده مشتریان',
                'customers.manage' => 'مدیریت مشتریان',
                'wallet.topup' => 'شارژ کیف پول',
                'wallet.withdraw' => 'برداشت از کیف پول',
                'wallet.lock' => 'قفل/بازکردن کیف پول',
            ],
            'فروشندگان' => [
                'merchants.view' => 'مشاهده فروشندگان',
                'merchants.manage' => 'مدیریت فروشندگان',
                'settlements.manage' => 'تسویه حساب با فروشندگان',
            ],
            'محصولات' => [
                'products.view' => 'مشاهده محصولات',
                'products.manage' => 'مدیریت محصولات',
            ],
            'سفارش‌ها' => [
                'orders.view' => 'مشاهده سفارش‌ها',
                'orders.create' => 'ثبت سفارش',
            ],
            'طرح‌های تسهیلاتی' => [
                'plans.view' => 'مشاهده طرح‌ها',
                'plans.manage' => 'مدیریت طرح‌ها',
            ],
            'تسهیلات' => [
                'loans.view' => 'مشاهده تسهیلات',
                'loans.create' => 'ثبت درخواست تسهیلات',
                'loans.decide' => 'تأیید یا رد تسهیلات',
            ],
            'اقساط' => [
                'installments.view' => 'مشاهده اقساط',
                'installments.collect' => 'وصول اقساط و ثبت پیگیری',
            ],
            'حسابداری' => [
                'accounting.view' => 'مشاهده سرفصل‌ها، اسناد و تراز',
                'accounting.post' => 'ثبت سند دستی و تعریف حساب',
            ],
            'گزارش‌ها' => ['reports.view' => 'مشاهده و دریافت گزارش‌ها'],
            'حسابرسی' => ['audit.view' => 'مشاهده گزارش حسابرسی'],
            'وب‌سایت' => ['site.manage' => 'ویرایش محتوای صفحه‌ی اصلی عمومی', 'builder.manage' => 'فرم‌ساز، صفحه‌ساز و قالب‌ساز (ساخت، انتشار و مشاهده‌ی پاسخ‌ها)'],
            'یکپارچه‌سازی' => ['integrations.manage' => 'تنظیم پیامک و درگاه پرداخت', 'sms.manage' => 'ویرایش قالب‌های پیامک', 'api.manage' => 'مدیریت توکن API و وب‌هوک'],
            'تلفن' => ['softphone.use' => 'استفاده از تلفن نرم‌افزاری درون مرورگر (تماس و پاسخ)'],
            'سیستم' => ['system.update' => 'نصب بسته‌ی به‌روزرسانی (آپلود ZIP) و بازگردانی؛ فقط مدیر ارشد'],
            'هوش مصنوعی' => ['ai.use' => 'استفاده از دستیار نوشتن (تولید و بهبود متن)'],
            'سیاست اعتباری' => ['credit.policy' => 'تعیین سیاست اعتباری (سقف تعداد، تأخیر مجاز، ضامن)', 'credit.approve' => 'تأیید یا رد افزایش سقف اعتبار (تأییدکننده‌ی دوم)', 'approvals.decide' => 'تأیید یا رد مسدودسازی مشتری و تسویه‌ی بزرگ (تأییدکننده‌ی دوم)', 'documents.review' => 'بررسی، تأیید یا رد مدارک مشتری', 'contracts.manage' => 'مدیریت قالب نسخه‌دار قرارداد تسهیلات'],
            'پشتیبانی' => ['tickets.view' => 'مشاهده تیکت‌ها', 'tickets.manage' => 'ایجاد، پاسخ و بستن تیکت'],
            'مرجوعی' => ['orders.refund' => 'لغو و بازپرداخت سفارش'],
            'ماژول‌های دیجی‌پی' => ['dp.view' => 'مشاهده‌ی واریزها، استعلام‌ها، انتقال‌ها، کارت‌ها و ماژول‌های عملیات سازمانی', 'dp.manage' => 'ثبت، ویرایش و تغییر وضعیت در ماژول‌های دیجی‌پی و عملیات سازمانی', 'dp.backup.manage' => 'ساخت و دریافت نسخه‌ی پشتیبان کامل پایگاه داده (فقط مدیر ارشد)'],
            'وصول' => ['collections.view' => 'مشاهده میز وصول', 'collections.manage' => 'ثبت پیگیری، قول پرداخت و بستن پرونده', 'collections.assign' => 'تخصیص پرونده به کارشناس'],
        ];
    }

    public static function all(): array
    {
        $out = [];
        foreach (self::groups() as $perms) {
            foreach (array_keys($perms) as $p) {
                $out[] = $p;
            }
        }
        return $out;
    }

    /** قالب نقش‌های پیش‌فرض: slug => [name, permissions] */
    public static function templates(): array
    {
        $all = self::all();
        return [
            'company_admin' => ['مدیر شرکت', array_values(array_diff($all, ['companies.manage', 'system.update', 'dp.backup.manage']))],
            'lending_manager' => ['مدیر تسهیلات', [
                'dashboard.view', 'ai.use', 'customers.view', 'customers.manage', 'wallet.topup', 'wallet.withdraw', 'wallet.lock', 'plans.view', 'plans.manage',
                'loans.view', 'loans.create', 'loans.decide', 'documents.review', 'installments.view', 'merchants.view', 'products.view',
                'orders.view', 'orders.create', 'reports.view', 'tickets.view', 'tickets.manage',
            ]],
            'collector' => ['کارشناس وصول', [
                'dashboard.view', 'ai.use', 'customers.view', 'loans.view', 'installments.view', 'installments.collect', 'collections.view', 'collections.manage', 'reports.view',
            ]],
            'accountant' => ['حسابدار', [
                'dashboard.view', 'ai.use', 'customers.view', 'merchants.view', 'orders.view', 'loans.view', 'installments.view',
                'settlements.manage', 'accounting.view', 'accounting.post', 'reports.view', 'dp.view', 'dp.manage',
            ]],
            'auditor' => ['حسابرس', [
                'dashboard.view', 'companies.view', 'users.view', 'roles.view', 'customers.view', 'plans.view',
                'loans.view', 'installments.view', 'merchants.view', 'products.view', 'orders.view',
                'accounting.view', 'reports.view', 'audit.view', 'dp.view',
            ]],
        ];
    }
}
