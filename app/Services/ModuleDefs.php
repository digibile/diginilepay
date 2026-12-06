<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Database as DB;
use App\Core\Fields;
use App\Core\Jalali;
use App\Core\Validator;

/**
 * تعریف ماژول‌های مدیریتی دیجی‌پی (واریز، استعلام، انتقال، متغیر قرارداد، کارت و عملیات سازمانی).
 * هر ماژول: جدول، مجوزها، فیلدها (نوع/اجباری/نمونه)، وضعیت‌ها و جریان تغییر وضعیت.
 * همین تعریف برای فرم، اعتبارسنجی، لیست، CSV و ورودی/خروجی Excel استفاده می‌شود.
 * انواع فیلد: text area int money pct date select nc(کدملی مشتری موجود) wh(کد انبار) iban last4 expiry key ncode
 */
final class ModuleDefs
{
    /** @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        $f = static fn (string $k, string $l, string $t = 'text', bool $r = false, array $x = []): array => ['k' => $k, 'l' => $l, 't' => $t, 'r' => $r] + $x;
        $st = static fn (array $labels, array $tones, array $flow, string $def, array $del = []): array => ['status' => $labels, 'tone' => $tones, 'flow' => $flow, 'default' => $def, 'deletable' => $del];
        return [
            'deposits' => ['title' => 'اعلام واریزها', 'one' => 'واریز', 'table' => 'dp_deposits', 'icon' => 'banknote', 'ex' => 'dp-deposits', 'search' => ['t.tracking_no', 't.bank', 'c.full_name', 'c.national_code'],
                'sub' => 'مشتری مبلغ واریزی خود را اعلام می‌کند؛ مسئول بررسی و تأیید یا رد می‌کند. تأیید فقط وضعیت را ثبت می‌کند و روی اقساط اثری ندارد؛ ثبت پرداخت قسط جداگانه در صفحه‌ی وام انجام می‌شود.',
                'fields' => [
                    $f('customer_nc', 'کد ملی مشتری', 'nc', true, ['col' => 'customer_id', 's' => '0012345678']),
                    $f('amount', 'مبلغ (ریال)', 'money', true, ['s' => '15000000']),
                    $f('paid_at', 'تاریخ واریز', 'date', true, ['s' => '1405/09/10']),
                    $f('method', 'روش', 'select', true, ['o' => ['transfer' => 'حواله/پایا', 'card' => 'کارت به کارت', 'cash' => 'نقدی', 'cheque' => 'چک'], 's' => 'کارت به کارت']),
                    $f('tracking_no', 'شماره پیگیری', 'text', false, ['max' => 60, 's' => '123456789']),
                    $f('bank', 'بانک', 'text', false, ['max' => 60, 's' => 'ملی']),
                    $f('description', 'توضیحات', 'area', false, ['max' => 500, 'nolist' => true]),
                ],
            ] + $st(['pending' => 'در انتظار بررسی', 'confirmed' => 'تأییدشده', 'rejected' => 'ردشده'], ['pending' => 'warn', 'confirmed' => 'ok', 'rejected' => 'bad'],
                ['pending' => ['confirmed' => 'تأیید', 'rejected' => 'رد'], 'rejected' => ['pending' => 'بازگشت به بررسی']], 'pending', ['pending', 'rejected']),

            'inquiries' => ['title' => 'مدیریت استعلام‌ها', 'one' => 'استعلام', 'table' => 'dp_inquiries', 'icon' => 'search', 'ex' => 'dp-inquiries', 'search' => ['t.provider', 't.result', 'c.full_name', 'c.national_code'],
                'sub' => 'ثبت نتیجه‌ی استعلام اعتباری، هویتی و چک مشتریان. اتصال خودکار به سرویس استعلام از «اتصال‌ها» انجام می‌شود؛ این بخش نتیجه را ثبت و نگه می‌دارد.',
                'fields' => [
                    $f('customer_nc', 'کد ملی مشتری', 'nc', true, ['col' => 'customer_id', 's' => '0012345678']),
                    $f('kind', 'نوع استعلام', 'select', true, ['o' => ['credit' => 'اعتبارسنجی', 'identity' => 'هویت', 'cheque' => 'چک برگشتی'], 's' => 'اعتبارسنجی']),
                    $f('provider', 'سرویس‌دهنده', 'text', false, ['max' => 60, 's' => 'ایران‌کیش']),
                    $f('score', 'امتیاز', 'int', false, ['min' => 0, 'max' => 1000, 's' => '720']),
                    $f('requested_at', 'تاریخ استعلام', 'date', true, ['s' => '1405/09/10']),
                    $f('result', 'نتیجه', 'area', false, ['max' => 1000, 'nolist' => true]),
                ],
            ] + $st(['pending' => 'در انتظار', 'done' => 'انجام‌شده', 'failed' => 'ناموفق'], ['pending' => 'warn', 'done' => 'ok', 'failed' => 'bad'],
                ['pending' => ['done' => 'ثبت نتیجه', 'failed' => 'ناموفق'], 'failed' => ['pending' => 'تلاش مجدد']], 'pending', ['pending', 'failed']),

            'transfers' => ['title' => 'انتقال‌های بانکی', 'one' => 'انتقال', 'table' => 'dp_transfers', 'icon' => 'banknote', 'ex' => 'dp-transfers', 'search' => ['t.payee_name', 't.iban', 't.bank_ref'],
                'sub' => 'فهرست پرداخت‌های بانکی (تسویه با فروشنده، نماینده و …) با شبا و شماره‌ی پیگیری. این بخش خودش پولی جابه‌جا نمی‌کند؛ ثبت و پیگیری دستی است.',
                'fields' => [
                    $f('payee_type', 'نوع گیرنده', 'select', true, ['o' => ['merchant' => 'فروشنده', 'agent' => 'نماینده', 'other' => 'سایر'], 's' => 'فروشنده']),
                    $f('payee_name', 'نام گیرنده', 'text', true, ['max' => 150, 's' => 'فروشگاه نمونه']),
                    $f('iban', 'شماره شبا', 'iban', true, ['s' => 'IR062960000000100324200001']),
                    $f('amount', 'مبلغ (ریال)', 'money', true, ['s' => '50000000']),
                    $f('transferred_at', 'تاریخ انتقال', 'date', false, ['s' => '1405/09/12']),
                    $f('bank_ref', 'شماره پیگیری بانک', 'text', false, ['max' => 60, 's' => '998877']),
                    $f('description', 'توضیحات', 'area', false, ['max' => 500, 'nolist' => true]),
                ],
            ] + $st(['pending' => 'در انتظار', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'cancelled' => 'لغوشده'], ['pending' => 'warn', 'paid' => 'ok', 'failed' => 'bad', 'cancelled' => 'muted'],
                ['pending' => ['paid' => 'پرداخت شد', 'failed' => 'ناموفق', 'cancelled' => 'لغو'], 'failed' => ['pending' => 'تلاش مجدد']], 'pending', ['pending', 'failed', 'cancelled']),

            'variables' => ['title' => 'متغیرهای قرارداد', 'one' => 'متغیر', 'table' => 'dp_variables', 'icon' => 'list', 'ex' => 'dp-variables', 'search' => ['t.var_key', 't.label', 't.description'],
                'sub' => 'فهرست متغیرهای قابل استفاده در قالب قراردادها (مثل {{customer_name}}). مرجع مستندسازی برای نویسنده‌ی قالب است.',
                'fields' => [
                    $f('var_key', 'کلید (انگلیسی)', 'key', true, ['s' => 'customer_name']),
                    $f('label', 'عنوان', 'text', true, ['max' => 120, 's' => 'نام مشتری']),
                    $f('source', 'منبع', 'select', true, ['o' => ['customer' => 'مشتری', 'loan' => 'وام', 'plan' => 'طرح', 'company' => 'شرکت', 'custom' => 'سفارشی'], 's' => 'مشتری']),
                    $f('sample', 'نمونه مقدار', 'text', false, ['max' => 200, 's' => 'علی رضایی']),
                    $f('description', 'توضیحات', 'area', false, ['max' => 500, 'nolist' => true]),
                ],
            ] + $st(['active' => 'فعال', 'disabled' => 'غیرفعال'], ['active' => 'ok', 'disabled' => 'muted'],
                ['active' => ['disabled' => 'غیرفعال'], 'disabled' => ['active' => 'فعال']], 'active', ['active', 'disabled']),

            'cards' => ['title' => 'کارت‌های مجازی', 'one' => 'کارت', 'table' => 'dp_cards', 'icon' => 'wallet', 'ex' => 'dp-cards', 'search' => ['t.holder', 't.last4', 't.provider_ref', 'c.full_name', 'c.national_code'],
                'sub' => 'سوابق کارت‌های اعتباری مجازی مشتریان. به‌دلایل امنیتی فقط ۴ رقم آخر کارت نگه‌داری می‌شود؛ شماره‌ی کامل و CVV هرگز ذخیره نمی‌شود.',
                'fields' => [
                    $f('customer_nc', 'کد ملی مشتری', 'nc', true, ['col' => 'customer_id', 's' => '0012345678']),
                    $f('last4', '۴ رقم آخر کارت', 'last4', true, ['s' => '6037']),
                    $f('holder', 'نام دارنده', 'text', true, ['max' => 120, 's' => 'علی رضایی']),
                    $f('expiry', 'انقضا (MM/YY)', 'expiry', true, ['s' => '09/07']),
                    $f('limit_amount', 'سقف (ریال)', 'money', false, ['s' => '20000000']),
                    $f('balance', 'مانده (ریال)', 'money', false, ['s' => '5000000']),
                    $f('provider_ref', 'شناسه‌ی ارائه‌دهنده', 'text', false, ['max' => 80, 'nolist' => true]),
                ],
            ] + $st(['active' => 'فعال', 'blocked' => 'مسدود', 'expired' => 'منقضی'], ['active' => 'ok', 'blocked' => 'bad', 'expired' => 'muted'],
                ['active' => ['blocked' => 'مسدود', 'expired' => 'منقضی'], 'blocked' => ['active' => 'رفع انسداد']], 'active', ['expired', 'blocked']),

            'erp-warehouses' => ['title' => 'انبارها', 'one' => 'انبار', 'table' => 'dp_warehouses', 'icon' => 'box', 'ex' => 'dp-erp-warehouses', 'search' => ['t.name', 't.code', 't.address'], 'hidden' => true,
                'sub' => 'تعریف انبارها؛ حرکت کالا در «انبار» به یکی از این انبارها وصل می‌شود.',
                'fields' => [
                    $f('code', 'کد انبار', 'key', true, ['s' => 'main']),
                    $f('name', 'نام انبار', 'text', true, ['max' => 120, 's' => 'انبار مرکزی']),
                    $f('address', 'نشانی', 'text', false, ['max' => 300, 's' => 'تهران']),
                ],
            ] + $st(['active' => 'فعال', 'disabled' => 'غیرفعال'], ['active' => 'ok', 'disabled' => 'muted'],
                ['active' => ['disabled' => 'غیرفعال'], 'disabled' => ['active' => 'فعال']], 'active', ['active', 'disabled']),

            'erp-stock' => ['title' => 'انبار (حرکت کالا)', 'one' => 'حرکت', 'table' => 'dp_stock_moves', 'icon' => 'box', 'ex' => 'dp-erp-stock', 'search' => ['t.item_name', 't.ref_no', 'w.name'],
                'sub' => 'ثبت ورود و خروج کالا به انبار. موجودی هر کالا در هر انبار = جمع ورودها منهای خروج‌ها (در بالای صفحه). این بخش جدا از موجودی «محصولات» فروشگاهی است.',
                'fields' => [
                    $f('warehouse', 'کد انبار', 'wh', true, ['col' => 'warehouse_id', 's' => 'main']),
                    $f('kind', 'نوع حرکت', 'select', true, ['o' => ['in' => 'ورود', 'out' => 'خروج'], 's' => 'ورود']),
                    $f('item_name', 'کالا', 'text', true, ['max' => 190, 's' => 'گوشی موبایل']),
                    $f('qty', 'تعداد', 'int', true, ['min' => 1, 'max' => 1000000, 's' => '10']),
                    $f('unit', 'واحد', 'text', false, ['max' => 20, 's' => 'عدد']),
                    $f('moved_at', 'تاریخ', 'date', true, ['s' => '1405/09/10']),
                    $f('ref_no', 'شماره سند', 'text', false, ['max' => 60, 's' => 'R-100']),
                    $f('notes', 'توضیحات', 'area', false, ['max' => 500, 'nolist' => true]),
                ], 'status' => ['posted' => 'ثبت‌شده'], 'tone' => ['posted' => 'ok'], 'flow' => [], 'default' => 'posted', 'deletable' => ['posted'], 'nostatus' => true,
            ],

            'erp-purchase' => ['title' => 'سفارش‌های خرید', 'one' => 'سفارش خرید', 'table' => 'dp_purchase_orders', 'icon' => 'cart', 'ex' => 'dp-erp-purchase', 'search' => ['t.order_no', 't.supplier_name', 't.notes'],
                'sub' => 'سفارش‌های خرید از تأمین‌کنندگان؛ از پیش‌نویس تا دریافت‌شده.',
                'fields' => [
                    $f('order_no', 'شماره سفارش', 'text', true, ['max' => 40, 's' => 'PO-1001']),
                    $f('supplier_name', 'تأمین‌کننده', 'text', true, ['max' => 150, 's' => 'شرکت نمونه']),
                    $f('order_date', 'تاریخ', 'date', true, ['s' => '1405/09/10']),
                    $f('total', 'مبلغ کل (ریال)', 'money', true, ['s' => '120000000']),
                    $f('notes', 'توضیحات', 'area', false, ['max' => 500, 'nolist' => true]),
                ], 'unique' => 'order_no',
            ] + $st(['draft' => 'پیش‌نویس', 'sent' => 'ارسال‌شده', 'received' => 'دریافت‌شده', 'cancelled' => 'لغوشده'], ['draft' => 'muted', 'sent' => 'info', 'received' => 'ok', 'cancelled' => 'bad'],
                ['draft' => ['sent' => 'ارسال', 'cancelled' => 'لغو'], 'sent' => ['received' => 'دریافت شد', 'cancelled' => 'لغو']], 'draft', ['draft', 'cancelled']),

            'erp-sales' => ['title' => 'فاکتورهای فروش', 'one' => 'فاکتور', 'table' => 'dp_sales_invoices', 'icon' => 'banknote', 'ex' => 'dp-erp-sales', 'search' => ['t.invoice_no', 't.customer_name', 'c.full_name', 'c.national_code'],
                'sub' => 'صدور فاکتور فروش. جمع کل = مبلغ پایه + مالیات بر ارزش افزوده (به‌صورت خودکار). اگر کد ملی مشتری ثبت‌شده بدهید به مشتری وصل می‌شود، وگرنه نام آزاد.',
                'fields' => [
                    $f('invoice_no', 'شماره فاکتور', 'text', true, ['max' => 40, 's' => 'INV-5001']),
                    $f('customer_nc', 'کد ملی مشتری (اختیاری)', 'nc', false, ['col' => 'customer_id', 's' => '0012345678', 'nolist' => true]),
                    $f('customer_name', 'نام خریدار', 'text', false, ['max' => 150, 's' => 'علی رضایی']),
                    $f('invoice_date', 'تاریخ', 'date', true, ['s' => '1405/09/10']),
                    $f('subtotal', 'مبلغ پایه (ریال)', 'money', true, ['s' => '100000000']),
                    $f('vat_percent', 'مالیات (٪)', 'pct', false, ['default' => '9', 's' => '9']),
                    $f('total', 'جمع کل (ریال)', 'computed'),
                ], 'unique' => 'invoice_no',
                'compute' => static function (array $d): array {
                    $d['total'] = (int) $d['subtotal'] + (int) round($d['subtotal'] * (float) ($d['vat_percent'] ?? 0) / 100);
                    return $d;
                },
            ] + $st(['draft' => 'پیش‌نویس', 'issued' => 'صادرشده', 'paid' => 'پرداخت‌شده', 'cancelled' => 'ابطال‌شده'], ['draft' => 'muted', 'issued' => 'info', 'paid' => 'ok', 'cancelled' => 'bad'],
                ['draft' => ['issued' => 'صدور', 'cancelled' => 'ابطال'], 'issued' => ['paid' => 'پرداخت شد', 'cancelled' => 'ابطال']], 'draft', ['draft', 'cancelled']),

            'erp-hr' => ['title' => 'منابع انسانی', 'one' => 'پرسنل', 'table' => 'dp_employees', 'icon' => 'users', 'ex' => 'dp-erp-hr', 'search' => ['t.full_name', 't.national_code', 't.personnel_no', 't.position', 't.department'],
                'sub' => 'پرونده‌ی پرسنل شرکت: سمت، واحد، تاریخ استخدام و حقوق پایه. جدا از «کاربران سامانه» است.',
                'fields' => [
                    $f('full_name', 'نام و نام خانوادگی', 'text', true, ['max' => 150, 's' => 'سارا محمدی']),
                    $f('national_code', 'کد ملی', 'ncode', true, ['s' => '0499370899']),
                    $f('personnel_no', 'شماره پرسنلی', 'text', false, ['max' => 30, 's' => '1001']),
                    $f('position', 'سمت', 'text', false, ['max' => 100, 's' => 'کارشناس مالی']),
                    $f('department', 'واحد', 'text', false, ['max' => 100, 's' => 'مالی']),
                    $f('hire_date', 'تاریخ استخدام', 'date', false, ['s' => '1403/01/15']),
                    $f('base_salary', 'حقوق پایه (ریال)', 'money', false, ['s' => '80000000']),
                ], 'unique' => 'national_code',
            ] + $st(['active' => 'شاغل', 'leave' => 'مرخصی', 'left' => 'ترک‌کار'], ['active' => 'ok', 'leave' => 'warn', 'left' => 'muted'],
                ['active' => ['leave' => 'مرخصی', 'left' => 'ترک کار'], 'leave' => ['active' => 'بازگشت'], 'left' => ['active' => 'بازگشت به کار']], 'active', ['left']),

            'erp-letters' => ['title' => 'دبیرخانه', 'one' => 'نامه', 'table' => 'dp_letters', 'icon' => 'mail', 'ex' => 'dp-erp-letters', 'search' => ['t.letter_no', 't.subject', 't.party', 't.body'],
                'sub' => 'ثبت نامه‌های وارده، صادره و داخلی با شماره‌ی ثبت و پیگیری.',
                'fields' => [
                    $f('letter_no', 'شماره نامه', 'text', true, ['max' => 40, 's' => '1405/1001']),
                    $f('direction', 'نوع', 'select', true, ['o' => ['in' => 'وارده', 'out' => 'صادره', 'internal' => 'داخلی'], 's' => 'وارده']),
                    $f('subject', 'موضوع', 'text', true, ['max' => 200, 's' => 'درخواست همکاری']),
                    $f('party', 'فرستنده/گیرنده', 'text', false, ['max' => 150, 's' => 'شرکت نمونه']),
                    $f('letter_date', 'تاریخ', 'date', true, ['s' => '1405/09/10']),
                    $f('body', 'متن / خلاصه', 'area', false, ['max' => 2000, 'nolist' => true]),
                ], 'unique' => 'letter_no',
            ] + $st(['registered' => 'ثبت‌شده', 'in_progress' => 'در جریان', 'done' => 'بایگانی'], ['registered' => 'info', 'in_progress' => 'warn', 'done' => 'ok'],
                ['registered' => ['in_progress' => 'ارجاع', 'done' => 'بایگانی'], 'in_progress' => ['done' => 'بایگانی'], 'done' => ['in_progress' => 'بازگشایی']], 'registered', ['registered']),

            'erp-projects' => ['title' => 'پروژه‌ها', 'one' => 'پروژه', 'table' => 'dp_projects', 'icon' => 'clipboard', 'ex' => 'dp-erp-projects', 'search' => ['t.code', 't.title', 't.manager'],
                'sub' => 'پروژه‌های شرکت با مدیر، بازه‌ی زمانی، بودجه و درصد پیشرفت.',
                'fields' => [
                    $f('code', 'کد پروژه', 'key', true, ['s' => 'prj1']),
                    $f('title', 'عنوان', 'text', true, ['max' => 190, 's' => 'توسعه‌ی شعبه‌ی جدید']),
                    $f('manager', 'مدیر پروژه', 'text', false, ['max' => 120, 's' => 'سارا محمدی']),
                    $f('start_date', 'شروع', 'date', false, ['s' => '1405/07/01']),
                    $f('end_date', 'پایان', 'date', false, ['s' => '1406/01/01']),
                    $f('budget', 'بودجه (ریال)', 'money', false, ['s' => '500000000']),
                    $f('progress_percent', 'پیشرفت (٪)', 'int', false, ['min' => 0, 'max' => 100, 's' => '25']),
                ], 'unique' => 'code',
            ] + $st(['planned' => 'برنامه‌ریزی', 'running' => 'در حال اجرا', 'done' => 'پایان‌یافته', 'cancelled' => 'لغوشده'], ['planned' => 'muted', 'running' => 'info', 'done' => 'ok', 'cancelled' => 'bad'],
                ['planned' => ['running' => 'شروع', 'cancelled' => 'لغو'], 'running' => ['done' => 'پایان', 'cancelled' => 'لغو']], 'planned', ['planned', 'cancelled']),
        ];
    }

    public static function get(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /** ستون‌های فرم/ورودی (بدون فیلدهای محاسباتی) */
    public static function inputs(array $def): array
    {
        return array_values(array_filter($def['fields'], static fn ($f) => $f['t'] !== 'computed'));
    }

