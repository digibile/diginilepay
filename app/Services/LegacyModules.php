<?php
declare(strict_types=1);

namespace App\Services;

/**
 * منوهای مدیریتی دیجی‌پی (از پیش‌نمایش زنده‌ی دیجی‌پی) و نگاشت‌شان به این سامانه.
 * هر ردیف: [کلید منو، عنوان، آیکن، مقصد، مجوز، گروه]. مقصد «/dp/<slug>» یعنی بخشی که هنوز در این سامانه ماژول واقعی ندارد.
 */
final class LegacyModules
{
    public const GROUPS = [
        'm' => 'دیجی‌پی · مدیریت',
        'f' => 'دیجی‌پی · وام و مالی',
        'e' => 'دیجی‌پی · عملیات سازمانی',
        's' => 'دیجی‌پی · سیستم و امنیت',
    ];

    /** @return list<array{0:string,1:string,2:string,3:string,4:?string,5:string}> */
    public static function menu(): array
    {
        return [
            ['dp-role-dashboards', 'داشبوردهای نقش‌محور', 'chart', '/m/role-dashboards', 'dp.view', 'm'],
            ['dp-loan-types', 'تعریف انواع وام', 'box', '/plans', 'plans.view', 'm'],
            ['dp-customers', 'لیست مشتریان', 'users', '/customers', 'customers.view', 'm'],
            ['dp-deposits', 'اعلام واریزها', 'banknote', '/m/deposits', 'dp.view', 'm'],
            ['dp-messages', 'مدیریت پیامک و ایمیل', 'mail', '/campaigns', 'sms.manage', 'm'],
            ['dp-inquiries', 'مدیریت استعلام‌ها', 'search', '/m/inquiries', 'dp.view', 'm'],
            ['dp-requests', 'درخواست وام‌ها', 'clipboard', '/leads', 'customers.view', 'm'],
            ['dp-agents', 'نمایندگان', 'users', '/agents', 'customers.manage', 'm'],
            ['dp-counterparties', 'طرف‌حساب‌ها', 'store', '/merchants', 'merchants.view', 'm'],
            ['dp-marketers', 'بازاریاب‌ها', 'user', '/agents', 'customers.manage', 'm'],
            ['dp-tickets', 'تیکت‌ها', 'mail', '/tickets', 'tickets.view', 'm'],
            ['dp-orders', 'سفارش خریدها', 'cart', '/orders', 'orders.view', 'm'],
            ['dp-reports', 'گزارش‌ها', 'chart', '/reports', 'reports.view', 'm'],
            ['dp-users', 'کاربران', 'user', '/users', 'users.view', 'm'],

            ['dp-loans', 'وام‌های ثبت‌شده', 'file-text', '/loans', 'loans.view', 'f'],
            ['dp-overdue', 'اقساط معوق', 'list', '/collections', 'collections.view', 'f'],
            ['dp-transfers', 'انتقال‌های بانکی', 'banknote', '/m/transfers', 'dp.view', 'f'],
            ['dp-contracts', 'قراردادها', 'note', '/contracts', 'contracts.manage', 'f'],
            ['dp-contract-templates', 'قالب‌های قرارداد', 'book', '/contract-templates', 'contracts.manage', 'f'],
            ['dp-variables', 'متغیرهای قرارداد', 'list', '/m/variables', 'dp.view', 'f'],
            ['dp-documents', 'مدارک', 'file-text', '/documents', 'documents.review', 'f'],
            ['dp-ledger', 'دفتر کل', 'book', '/journal-book', 'accounting.view', 'f'],
            ['dp-credit', 'اعتبارسنجی', 'search', '/credit-policy', 'credit.policy', 'f'],
            ['dp-cards', 'کارت‌های مجازی', 'wallet', '/m/cards', 'dp.view', 'f'],

            ['dp-erp', 'همه‌ی ماژول‌های عملیات سازمانی', 'grid', '/m/erp', 'dp.view', 'e'],
            ['dp-erp-stock', 'انبار', 'box', '/m/erp-stock', 'dp.view', 'e'],
            ['dp-erp-purchase', 'سفارش‌های خرید', 'cart', '/m/erp-purchase', 'dp.view', 'e'],
            ['dp-erp-sales', 'فاکتورهای فروش', 'banknote', '/m/erp-sales', 'dp.view', 'e'],
            ['dp-erp-hr', 'منابع انسانی', 'users', '/m/erp-hr', 'dp.view', 'e'],
            ['dp-erp-letters', 'دبیرخانه', 'mail', '/m/erp-letters', 'dp.view', 'e'],
            ['dp-erp-projects', 'پروژه‌ها', 'clipboard', '/m/erp-projects', 'dp.view', 'e'],
            ['dp-erp-assets', 'دارایی‌های ثابت', 'box', '/fixed-assets', 'accounting.view', 'e'],
            ['dp-erp-fiscal', 'دوره‌های مالی', 'calendar', '/fiscal-years', 'accounting.view', 'e'],

            ['dp-roles', 'نقش‌ها و دسترسی', 'shield', '/roles', 'roles.view', 's'],
            ['dp-audit', 'گزارش فعالیت‌ها', 'list', '/audit', 'audit.view', 's'],
            ['dp-command', 'مرکز فرمان پروژه', 'chart', '/m/command', 'dp.view', 's'],
            ['dp-jobs', 'کارهای پس‌زمینه', 'zap', '/m/jobs', 'dp.view', 's'],
            ['dp-backups', 'پشتیبان‌گیری', 'save', '/m/backups', 'dp.view', 's'],
        ];
    }

