<?php
declare(strict_types=1);

namespace App\Services\Builder;

use App\Core\Database as DB;

/** قالب‌های آماده (داخل کد) + قالب‌های ذخیره‌شده‌ی هر شرکت. هر payload هنگام استفاده دوباره پاک‌سازی می‌شود. */
final class BuilderTemplates
{
    public static function builtin(string $kind): array
    {
        if ($kind === 'form') {
            return [
                'loan-apply' => ['درخواست تسهیلات', 'نام، موبایل، کد ملی، مبلغ و هدف', ['fields' => [
                    ['id' => 'f1', 'type' => 'heading', 'text' => 'مشخصات متقاضی'],
                    ['id' => 'f2', 'type' => 'text', 'label' => 'نام و نام خانوادگی', 'required' => true, 'width' => 'half'],
                    ['id' => 'f3', 'type' => 'mobile', 'label' => 'شماره‌ی موبایل', 'required' => true, 'width' => 'half'],
                    ['id' => 'f4', 'type' => 'national_code', 'label' => 'کد ملی', 'required' => true, 'width' => 'half'],
                    ['id' => 'f5', 'type' => 'amount', 'label' => 'مبلغ درخواستی (ریال)', 'required' => true, 'width' => 'half', 'min' => '1000000'],
                    ['id' => 'f6', 'type' => 'select', 'label' => 'هدف از تسهیلات', 'required' => true, 'options' => ['خرید کالا', 'سرمایه در گردش', 'درمان', 'سایر']],
                    ['id' => 'f7', 'type' => 'text', 'label' => 'توضیح هدف', 'show_if' => ['field' => 'f6', 'op' => 'eq', 'value' => 'سایر']],
                    ['id' => 'f8', 'type' => 'consent', 'text' => 'صحت اطلاعات را تأیید می‌کنم و با استعلام اعتبارسنجی موافقم.', 'required' => true],
                ], 'settings' => ['intro' => 'پس از ثبت، کارشناسان با شما تماس می‌گیرند.', 'success_message' => 'درخواست شما ثبت شد؛ به‌زودی تماس می‌گیریم.', 'submit_label' => 'ثبت درخواست', 'make_callback' => true, 'callback_hours' => '24', 'sms_reply' => true, 'sms_text' => 'درخواست شما دریافت شد و در حال بررسی است.']]],
                'contact' => ['تماس با ما', 'نام، موبایل، موضوع و پیام', ['fields' => [
                    ['id' => 'f1', 'type' => 'text', 'label' => 'نام', 'required' => true, 'width' => 'half'],
                    ['id' => 'f2', 'type' => 'mobile', 'label' => 'موبایل', 'required' => true, 'width' => 'half'],
                    ['id' => 'f3', 'type' => 'select', 'label' => 'موضوع', 'options' => ['پشتیبانی', 'فروش', 'همکاری', 'سایر']],
                    ['id' => 'f4', 'type' => 'textarea', 'label' => 'پیام', 'required' => true, 'min' => '5'],
                ], 'settings' => ['success_message' => 'پیام شما ثبت شد.', 'submit_label' => 'ارسال پیام', 'make_callback' => true, 'callback_hours' => '24']]],
                'survey' => ['نظرسنجی رضایت', 'امتیاز و توضیح شرطی برای نارضایتی', ['fields' => [
                    ['id' => 'f1', 'type' => 'radio', 'label' => 'میزان رضایت شما', 'required' => true, 'options' => ['عالی', 'خوب', 'متوسط', 'ناراضی']],
                    ['id' => 'f2', 'type' => 'textarea', 'label' => 'چه چیزی باید بهتر شود؟', 'show_if' => ['field' => 'f1', 'op' => 'eq', 'value' => 'ناراضی'], 'required' => true],
                    ['id' => 'f3', 'type' => 'checkbox', 'label' => 'از کدام خدمت استفاده کردید؟', 'options' => ['تسهیلات', 'خرید اقساطی', 'پشتیبانی']],
                ], 'settings' => ['success_message' => 'از نظر شما سپاسگزاریم.', 'submit_label' => 'ثبت نظر']]],
                'job-application' => ['فرم استخدام', 'مشخصات، سابقه، تحصیلات و انگیزه', ['fields' => [
                    ['id' => 'f1', 'type' => 'heading', 'text' => 'مشخصات'],
                    ['id' => 'f2', 'type' => 'text', 'label' => 'نام و نام خانوادگی', 'required' => true, 'width' => 'half'],
                    ['id' => 'f3', 'type' => 'mobile', 'label' => 'موبایل', 'required' => true, 'width' => 'half'],
                    ['id' => 'f4', 'type' => 'email', 'label' => 'ایمیل', 'width' => 'half'],
                    ['id' => 'f5', 'type' => 'date', 'label' => 'تاریخ تولد', 'width' => 'half'],
                    ['id' => 'f6', 'type' => 'select', 'label' => 'سطح تحصیلات', 'options' => ['دیپلم', 'کارشناسی', 'کارشناسی ارشد', 'دکتری'], 'width' => 'half'],
                    ['id' => 'f7', 'type' => 'select', 'label' => 'سابقه‌ی کار', 'options' => ['بدون سابقه', 'کمتر از ۲ سال', '۲ تا ۵ سال', 'بیش از ۵ سال'], 'width' => 'half'],
                    ['id' => 'f8', 'type' => 'url', 'label' => 'پیوند رزومه یا پروفایل', 'placeholder' => 'https://'],
                    ['id' => 'f9', 'type' => 'textarea', 'label' => 'چرا می‌خواهید با ما کار کنید؟', 'min' => '20'],
                    ['id' => 'f10', 'type' => 'consent', 'text' => 'صحت اطلاعات را تأیید می‌کنم.', 'required' => true],
                ], 'settings' => ['success_message' => 'درخواست شما ثبت شد؛ در صورت تناسب، با شما تماس می‌گیریم.', 'submit_label' => 'ارسال درخواست']]],
                'support-ticket' => ['درخواست پشتیبانی', 'موضوع، فوریت و شرح مشکل', ['fields' => [
                    ['id' => 'f1', 'type' => 'text', 'label' => 'نام', 'required' => true, 'width' => 'half'],
                    ['id' => 'f2', 'type' => 'mobile', 'label' => 'موبایل', 'required' => true, 'width' => 'half'],
                    ['id' => 'f3', 'type' => 'select', 'label' => 'موضوع', 'required' => true, 'options' => ['اقساط و پرداخت', 'قرارداد', 'حساب کاربری', 'فروشگاه', 'سایر'], 'width' => 'half'],
                    ['id' => 'f4', 'type' => 'radio', 'label' => 'فوریت', 'options' => ['عادی', 'مهم', 'فوری'], 'default' => 'عادی', 'width' => 'half'],
                    ['id' => 'f5', 'type' => 'textarea', 'label' => 'شرح مشکل', 'required' => true, 'min' => '10'],
                ], 'settings' => ['success_message' => 'درخواست شما ثبت شد؛ کارشناسان پیگیری می‌کنند.', 'submit_label' => 'ثبت درخواست', 'make_callback' => true, 'callback_hours' => '2']]],
                'event-registration' => ['ثبت‌نام رویداد', 'مشخصات، تعداد همراه و ساعت حضور', ['fields' => [
                    ['id' => 'f1', 'type' => 'text', 'label' => 'نام و نام خانوادگی', 'required' => true, 'width' => 'half'],
                    ['id' => 'f2', 'type' => 'mobile', 'label' => 'موبایل', 'required' => true, 'width' => 'half'],
                    ['id' => 'f3', 'type' => 'number', 'label' => 'تعداد همراه', 'min' => '0', 'max' => '5', 'default' => '0', 'width' => 'third'],
                    ['id' => 'f4', 'type' => 'time', 'label' => 'ساعت حضور', 'width' => 'third'],
                    ['id' => 'f5', 'type' => 'select', 'label' => 'نحوه‌ی آشنایی', 'options' => ['اینستاگرام', 'دوستان', 'سایت', 'سایر'], 'width' => 'third'],
                    ['id' => 'f6', 'type' => 'consent', 'text' => 'قوانین رویداد را می‌پذیرم.', 'required' => true],
                ], 'settings' => ['success_message' => 'ثبت‌نام شما انجام شد.', 'submit_label' => 'ثبت‌نام', 'sms_reply' => false]]],
                'merchant-apply' => ['درخواست همکاری فروشگاه', 'مشخصات کسب‌وکار، کد پستی و شبا', ['fields' => [
                    ['id' => 'f1', 'type' => 'heading', 'text' => 'اطلاعات فروشگاه'],
                    ['id' => 'f2', 'type' => 'text', 'label' => 'نام فروشگاه', 'required' => true, 'width' => 'half'],
                    ['id' => 'f3', 'type' => 'text', 'label' => 'نام مدیر', 'required' => true, 'width' => 'half'],
                    ['id' => 'f4', 'type' => 'mobile', 'label' => 'موبایل', 'required' => true, 'width' => 'half'],
                    ['id' => 'f5', 'type' => 'phone', 'label' => 'تلفن ثابت', 'width' => 'half'],
                    ['id' => 'f6', 'type' => 'postal_code', 'label' => 'کد پستی', 'width' => 'half'],
                    ['id' => 'f7', 'type' => 'iban', 'label' => 'شماره شبا برای تسویه', 'width' => 'half'],
                    ['id' => 'f8', 'type' => 'textarea', 'label' => 'نشانی', 'required' => true],
                ], 'settings' => ['success_message' => 'درخواست شما ثبت شد؛ همکاران ما تماس می‌گیرند.', 'submit_label' => 'ارسال درخواست', 'make_callback' => true, 'callback_hours' => '24']]],
                'feedback-stars' => ['امتیازدهی سریع', 'ستاره‌ی ۱ تا ۵ و توضیح', ['fields' => [
                    ['id' => 'f1', 'type' => 'rating', 'label' => 'به تجربه‌ی خود امتیاز دهید', 'required' => true],
                    ['id' => 'f2', 'type' => 'textarea', 'label' => 'توضیح (اختیاری)'],
                ], 'settings' => ['success_message' => 'از امتیاز شما سپاسگزاریم.', 'submit_label' => 'ثبت']]],
            ];
        }
        return [
            'service-landing' => ['معرفی خدمات', 'سربرگ، ویژگی‌ها، مراحل، پرسش‌ها و فراخوان', ['description' => 'معرفی خدمات و شرایط', 'blocks' => [
                ['type' => 'hero', 'title' => 'اعتبار لحظه‌ای، شرایط شفاف', 'subtitle' => 'درخواست خود را آنلاین ثبت کنید.', 'button_text' => 'ثبت درخواست', 'button_url' => '/apply', 'tone' => 'blue'],
                ['type' => 'features', 'heading' => 'چرا ما؟', 'items' => [['icon' => 'shield', 'title' => 'امن', 'text' => 'اطلاعات شما محافظت می‌شود.'], ['icon' => 'zap', 'title' => 'سریع', 'text' => 'پاسخ در کوتاه‌ترین زمان.'], ['icon' => 'wallet', 'title' => 'شفاف', 'text' => 'بدون هزینه‌ی پنهان.']]],
                ['type' => 'steps', 'heading' => 'چطور کار می‌کند؟', 'items' => [['title' => 'ثبت درخواست', 'text' => 'فرم را پر کنید.'], ['title' => 'بررسی', 'text' => 'کارشناسان بررسی می‌کنند.'], ['title' => 'دریافت', 'text' => 'نتیجه اعلام می‌شود.']]],
                ['type' => 'faq', 'heading' => 'پرسش‌های متداول', 'items' => [['q' => 'چقدر طول می‌کشد؟', 'a' => 'معمولاً **یک روز کاری**.'], ['q' => 'مدارک لازم چیست؟', 'a' => 'کارت ملی و مدارک هویتی.']]],
                ['type' => 'cta', 'title' => 'آماده‌اید؟', 'text' => 'همین حالا شروع کنید.', 'button_text' => 'شروع', 'button_url' => '/apply', 'tone' => 'green'],
            ]]],
            'about-us' => ['درباره‌ی ما', 'معرفی، ارزش‌ها، آمار و نظر مشتریان', ['description' => 'درباره‌ی ما', 'blocks' => [
                ['type' => 'hero', 'title' => 'درباره‌ی ما', 'subtitle' => 'داستان و مأموریت ما را بخوانید.', 'button_text' => '', 'button_url' => '', 'tone' => 'dark'],
                ['type' => 'text', 'heading' => 'مأموریت ما', 'body' => "اینجا درباره‌ی مأموریت و تاریخچه بنویسید.\n\nهر پاراگراف را با یک خط خالی جدا کنید.", 'width' => 'narrow'],
                ['type' => 'columns', 'heading' => 'ارزش‌های ما', 'items' => [['title' => 'شفافیت', 'text' => 'هزینه‌ها پیش از تصمیم روشن است.'], ['title' => 'سرعت', 'text' => 'پاسخ در کوتاه‌ترین زمان.'], ['title' => 'اعتماد', 'text' => 'پشتیبانی همیشگی.']]],
                ['type' => 'stats', 'items' => [['value' => '۱۰,۰۰۰+', 'label' => 'مشتری'], ['value' => '۲۴/۷', 'label' => 'پشتیبانی'], ['value' => '۱۰۰+', 'label' => 'فروشگاه']], 'bg' => 'soft'],
                ['type' => 'quote', 'heading' => 'مشتریان ما چه می‌گویند', 'items' => [['text' => 'فرایند ساده و شفافی داشت.', 'name' => 'مشتری نمونه', 'role' => 'تهران']]],
                ['type' => 'contact', 'heading' => 'تماس با ما'],
            ]]],
            'pricing' => ['طرح‌ها و شرایط', 'طرح‌های خودکار، جدول شرایط و پرسش‌ها', ['description' => 'طرح‌های اقساطی', 'blocks' => [
                ['type' => 'hero', 'title' => 'طرح‌های اقساطی', 'subtitle' => 'نرخ‌ها به‌روز و شفاف.', 'button_text' => 'ثبت درخواست', 'button_url' => '/apply', 'tone' => 'blue', 'align' => 'center'],
                ['type' => 'plans', 'heading' => 'طرح‌های فعال', 'limit' => '6'],
                ['type' => 'table', 'heading' => 'شرایط عمومی', 'head' => 'مورد | توضیح', 'rows' => ['مدارک | کارت ملی و موبایل', 'بررسی | حداکثر یک روز کاری', 'پرداخت | اقساط مساوی ماهانه']],
                ['type' => 'alert', 'title' => 'توجه', 'text' => 'نرخ‌ها ممکن است تغییر کند؛ شرایط نهایی در قرارداد درج می‌شود.', 'kind' => 'warn'],
                ['type' => 'faq', 'heading' => 'پرسش‌های متداول', 'items' => [['q' => 'آیا تسویه‌ی زودهنگام دارید؟', 'a' => 'بله، **سود اقساط آینده** محاسبه نمی‌شود.']]],
            ]]],
            'announcement' => ['اطلاعیه', 'اطلاعیه‌ی مهم و دکمه‌ی اقدام', ['description' => 'اطلاعیه', 'blocks' => [
                ['type' => 'alert', 'title' => 'اطلاعیه‌ی مهم', 'text' => 'متن اطلاعیه را اینجا بنویسید.', 'kind' => 'bad', 'width' => 'narrow'],
                ['type' => 'text', 'heading' => 'جزئیات', 'body' => 'توضیحات کامل اطلاعیه.', 'width' => 'narrow'],
                ['type' => 'button', 'items' => [['text' => 'بازگشت به صفحه‌ی اصلی', 'url' => '/', 'style' => 'primary']], 'align' => 'center'],
            ]]],
            'contact-page' => ['صفحه‌ی تماس', 'اطلاعات تماس خودکار و فرم', ['description' => 'تماس با ما', 'blocks' => [
                ['type' => 'hero', 'title' => 'با ما در تماس باشید', 'subtitle' => 'پاسخ‌گوی شما هستیم.', 'button_text' => '', 'button_url' => '', 'tone' => 'green'],
                ['type' => 'columns', 'heading' => '', 'items' => [['title' => 'ساعت کاری', 'text' => 'شنبه تا چهارشنبه ۹ تا ۱۷'], ['title' => 'پشتیبانی', 'text' => 'پیگیری درخواست‌ها از پنل مشتریان']]],
                ['type' => 'contact', 'heading' => 'راه‌های ارتباطی'],
                ['type' => 'form', 'heading' => 'پیام بدهید', 'slug' => ''],
            ]]],
            'campaign' => ['صفحه‌ی کمپین', 'سربرگ، آمار، توضیح، فرم و فراخوان', ['description' => 'کمپین ویژه', 'blocks' => [
                ['type' => 'hero', 'title' => 'پیشنهاد ویژه‌ی این ماه', 'subtitle' => 'ظرفیت محدود است.', 'button_text' => '', 'button_url' => '', 'tone' => 'dark'],
                ['type' => 'stats', 'items' => [['value' => '۲۴ ساعته', 'label' => 'پاسخ‌گویی'], ['value' => '۰٪', 'label' => 'کارمزد پنهان']]],
                ['type' => 'text', 'heading' => 'درباره‌ی پیشنهاد', 'body' => "شرایط را اینجا بنویسید.\n\nهر پاراگراف را با یک خط خالی جدا کنید."],
                ['type' => 'form', 'heading' => 'ثبت‌نام', 'slug' => ''],
            ]]],
        ];
    }

    public static function saved(int $cid, string $kind): array
    {
        return DB::all('SELECT id, name, created_at FROM builder_templates WHERE company_id = ? AND kind = ? ORDER BY id DESC LIMIT 100', [$cid, $kind]);
    }

    /** @return array{0:string,1:array}|null [نام، payload] از کلید داخلی (b:key) یا شناسه‌ی ذخیره‌شده (s:id). */
    public static function resolve(int $cid, string $kind, string $ref): ?array
    {
        if (str_starts_with($ref, 'b:')) {
            $b = self::builtin($kind)[substr($ref, 2)] ?? null;
            return $b ? [$b[0], $b[2]] : null;
        }
        if (str_starts_with($ref, 's:')) {
            $r = DB::one('SELECT name, payload_json FROM builder_templates WHERE id = ? AND company_id = ? AND kind = ?', [(int) substr($ref, 2), $cid, $kind]);
            $p = $r ? json_decode((string) $r['payload_json'], true) : null;
            return $r && is_array($p) ? [(string) $r['name'], $p] : null;
        }
        return null;
    }
}