    /**
     * اعتبارسنجی یک ردیف (برای فرم و ورودی Excel).
     * @param \Closure(string):string $get  مقدار خام فیلد
     * @param array<string,mixed> $cache    کش جستجوی مشتری/انبار (بین ردیف‌ها مشترک)
     * @return array{0:array<string,mixed>,1:list<string>} [دادهٔ ستونی, خطاها]
     */
    public static function clean(array $def, \Closure $get, int $cid, array &$cache = []): array
    {
        $d = [];
        $errs = [];
        foreach (self::inputs($def) as $f) {
            $raw = trim($get($f['k']));
            $col = $f['col'] ?? $f['k'];
            $l = $f['l'];
            if ($raw === '' && isset($f['default'])) {
                $raw = (string) $f['default'];
            }
            if ($raw === '') {
                if ($f['r']) {
                    $errs[] = "«{$l}» الزامی است";
                    continue;
                }
                $d[$col] = in_array($f['t'], ['money', 'int', 'pct'], true) ? ($f['t'] === 'pct' ? '0' : 0) : null;
                continue;
            }
            switch ($f['t']) {
                case 'text': case 'area':
                    $max = (int) ($f['max'] ?? 190);
                    if (mb_strlen($raw) > $max) {
                        $errs[] = "«{$l}» حداکثر $max نویسه";
                        break;
                    }
                    $d[$col] = $raw;
                    break;
                case 'int':
                    $v = Fields::digits($raw);
                    if (!preg_match('/^\d{1,9}$/', $v) || (int) $v < ($f['min'] ?? 0) || (int) $v > ($f['max'] ?? PHP_INT_MAX)) {
                        $errs[] = "«{$l}» باید عدد صحیح" . (isset($f['max']) ? ' بین ' . ($f['min'] ?? 0) . ' تا ' . $f['max'] : '') . ' باشد';
                        break;
                    }
                    $d[$col] = (int) $v;
                    break;
                case 'money':
                    $v = Fields::digits($raw);
                    if (preg_match('/^[0\s,٬.]+$/', $v) && !$f['r']) {
                        $d[$col] = 0;
                        break;
                    }
                    $n = Validator::amount($raw);
                    if ($n === null) {
                        $errs[] = "«{$l}» مبلغ معتبر (ریال، صحیح و مثبت) نیست";
                        break;
                    }
                    $d[$col] = $n;
                    break;
                case 'pct':
                    $p = Validator::percent($raw);
                    if ($p === null) {
                        $errs[] = "«{$l}» باید ۰ تا ۱۰۰ باشد";
                        break;
                    }
                    $d[$col] = (string) $p;
                    break;
                case 'date':
                    $g = Jalali::parse(Fields::digits($raw));
                    if ($g === null) {
                        $errs[] = "«{$l}» تاریخ شمسی معتبر نیست (مثال 1405/09/15)";
                        break;
                    }
                    $d[$col] = $g;
                    break;
                case 'select':
                    $o = $f['o'];
                    $key = isset($o[$raw]) ? $raw : (array_search($raw, $o, true) ?: null);
                    if ($key === null) {
                        $errs[] = "«{$l}» باید یکی از: " . implode('، ', $o);
                        break;
                    }
                    $d[$col] = (string) $key;
                    break;
                case 'nc':
                    $nc = Fields::digits($raw);
                    $cache['c'][$nc] ??= (int) DB::scalar('SELECT id FROM customers WHERE company_id = ? AND national_code = ?', [$cid, $nc]);
                    if ($cache['c'][$nc] === 0) {
                        $errs[] = "مشتری با کد ملی $nc در این شرکت پیدا نشد";
                        break;
                    }
                    $d[$col] = $cache['c'][$nc];
                    break;
                case 'wh':
                    $cache['w'][$raw] ??= (int) DB::scalar('SELECT id FROM dp_warehouses WHERE company_id = ? AND (code = ? OR name = ?) AND status = ?', [$cid, $raw, $raw, 'active']);
                    if ($cache['w'][$raw] === 0) {
                        $errs[] = "انبار فعال «$raw» تعریف نشده (ابتدا در «انبارها» بسازید)";
                        break;
                    }
                    $d[$col] = $cache['w'][$raw];
                    break;
                case 'iban':
                    $v = strtoupper(preg_replace('/\s+/', '', Fields::digits($raw)) ?? '');
                    if (!preg_match('/^IR\d{24}$/', $v)) {
                        $errs[] = "«{$l}» باید IR و ۲۴ رقم باشد";
                        break;
                    }
                    $d[$col] = $v;
                    break;
                case 'last4':
                    $v = Fields::digits($raw);
                    if (!preg_match('/^\d{4}$/', $v)) {
                        $errs[] = "«{$l}» دقیقاً ۴ رقم است (شماره‌ی کامل کارت را وارد نکنید)";
                        break;
                    }
                    $d[$col] = $v;
                    break;
                case 'expiry':
                    $v = Fields::digits($raw);
                    if (!preg_match('#^(0[1-9]|1[0-2])/\d{2}$#', $v)) {
                        $errs[] = "«{$l}» به شکل MM/YY";
                        break;
                    }
                    $d[$col] = $v;
                    break;
                case 'key':
                    $v = strtolower($raw);
                    if (!preg_match('/^[a-z][a-z0-9_-]{1,39}$/', $v)) {
                        $errs[] = "«{$l}» فقط حروف کوچک انگلیسی، رقم، _ و - (۲ تا ۴۰ نویسه) و شروع با حرف";
                        break;
                    }
                    $d[$col] = $v;
                    break;
                case 'ncode':
                    $v = Fields::digits($raw);
                    if (!Validator::nationalCode($v)) {
                        $errs[] = "«{$l}» معتبر نیست";
                        break;
                    }
                    $d[$col] = $v;
                    break;
            }
        }
        if (!$errs && isset($def['compute'])) {
            $d = ($def['compute'])($d);
        }
        return [$d, $errs];
    }