    /**
     * بخش‌های بدون ماژول واقعی: عنوان، توضیح (از دیجی‌پی)، صفحه‌های مرتبط موجود در این سامانه، و بخش ورودی/خروجی اکسل (در صورت وجود).
     * @return array<string,array{title:string,sub:string,links:list<array{0:string,1:string}>,exchange:?string}>
     */
    public static function pages(): array
    {
        return [
            'role-dashboards' => ['title' => 'داشبوردهای نقش‌محور', 'sub' => 'در دیجی‌پی هر نقش (مالی، وصول، نمایندگان، سیستم…) داشبوردی با کاشی‌های اختصاصی دارد.', 'links' => [['/dashboard', 'داشبورد فعلی سامانه'], ['/reports', 'گزارش‌ها'], ['/reports/portfolio', 'ریسک سبد تسهیلات']], 'exchange' => null],
            'deposits' => ['title' => 'اعلام واریزها', 'sub' => 'ثبت و تأیید واریزهای اعلام‌شده‌ی مشتریان برای اقساط.', 'links' => [['/installments', 'اقساط و وصول'], ['/treasury', 'دریافت و پرداخت'], ['/reconciliation', 'تطبیق بانکی']], 'exchange' => null],
            'inquiries' => ['title' => 'مدیریت استعلام‌ها', 'sub' => 'استعلام‌های اعتباری ثبت‌شده و پیگیری آن‌ها.', 'links' => [['/credit-requests', 'تأیید سقف اعتبار'], ['/credit-policy', 'سیاست اعتباری']], 'exchange' => null],
            'transfers' => ['title' => 'انتقال‌های بانکی', 'sub' => 'انتقال‌های بانکی (پایا/ساتنا) به طرف‌حساب‌ها و فروشگاه‌ها.', 'links' => [['/settlements', 'تسویه فروشندگان'], ['/treasury', 'دریافت و پرداخت']], 'exchange' => null],
            'variables' => ['title' => 'متغیرهای قرارداد', 'sub' => 'متغیرهای قابل استفاده در قالب‌های قرارداد (نام، مبلغ، اقساط…).', 'links' => [['/contract-templates', 'قالب قرارداد'], ['/contracts', 'فهرست قراردادها']], 'exchange' => null],
            'cards' => ['title' => 'کارت‌های مجازی', 'sub' => 'صدور و مدیریت کارت‌های اعتباری مجازی مشتریان.', 'links' => [['/payment-gateways', 'درگاه‌های پرداخت']], 'exchange' => null],
            'erp' => ['title' => 'ماژول‌های عملیات سازمانی', 'sub' => 'انبار، سفارش خرید، فاکتور فروش، منابع انسانی، دبیرخانه، پروژه، دارایی ثابت و دوره‌های مالی.', 'links' => [['/fixed-assets', 'دارایی ثابت'], ['/fiscal-years', 'سال‌های مالی'], ['/accounts', 'سرفصل حساب‌ها']], 'exchange' => null],
            'erp-stock' => ['title' => 'انبار', 'sub' => 'حرکت و موجودی کالا، انتقال بین انبارها و ارزش‌گذاری.', 'links' => [['/products', 'محصولات (موجودی)']], 'exchange' => 'products'],
            'erp-purchase' => ['title' => 'سفارش‌های خرید', 'sub' => 'سفارش‌های خرید از تأمین‌کنندگان.', 'links' => [['/orders', 'سفارش‌ها'], ['/merchants', 'فروشندگان']], 'exchange' => null],
            'erp-sales' => ['title' => 'فاکتورهای فروش', 'sub' => 'صدور و پیگیری فاکتورهای فروش.', 'links' => [['/orders', 'سفارش‌ها'], ['/vat', 'مالیات بر ارزش افزوده']], 'exchange' => null],
            'erp-hr' => ['title' => 'منابع انسانی', 'sub' => 'پرسنل، حقوق و دستمزد.', 'links' => [['/users', 'کاربران سامانه']], 'exchange' => null],
            'erp-letters' => ['title' => 'دبیرخانه', 'sub' => 'ثبت و پیگیری نامه‌های اداری.', 'links' => [], 'exchange' => null],
            'erp-projects' => ['title' => 'پروژه‌ها', 'sub' => 'پروژه‌ها و وظایف.', 'links' => [['/dimensions', 'تفصیلی و مرکز هزینه']], 'exchange' => null],
            'command' => ['title' => 'مرکز فرمان پروژه', 'sub' => 'وضعیت کلی پروژه و فهرست کارهای باقی‌مانده.', 'links' => [['/go-live', 'چک‌لیست راه‌اندازی'], ['/checklists', 'چک‌لیست‌ها']], 'exchange' => null],
            'jobs' => ['title' => 'کارهای پس‌زمینه', 'sub' => 'کارهای زمان‌بندی‌شده (یادآوری اقساط، پیامک، گزارش‌ها).', 'links' => [['/go-live', 'چک‌لیست راه‌اندازی (cron)'], ['/notifications', 'پیامک‌ها']], 'exchange' => null],
            'backups' => ['title' => 'پشتیبان‌گیری', 'sub' => 'پشتیبان‌گیری از دیتابیس و فایل‌ها.', 'links' => [['/updates', 'به‌روزرسانی سامانه (پشتیبان پیش از نصب)']], 'exchange' => null],
        ];
    }
}
