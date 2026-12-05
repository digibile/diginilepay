<?php
declare(strict_types=1);

use App\Core\Csrf;
use App\Core\Jalali;
use App\Core\View;

function e(mixed $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** ارقام در کل رابط لاتین است؛ ارقام فارسی/عربی ورودی نیز به لاتین تبدیل می‌شوند. */
function fa(string|int|float $s): string
{
    return \App\Core\Fields::digits((string) $s);
}

function money(int $n): string
{
    return fa(number_format($n)) . ' ریال';
}

/** مبلغ با واحد کم‌رنگ و کوچک‌تر (برای کارت‌های آماری) */
function money_unit(int $n): string
{
    return fa(number_format($n)) . '<span class="unit">ریال</span>';
}

function num(int $n): string
{
    return fa(number_format($n));
}

function jdate(?string $d, bool $time = false): string
{
    return $d ? fa(Jalali::format($d, $time)) : '—';
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(Csrf::token()) . '">';
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/assets/' . $path;
    if (!is_file($file)) {
        return '/assets/' . $path;
    }
    static $bust = null;
    $bust ??= (is_file(BASE_PATH . '/storage/asset-bust.txt') ? trim((string) @file_get_contents(BASE_PATH . '/storage/asset-bust.txt')) : '0');
    $tok = filemtime($file) . '-' . str_replace('.', '', \\App\\Core\\Version::CURRENT) . '-' . $bust;
    // Versioned URLs bypass stale public_html copies and CDN/browser caches.
    if (\\App\\Core\\Env::get('ASSET_VERSIONED', '1') !== '0') {
        return '/assets-v/' . $tok . '/' . $path;
    }
    return '/assets/' . $path . '?v=' . $tok;
}

function old(string $key, string $default = ''): string
{
    return View::old($key, $default);
}

function ferr(string $key): string
{
    return View::ferr($key);
}

function badge(string $text, string $tone): string
{
    return '<span class="badge badge--' . e($tone) . '">' . e($text) . '</span>';
}

function status_badge(string $kind, string $value): string
{
    static $map = [
        'loan' => [
            'pending' => ['در انتظار تأیید', 'warn'], 'active' => ['فعال', 'ok'],
            'rejected' => ['ردشده', 'bad'], 'cancelled' => ['لغوشده', 'bad'], 'closed' => ['تسویه‌شده', 'muted'],
        ],
        'installment' => [
            'due' => ['پرداخت‌نشده', 'warn'], 'partial' => ['پرداخت جزئی', 'info'], 'paid' => ['پرداخت‌شده', 'ok'],
        ],
        'order' => [
            'pending' => ['در انتظار', 'warn'], 'confirmed' => ['تأییدشده', 'ok'], 'cancelled' => ['لغوشده', 'bad'],
        ],
        'lead' => [
            'new' => ['جدید', 'info'], 'contacted' => ['پیگیری شد', 'warn'], 'qualified' => ['واجد شرایط', 'ok'], 'converted' => ['تبدیل به مشتری', 'ok'], 'rejected' => ['ردشده', 'bad'],
        ],
        'entity' => [
            'active' => ['فعال', 'ok'], 'suspended' => ['تعلیق', 'bad'], 'blocked' => ['مسدود', 'bad'],
            'disabled' => ['غیرفعال', 'muted'],
            'in_hand' => ['نزد صندوق', 'info'], 'deposited' => ['واگذار به بانک', 'warn'], 'cleared' => ['وصول‌شده', 'ok'], 'bounced' => ['برگشتی', 'bad'], 'endorsed' => ['پشت‌نویسی‌شده', 'muted'],
            'issued' => ['صادرشده', 'info'], 'new' => ['جدید', 'info'], 'contacted' => ['پیگیری شد', 'warn'], 'qualified' => ['واجد شرایط', 'ok'], 'converted' => ['تبدیل به مشتری', 'ok'], 'rejected' => ['ردشده', 'bad'], 'passed' => ['پاس‌شده', 'ok'], 'cancelled' => ['ابطال‌شده', 'muted'],
        ],
    ];
    [$label, $tone] = $map[$kind][$value] ?? [$value, 'muted'];
    return badge($label, $tone);
}

function icon(string $name, int $size = 20): string
{
    static $paths = [
        'sparkles' => '<path d="M12 3l1.8 4.7L18.5 9.5l-4.7 1.8L12 16l-1.8-4.7L5.5 9.5l4.7-1.8L12 3z"/><path d="M19 15l.8 2.2L22 18l-2.2.8L19 21l-.8-2.2L16 18l2.2-.8L19 15z"/>',
        'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
        'building' => '<path d="M4 21V4a1 1 0 0 1 1-1h9a1 1 0 0 1 1 1v17M15 9h4a1 1 0 0 1 1 1v11M3 21h18M8 7h3M8 11h3M8 15h3"/>',
        'users' => '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.6-3.4 3.2-5.5 6.5-5.5s5.9 2.1 6.5 5.5M16 4.8a3.5 3.5 0 0 1 0 6.4M18 14.8c1.9.6 3.2 2.3 3.5 5.2"/>',
        'shield' => '<path d="M12 3l8 3v6c0 4.5-3.2 8-8 9-4.8-1-8-4.5-8-9V6l8-3z"/><path d="M9 12l2 2 4-4"/>',
        'id-card' => '<rect x="3" y="5" width="18" height="14" rx="2"/><circle cx="9" cy="11" r="2"/><path d="M6 16c.4-1.6 1.6-2.4 3-2.4s2.6.8 3 2.4M14 10h4M14 13h3"/>',
        'tag' => '<path d="M3 12V4a1 1 0 0 1 1-1h8l9 9-9 9-9-9z"/><circle cx="8" cy="8" r="1.2"/>',
        'file-text' => '<path d="M6 3h8l5 5v12a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V4a1 1 0 0 1 1-1z"/><path d="M14 3v5h5M8 13h8M8 17h6"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M3 10h18M8 3v4M16 3v4"/>',
        'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2"/><path d="M9 4h6v3H9zM9 12h6M9 16h4"/>',
        'wallet' => '<path d="M4 7a2 2 0 0 1 2-2h12v4"/><rect x="3" y="7" width="18" height="13" rx="2"/><circle cx="16.5" cy="13.5" r="1.2"/>',
        'logout' => '<path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4M16 8l4 4-4 4M20 12H9"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'check' => '<path d="M5 12.5l4.5 4.5L19 7.5"/>',
        'x' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'save' => '<path d="M5 4h11l3 3v13H5z"/><path d="M8 4v5h7V4M8 20v-6h8v6"/>',
        'play' => '<path d="M7 5l12 7-12 7z"/>',
        'printer' => '<path d="M7 9V4h10v5M7 17H5a1 1 0 0 1-1-1v-6a1 1 0 0 1 1-1h14a1 1 0 0 1 1 1v6a1 1 0 0 1-1 1h-2"/><rect x="7" y="14" width="10" height="6" rx="1"/>',
        'maximize' => '<path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/>',
        'minimize' => '<path d="M9 4v5H4M15 4v5h5M9 20v-5H4M15 20v-5h5"/>',
        'columns' => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M9 4v16M15 4v16"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/>',
        'edit' => '<path d="M4 20h4L19 9l-4-4L4 16v4z"/><path d="M13.5 6.5l4 4"/>',
        'search' => '<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'trash' => '<path d="M4 7h16M9 7V4h6v3M6 7l1 13h10l1-13M10 11v6M14 11v6"/>',
        'alert' => '<path d="M12 3l10 18H2L12 3z"/><path d="M12 10v5M12 18v.5"/>',
        'store' => '<path d="M4 9l1.5-5h13L20 9M4 9v11h16V9M4 9c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3"/><path d="M10 20v-5h4v5"/>',
        'box' => '<path d="M3 7l9-4 9 4-9 4-9-4z"/><path d="M3 7v10l9 4 9-4V7M12 11v10"/>',
        'cart' => '<circle cx="9" cy="20" r="1.5"/><circle cx="17" cy="20" r="1.5"/><path d="M3 4h2.5l2.2 10.5h10l2-7.5H6.5"/>',
        'book' => '<path d="M5 4h11a3 3 0 0 1 3 3v13H8a3 3 0 0 1-3-3V4z"/><path d="M5 17a3 3 0 0 1 3-3h11M9 8h6"/>',
        'scale' => '<path d="M12 4v16M7 20h10M5 7h14"/><path d="M5 7l-3 7a3.5 3.5 0 0 0 6 0L5 7zM19 7l-3 7a3.5 3.5 0 0 0 6 0l-3-7z"/>',
        'chart' => '<path d="M4 20V4M4 20h16"/><path d="M8 16v-4M12 16V8M16 16v-6"/>',
        'user' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c.8-4 4-6 8-6s7.2 2 8 6"/>',
        'key' => '<circle cx="8" cy="15" r="4"/><path d="M11 12l9-9M16 7l3 3M14 9l2 2"/>',
        'upload' => '<path d="M12 16V4M7 9l5-5 5 5M4 20h16"/>',
        'download' => '<path d="M12 4v11M7 11l5 5 5-5M5 20h14"/>',
        'note' => '<path d="M5 4h14v12l-5 5H5V4z"/><path d="M14 21v-5h5M8 9h8M8 13h4"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 3v2M12 19v2M3 12h2M19 12h2M5.6 5.6l1.4 1.4M17 17l1.4 1.4M18.4 5.6L17 7M7 17l-1.4 1.4"/>',
        'moon' => '<path d="M20 14.5A8 8 0 0 1 9.5 4 8 8 0 1 0 20 14.5z"/>',
        'home' => '<path d="M3 11l9-8 9 8"/><path d="M5 10v10h14V10"/><path d="M10 20v-6h4v6"/>',
        'arrow-right' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'arrow-left' => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'phone' => '<path d="M5 4h4l2 5-2.5 1.5a11 11 0 0 0 5 5L15 13l5 2v4a2 2 0 0 1-2 2A16 16 0 0 1 3 6a2 2 0 0 1 2-2z"/>',
        'mail' => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
        'pin' => '<path d="M12 21s7-6.2 7-11a7 7 0 0 0-14 0c0 4.8 7 11 7 11z"/><circle cx="12" cy="10" r="2.5"/>',
        'lock' => '<rect x="5" y="11" width="14" height="9" rx="2"/><path d="M8 11V8a4 4 0 0 1 8 0v3"/>',
        'zap' => '<path d="M13 3L5 14h6l-1 7 8-11h-6l1-7z"/>',
        'refresh' => '<path d="M20 12a8 8 0 1 1-2.5-5.8M20 4v5h-5"/>',
        'bell' => '<path d="M6 9a6 6 0 0 1 12 0c0 6 2.5 7.5 2.5 7.5h-17S6 15 6 9z"/><path d="M10 20a2 2 0 0 0 4 0"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'banknote' => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="2.6"/><path d="M6 9v.01M18 15v.01"/>',
        'logo' => '<rect x="3" y="3" width="18" height="18" rx="5"/><path d="M8 15V9h3.2a3 3 0 0 1 0 6H8zM15.5 9v6"/>',
    ];
    $p = $paths[$name] ?? ($paths['box'] ?? '');
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** برچسب فارسی فیلدها برای نمایش تاریخچه تغییرات */
function field_label(string $key): string
{
    static $m = [
        'full_name' => 'نام', 'mobile' => 'موبایل', 'credit_limit' => 'سقف اعتبار', 'name' => 'نام', 'contact_name' => 'رابط',
        'commission_percent' => 'کارمزد٪', 'price' => 'قیمت', 'sku' => 'کد کالا', 'stock' => 'موجودی', 'months' => 'تعداد اقساط',
        'annual_rate_percent' => 'نرخ سالانه٪', 'fee_percent' => 'کارمزد صدور٪', 'late_fee_daily_percent' => 'جریمه روزانه٪',
        'min_amount' => 'حداقل مبلغ', 'max_amount' => 'حداکثر مبلغ', 'role_id' => 'نقش', 'status' => 'وضعیت', 'code' => 'کد',
        'parent_id' => 'حساب پدر', 'is_active' => 'فعال', 'description' => 'توضیحات', 'national_code' => 'کد ملی',
    ];
    return $m[$key] ?? $key;
}

/** برچسب فارسی رویدادهای حسابرسی */
function action_label(string $action): string
{
    static $m = [
        'customer.create' => 'ثبت مشتری', 'customer.update' => 'ویرایش مشتری', 'customer.import' => 'درون‌ریزی گروهی مشتریان', 'lead.create' => 'ثبت درخواست اعتبار از سایت', 'lead.status' => 'تغییر وضعیت درخواست اعتبار', 'customer.status' => 'تغییر وضعیت مشتری', 'wallet.topup' => 'شارژ کیف پول', 'wallet.withdraw' => 'برداشت از کیف پول', 'wallet.lock' => 'قفل کیف پول', 'wallet.unlock' => 'بازکردن قفل کیف پول', 'payreq.create' => 'ساخت لینک پرداخت', 'payreq.cancel' => 'لغو لینک پرداخت', 'payreq.failed' => 'پرداخت آنلاین ناموفق',
        'merchant.create' => 'ثبت فروشنده', 'merchant.update' => 'ویرایش فروشنده', 'merchant.status' => 'تغییر وضعیت فروشنده', 'merchant.settle' => 'تسویه فروشنده',
        'product.create' => 'ثبت محصول', 'product.update' => 'ویرایش محصول', 'product.status' => 'تغییر وضعیت محصول', 'product.stock' => 'تعدیل موجودی',
        'plan.create' => 'ثبت طرح', 'plan.update' => 'ویرایش طرح', 'plan.status' => 'تغییر وضعیت طرح',
        'user.create' => 'ثبت کاربر', 'user.update' => 'ویرایش کاربر', 'user.status' => 'تغییر وضعیت کاربر',
        'notify.resend' => 'ارسال مجدد پیامک', 'installment.amount' => 'ویرایش مبلغ قسط', 'installment.reschedule' => 'تغییر سررسید قسط', 'loan.cancel' => 'لغو قرارداد تسهیلات', 'loan.request' => 'درخواست تسهیلات', 'loan.approve' => 'تأیید تسهیلات', 'loan.reject' => 'رد تسهیلات', 'loan.payoff' => 'تسویه زودهنگام',
        'order.create' => 'ثبت سفارش', 'document.upload' => 'بارگذاری مدرک مشتری', 'document.approve' => 'تأیید مدرک مشتری', 'document.reject' => 'رد مدرک مشتری', 'ticket.attach' => 'پیوست تیکت', 'approval.request' => 'درخواست تأیید دوم', 'approval.approve' => 'تأیید دوم', 'approval.reject' => 'رد تأیید دوم', 'credit_limit.request' => 'درخواست افزایش سقف اعتبار', 'credit_limit.approve' => 'تأیید سقف اعتبار', 'credit_limit.reject' => 'رد سقف اعتبار', 'order.refund' => 'بازپرداخت سفارش', 'order.cancel' => 'لغو سفارش', 'ticket.create' => 'ثبت تیکت', 'ticket.reply' => 'پاسخ تیکت', 'ticket.status' => 'تغییر وضعیت تیکت', 'ticket.assign' => 'تخصیص تیکت', 'credit_policy.update' => 'ویرایش سیاست اعتباری', 'loan.guarantor_add' => 'افزودن ضامن', 'loan.guarantor_remove' => 'حذف ضامن', 'portfolio.snapshot' => 'اسنپ‌شات پرتفوی', 'note.add' => 'افزودن یادداشت', 'note.edit' => 'ویرایش یادداشت', 'note.delete' => 'حذف یادداشت', 'note.pin' => 'سنجاق یادداشت',
        'collection.note' => 'یادداشت وصول', 'installment.pay' => 'پرداخت قسط', 'account.update' => 'ویرایش حساب', 'reconcile.create' => 'ثبت تطبیق بانکی', 'reconcile.undo' => 'لغو تطبیق بانکی', 'cheque.create' => 'ثبت چک', 'cheque.update' => 'ویرایش چک', 'cheque.status' => 'تغییر وضعیت چک', 'cheque.endorse' => 'پشت‌نویسی چک', 'site.update' => 'ویرایش محتوای صفحه‌ی اصلی', 'collection.cases_generated' => 'ساخت پرونده‌های وصول', 'collection.case_note' => 'پیگیری پرونده‌ی وصول', 'collection.assign' => 'تخصیص پرونده‌ی وصول', 'collection.stage' => 'تغییر مرحله‌ی پرونده‌ی وصول', 'collection.close' => 'بستن پرونده‌ی وصول', 'sms_template.update' => 'ویرایش قالب پیامک', 'sms_template.reset' => 'بازنشانی قالب پیامک', 'sms_template.create' => 'ساخت قالب پیامک', 'sms_template.delete' => 'حذف قالب پیامک', 'integrations.update' => 'ویرایش تنظیمات پیامک و درگاه', 'integrations.clear' => 'حذف کلید یکپارچه‌سازی', 'integrations.test_sms' => 'آزمون پیامک', 'integrations.test_gateway' => 'آزمون درگاه پرداخت', 'cheque.unendorse' => 'بازگشت پشت‌نویسی چک', 'reconcile.import' => 'ورود صورت‌حساب بانکی', 'notify.run' => 'اجرای یادآوری و ارسال پیامک', 'notify.manual' => 'پیامک دستی به مشتری', 'dimension.create' => 'ثبت تفصیلی/مرکز هزینه', 'dimension.update' => 'ویرایش تفصیلی/مرکز هزینه', 'dimension.status' => 'تغییر وضعیت', 'mfa.enable' => 'فعال‌سازی تأیید دومرحله‌ای', 'mfa.disable' => 'غیرفعال‌سازی تأیید دومرحله‌ای', 'mfa.reset' => 'بازنشانی تأیید دومرحله‌ای', 'mfa.recovery_used' => 'استفاده از کد بازیابی', 'mfa.recovery_regen' => 'تولید مجدد کدهای بازیابی',
    ];
    return $m[$action] ?? $action;
}


/**
 * کارت آماری پیشرفته. کلیدها: label، value (HTML)، sub (HTML)، icon، tone (c1..c8|ok|warn|bad)،
 * href + perm (لینک فقط برای کاربر دارای مجوز)، delta (درصد تغییر نسبت به دوره‌ی قبل؛ null = نامعلوم)،
 * delta_up_good (پیش‌فرض true)، spark (فهرست اعداد برای نمودار کوچک)، meter (۰..۱۰۰) و meter_label.
 */
function stat_card(array $o): string
{
    $tone = (string) ($o['tone'] ?? 'c1');
    $href = (string) ($o['href'] ?? '');
    $perm = $o['perm'] ?? null;
    $link = $href !== '' && ($perm === null || \App\Core\Auth::can((string) $perm));
    $label = (string) $o['label'];
    $h = '<span class="stat-card__icon">' . icon((string) ($o['icon'] ?? 'chart'), 22) . '</span>';
    $h .= '<span class="stat-card__label">' . e($label) . '</span>';
    $h .= '<strong class="stat-card__value">' . $o['value'] . '</strong>';
    $meta = '';
    if (array_key_exists('delta', $o)) {
        $d = $o['delta'];
        if ($d === null) {
            $meta .= '<span class="stat-card__chip stat-card__chip--new">جدید</span>';
        } else {
            $up = $d > 0.05;
            $down = $d < -0.05;
            $good = ($o['delta_up_good'] ?? true) ? $up : $down;
            $cls = $up || $down ? ($good ? 'good' : 'bad') : 'flat';
            $meta .= '<span class="stat-card__chip stat-card__chip--' . $cls . '" title="نسبت به ماه قبل">' . ($up ? '▲' : ($down ? '▼' : '■')) . ' ' . fa(number_format(abs($d), 1)) . '٪</span>';
        }
    }
    if (!empty($o['sub'])) {
        $meta .= '<small class="stat-card__sub">' . $o['sub'] . '</small>';
    }
    if ($meta !== '') {
        $h .= '<div class="stat-card__meta">' . $meta . '</div>';
    }
    if (!empty($o['spark']) && is_array($o['spark']) && count($o['spark']) > 1) {
        $v = array_map('floatval', array_values($o['spark']));
        $mx = max($v);
        $mn = min($v);
        $span = max($mx - $mn, 1e-9);
        $n = count($v);
        $pts = [];
        foreach ($v as $i => $y) {
            $pts[] = sprintf('%.1f,%.1f', $i * (120 / ($n - 1)), 28 - (($y - $mn) / $span) * 24);
        }
        $line = implode(' ', $pts);
        $h .= '<svg class="stat-card__spark" viewBox="0 0 120 32" preserveAspectRatio="none" aria-hidden="true"><polygon points="0,32 ' . $line . ' 120,32" class="stat-card__area"/><polyline points="' . $line . '" class="stat-card__line"/></svg>';
    }
    if (isset($o['meter'])) {
        $m = max(0, min(100, (float) $o['meter']));
        // CSP اجازه‌ی style درون‌خطی نمی‌دهد؛ پس نوار پیشرفت با SVG ساخته می‌شود
        $h .= '<svg class="stat-card__meter" viewBox="0 0 100 6" preserveAspectRatio="none" role="img" aria-label="' . e(($o['meter_label'] ?? $label) . ' ' . fa((string) round($m)) . '٪') . '"><rect class="stat-card__meter-bg" width="100" height="6" rx="3"/><rect class="stat-card__meter-fill" width="' . round($m, 1) . '" height="6" rx="3"/></svg>';
        if (!empty($o['meter_label'])) {
            $h .= '<small class="stat-card__sub">' . e($o['meter_label']) . ' ' . fa(number_format($m, 1)) . '٪</small>';
        }
    }
    $cls = 'stat-card stat-card--' . $tone . ($link ? ' stat-card--link' : '');
    return $link
        ? '<a class="' . $cls . '" href="' . e($href) . '" aria-label="' . e($label) . ' — مشاهده جزئیات">' . $h . '</a>'
        : '<article class="' . $cls . '">' . $h . '</article>';
}


/** لوگوی یک حساب درگاه: تصویر آپلودشده، وگرنه نشان رنگی بانک/درگاه (لوگوی رسمی نیست؛ لوگوی واقعی را آپلود کنید). */
function gw_logo(array $acct, int $size = 44): string
{
    $url = \App\Services\MediaService::url((int) ($acct['company_id'] ?? 0), 'gwlogo', (int) $acct['id']);
    if ($url !== null) {
        return '<img class="gw-logo" src="' . e($url) . '" width="' . $size . '" height="' . $size . '" alt="" loading="lazy">';
    }
    $prov = \App\Services\Gateway\GatewayCatalog::providers()[$acct['provider'] ?? ''] ?? null;
    $bank = \App\Services\Gateway\GatewayCatalog::BANKS[$acct['bank'] ?? ''] ?? null;
    if ($bank && ($acct['bank'] ?? '') !== 'other') {
        return \App\Services\Gateway\GatewayCatalog::badge($bank[1], $bank[2], $size);
    }
    return \App\Services\Gateway\GatewayCatalog::badge($prov['color'] ?? '#546e7a', $prov['abbr'] ?? '؟', $size);
}


/** ادمین سایت (دارای مجوز site.manage) که وارد پنل شده است؟ */
function site_admin(): bool
{
    static $v = null;
    return $v ??= (\App\Core\Auth::check() && \App\Core\Auth::can('site.manage'));
}

/** دکمه‌ی «ویرایش» شناور برای ادمین روی هر بخش صفحه‌ی اصلی (برای بازدیدکننده‌ی عادی چیزی چاپ نمی‌شود). */
function sec_edit(string $id): string
{
    $l = \App\Services\SiteContent::EDIT_LINKS[$id] ?? null;
    if (!$l || !site_admin()) {
        return '';
    }
    return '<a class="sec-edit-btn" href="' . htmlspecialchars($l[0], ENT_QUOTES, 'UTF-8') . '" title="' . htmlspecialchars($l[1], ENT_QUOTES, 'UTF-8') . '">' . icon('edit', 15) . '<span>' . htmlspecialchars($l[1], ENT_QUOTES, 'UTF-8') . '</span></a>';
}

/** مخفی‌بودن بخش: برای بازدیدکننده hidden؛ برای ادمین کم‌رنگ با نشان. */
function sec_attr(array $copy, string $id): string
{
    $off = ($copy['sec_' . $id . '_off'] ?? '') === '1';
    return $off ? (site_admin() ? ' data-off="1"' : ' hidden') : '';
}

/** سرتیتر یک بخش از متن‌های قابل ویرایش (escape می‌شود). */
function section_head(array $copy, string $id, string $brand): string
{
    $s = \App\Services\SiteContent::section($copy, $id, $brand);
    $h = '<header class="section__head"><span class="eyebrow">' . htmlspecialchars($s['eyebrow'], ENT_QUOTES, 'UTF-8') . '</span><h2>' . htmlspecialchars($s['title'], ENT_QUOTES, 'UTF-8') . '</h2>';
    if ($s['lead'] !== '') {
        $h .= '<p>' . htmlspecialchars($s['lead'], ENT_QUOTES, 'UTF-8') . '</p>';
    }
    return $h . '</header>';
}