    /** مقدار نمایشی (متن ساده) یک فیلد برای لیست/CSV؛ $row شامل _cust, _nc, _wh از JOIN */
    public static function display(array $f, array $row): string
    {
        $col = $f['col'] ?? $f['k'];
        $v = $row[$col] ?? null;
        if ($f['t'] === 'nc') {
            return $v === null ? '' : trim(($row['_cust'] ?? '') . ' (' . ($row['_nc'] ?? '') . ')');
        }
        if ($f['t'] === 'wh') {
            return (string) ($row['_wh'] ?? '');
        }
        if ($v === null || $v === '') {
            return '';
        }
        return match ($f['t']) {
            'date' => Jalali::format((string) $v),
            'select' => (string) ($f['o'][$v] ?? $v),
            'money', 'computed' => number_format((int) $v),
            'pct' => rtrim(rtrim(number_format((float) $v, 2), '0'), '.') . '٪',
            default => (string) $v,
        };
    }

    /** SELECT پایه با JOIN مشتری/انبار */
    public static function selectSql(array $def): string
    {
        $types = array_column($def['fields'], 't');
        $cols = 't.*';
        $join = '';
        if (in_array('nc', $types, true)) {
            $cols .= ', c.full_name AS _cust, c.national_code AS _nc';
            $join .= ' LEFT JOIN customers c ON c.id = t.customer_id';
        }
        if (in_array('wh', $types, true)) {
            $cols .= ', w.name AS _wh, w.code AS _whc';
            $join .= ' LEFT JOIN dp_warehouses w ON w.id = t.warehouse_id';
        }
        return "SELECT $cols FROM {$def['table']} t$join";
    }

