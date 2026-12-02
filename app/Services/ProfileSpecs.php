<?php
declare(strict_types=1);

namespace App\Services;

/** مشخصه‌ی بخش‌های پروفایل (فرم، اعتبارسنجی، نمایش و ممیزی از همین‌جا می‌آیند) */
final class ProfileSpecs
{
    public const CUSTOMER_TYPES = ['real' => 'حقیقی', 'legal' => 'حقوقی'];

    /** @return array<string,string> نمایندگان فعال شرکت جاری برای فهرست انتخاب (خالی اگر شرکتی در جلسه نباشد) */
    public static function agentOptions(): array
    {
        try {
            $cid = \App\Core\Auth::companyId();
            $rows = $cid ? \App\Core\Database::all('SELECT id, name FROM agents WHERE company_id = ? AND is_active = 1 ORDER BY name', [$cid]) : [];
        } catch (\Throwable) {
            $rows = [];
        }
        $out = [];
        foreach ($rows as $r) {
            $out[(string) $r['id']] = (string) $r['name'];
        }
        return $out;
    }

    public static function customer(): array
    {
        return [
            'کد، نماینده و معرف‌ها' => [
                ['customer_code', 'کد مشتری (اختیاری)', 'text', ['max' => 30]],
                ['agent_id', 'نماینده / بازاریاب', 'select', ['options' => self::agentOptions()]],
                ['referrer1_name', 'معرف 1 — نام و نام خانوادگی', 'text', ['max' => 120]],
                ['referrer1_phone', 'معرف 1 — شماره تماس', 'phone'],
                ['referrer2_name', 'معرف 2 — نام و نام خانوادگی', 'text', ['max' => 120]],
                ['referrer2_phone', 'معرف 2 — شماره تماس', 'phone'],
            ],
            'هویتی' => [
                ['customer_type', 'نوع مشتری', 'select', ['options' => self::CUSTOMER_TYPES, 'req' => true, 'default' => 'real']],
                ['father_name', 'نام پدر', 'text', ['max' => 80]],
                ['birth_date', 'تاریخ تولد (شمسی)', 'date'],
                ['gender', 'جنسیت', 'select', ['options' => ['male' => 'مرد', 'female' => 'زن']]],
                ['marital', 'وضعیت تأهل', 'select', ['options' => ['single' => 'مجرد', 'married' => 'متأهل']]],
                ['education', 'تحصیلات', 'select', ['options' => ['under_diploma' => 'زیر دیپلم', 'diploma' => 'دیپلم', 'associate' => 'کاردانی', 'bachelor' => 'کارشناسی', 'master' => 'کارشناسی ارشد', 'phd' => 'دکتری']]],
                ['legal_name', 'نام شرکت (حقوقی)', 'text', ['max' => 190, 'hint' => 'برای مشتری حقوقی الزامی است.']],
                ['economic_code', 'کد اقتصادی (حقوقی)', 'economic'],
                ['registration_no', 'شماره ثبت (حقوقی)', 'text', ['max' => 30]],
            ],
            'تماس و نشانی' => [
                ['email', 'ایمیل', 'email'],
                ['phone', 'تلفن ثابت', 'phone'],
                ['province', 'استان', 'text', ['max' => 40, 'list' => 'province']],
                ['city', 'شهر', 'text', ['max' => 60]],
                ['postal_code', 'کد پستی', 'postal'],
                ['address', 'نشانی', 'textarea', ['max' => 300]],
            ],
            'شغل و درآمد' => [
                ['employment_type', 'نوع اشتغال', 'select', ['options' => ['employee' => 'کارمند', 'self' => 'آزاد', 'business' => 'کسب‌وکار', 'retired' => 'بازنشسته', 'student' => 'دانشجو', 'other' => 'سایر']]],
                ['job_title', 'عنوان شغلی', 'text', ['max' => 100]],
                ['employer', 'محل کار', 'text', ['max' => 150]],
                ['monthly_income', 'درآمد ماهانه (ریال)', 'money'],
            ],
            'حساب بانکی' => [
                ['bank_name', 'بانک', 'text', ['max' => 60, 'list' => 'bank']],
                ['iban', 'شماره شبا', 'iban', ['ph' => 'IR…', 'hint' => 'IR و 24 رقم؛ کنترل mod-97 انجام می‌شود.']],
            ],
            'فرد معرف / تماس اضطراری' => [
                ['emergency_name', 'نام', 'text', ['max' => 100]],
                ['emergency_mobile', 'موبایل', 'mobile'],
                ['emergency_relation', 'نسبت', 'text', ['max' => 40]],
            ],
        ];
    }

    public static function merchant(): array
    {
        return [
            'مشخصات حقوقی' => [
                ['legal_name', 'نام حقوقی', 'text'],
                ['economic_code', 'کد اقتصادی', 'economic'],
                ['owner_national_code', 'کد ملی مدیر/مالک', 'nid'],
            ],
            'تماس' => [
                ['phone', 'تلفن ثابت', 'phone'],
                ['email', 'ایمیل', 'email'],
                ['website', 'وب‌سایت', 'url', ['ph' => 'https://']],
                ['province', 'استان', 'text', ['max' => 40, 'list' => 'province']],
                ['postal_code', 'کد پستی', 'postal'],
            ],
            'تسویه' => [
                ['bank_name', 'بانک', 'text', ['max' => 60, 'list' => 'bank']],
                ['iban', 'شماره شبا (محل واریز تسویه)', 'iban', ['ph' => 'IR…']],
                ['settlement_days', 'فاصله‌ی تسویه (روز)', 'int', ['min' => 0, 'max' => 90, 'hint' => 'اطلاعاتی؛ زمان‌بندی تسویه دستی است.']],
            ],
        ];
    }

    public static function product(): array
    {
        return [
            'مشخصات تکمیلی' => [
                ['brand', 'برند', 'text', ['max' => 80]],
                ['warranty_months', 'گارانتی (ماه)', 'int', ['min' => 0, 'max' => 120]],
                ['low_stock_threshold', 'آستانه‌ی هشدار کمبود موجودی', 'int', ['min' => 0, 'max' => 100000, 'hint' => '0 = بدون هشدار']],
                ['description', 'توضیحات', 'textarea', ['max' => 1000]],
                ['specs', 'مشخصات فنی', 'textarea', ['max' => 1000]],
            ],
        ];
    }

    public static function company(): array
    {
        return [
            'مشخصات' => [
                ['legal_name', 'نام حقوقی', 'text'],
                ['economic_code', 'کد اقتصادی', 'economic'],
                ['phone', 'تلفن', 'phone'],
                ['email', 'ایمیل', 'email'],
                ['website', 'وب‌سایت', 'url', ['ph' => 'https://']],
                ['address', 'نشانی', 'textarea', ['max' => 300]],
            ],
        ];
    }
}