    /** فهرست ماژول‌هایی که در «ورودی و خروجی Excel» ظاهر می‌شوند */
    public static function exchangeEntities(): array
    {
        $out = [];
        foreach (self::all() as $slug => $def) {
            $cols = [];
            foreach (self::inputs($def) as $f) {
                $help = match ($f['t']) {
                    'date' => 'تاریخ شمسی 1405/09/15',
                    'select' => 'یکی از: ' . implode('، ', $f['o']),
                    'money' => 'ریال، عدد صحیح',
                    'nc' => 'مشتری باید قبلاً ثبت شده باشد',
                    'wh' => 'کد یا نام انبار تعریف‌شده',
                    default => '',
                };
                $cols[] = [$f['k'], $f['l'], $f['r'], $f['t'] === 'money' || $f['t'] === 'int' ? 'number' : 'text', [$f['s'] ?? ''], $help];
            }
            $out['dp-' . $slug] = ['label' => $def['title'], 'perm' => 'dp.manage', 'key' => $def['unique'] ?? '', 'cols' => $cols, 'module' => $slug];
        }
        return $out;
    }

    /** درج یک ردیف (بعد از clean). status پیش‌فرض و فیلدهای ثابت اضافه می‌شود. */
    public static function insertRow(array $def, int $cid, array $d, ?int $uid): int
    {
        $row = ['company_id' => $cid] + $d + ['status' => $def['default'], 'created_by' => $uid, 'created_at' => date('Y-m-d H:i:s')];
        if (!empty($def['nostatus'])) {
            unset($row['status']);
        }
        $cols = array_keys($row);
        return DB::insert('INSERT INTO ' . $def['table'] . ' (' . implode(', ', $cols) . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')', array_values($row));
    }

    /** مقادیر موجود کلید یکتا برای تشخیص تکراری در ورودی Excel */
    public static function existingKeys(array $def, int $cid): array
    {
        if (empty($def['unique'])) {
            return [];
        }
        $u = $def['unique'];
        return array_flip(array_map('mb_strtolower', array_column(DB::all("SELECT $u AS v FROM {$def['table']} WHERE company_id = ?", [$cid]), 'v')));
    }

    /** خروجی کامل یک ماژول (همان ستون‌های فایل نمونه) صفحه‌صفحه */
    public static function exportRows(array $def, int $cid): \Generator
    {
        $last = 0;
        $sql = self::selectSql($def) . ' WHERE t.company_id = ? AND t.id > ? ORDER BY t.id LIMIT 2000';
        while ($rows = DB::all($sql, [$cid, $last])) {
            foreach ($rows as $r) {
                $last = (int) $r['id'];
                $line = [];
                foreach (self::inputs($def) as $f) {
                    $line[] = match ($f['t']) {
                        'nc' => (string) ($r['_nc'] ?? ''),
                        'wh' => (string) ($r['_wh'] ?? ''),
                        'money', 'int', 'pct' => (string) ($r[$f['col'] ?? $f['k']] ?? ''),
                        default => self::display($f, $r),
                    };
                }
                yield $line;
            }
        }
    }
}
