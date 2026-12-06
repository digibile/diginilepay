<?php
$tones = ['ok' => ['سالم', 'ok'], 'warn' => ['نیازمند بررسی', 'warn'], 'bad' => ['خطا', 'bad']];
$uptimeLabel = '—';
if (is_int($uptime)) {
    $days = intdiv($uptime, 86400);
    $hours = intdiv($uptime % 86400, 3600);
    $minutes = intdiv($uptime % 3600, 60);
    $uptimeLabel = ($days ? fa($days) . ' روز و ' : '') . fa($hours) . ' ساعت و ' . fa($minutes) . ' دقیقه';
}
?>
<section class="card">
    <div class="card__head"><h2>سلامت سرور و عملیات</h2><a class="btn btn--ghost btn--sm" href="/m/command">بازگشت به مرکز فرمان</a></div>
    <p class="hint">این صفحه فقط وضعیت قابل مشاهده از داخل PHP و پایگاه داده را بررسی می‌کند؛ برای جلوگیری از نمایش اطلاعات محرمانه، کلیدها و رمزها هرگز در خروجی نشان داده نمی‌شوند.</p>
    <div class="dp-kpis">
        <div class="dp-kpi"><span class="dp-kpi__n ltr"><?= e($php) ?></span><span class="dp-kpi__l">نسخه PHP</span></div>
        <div class="dp-kpi"><span class="dp-kpi__n"><?= $disk['percent'] === null ? '—' : fa($disk['percent']) . '٪' ?></span><span class="dp-kpi__l">مصرف دیسک</span></div>
        <div class="dp-kpi"><span class="dp-kpi__n"><?= $pending === null ? '—' : num($pending) ?></span><span class="dp-kpi__l">پیام‌های در صف</span></div>
        <div class="dp-kpi"><span class="dp-kpi__n"><?= $failedSms === null ? '—' : num($failedSms) ?></span><span class="dp-kpi__l">پیامک ناموفق ۲۴ ساعت</span></div>
    </div>
    <table class="table"><tbody>
        <tr><th>محدودیت حافظه PHP</th><td class="ltr"><?= e($memory) ?></td><th>حافظه مصرف‌شده در این درخواست</th><td><?= e(number_format($memoryUsed / 1048576, 1)) ?> مگابایت</td></tr>
        <tr><th>میانگین بار سیستم</th><td class="ltr"><?= is_array($load) ? e(implode(' / ', array_map(static fn ($v) => number_format((float) $v, 2), $load))) : 'در دسترس نیست' ?></td><th>مدت روشن‌بودن سیستم</th><td><?= e($uptimeLabel) ?></td></tr>
        <tr><th>حافظه RAM سیستم</th><td><?= $systemMemory['used'] === null ? 'در دسترس نیست' : e(number_format($systemMemory['used'] / 1048576, 1)) . ' / ' . e(number_format($systemMemory['total'] / 1048576, 1)) . ' مگابایت (' . e(fa($systemMemory['percent'])) . '٪)' ?></td><th>حافظه آزاد سیستم</th><td><?= $systemMemory['available'] === null ? 'در دسترس نیست' : e(number_format($systemMemory['available'] / 1048576, 1)) . ' مگابایت' ?></td></tr>
        <tr><th>آخرین پشتیبان دیتابیس</th><td><?= $latestDb ? e(date('Y-m-d H:i:s', $latestDb)) : 'ثبت نشده' ?></td><th>آخرین پشتیبان کامل</th><td><?= $latestFull ? e(date('Y-m-d H:i:s', $latestFull)) : 'ثبت نشده' ?></td></tr>
    </tbody></table>
</section>
<section class="card">
    <div class="card__head"><h2>کنترل‌های سلامت</h2><span class="hint"><?= fa(count($checks)) ?> بررسی</span></div>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>بخش</th><th>وضعیت</th><th>جزئیات</th></tr></thead><tbody>
        <?php foreach ($checks as $check): $tone = $tones[$check['status']] ?? $tones['warn']; ?>
            <tr><td><?= e($check['name']) ?></td><td><?= badge($tone[0], $tone[1]) ?></td><td><?= e($check['detail']) ?></td></tr>
        <?php endforeach; ?>
    </tbody></table></div>
</section>
<section class="card">
    <div class="card__head"><h2>دسترسی سریع</h2></div>
    <div class="dp-links">
        <a class="btn btn--ghost btn--sm" href="/m/backups">پشتیبان‌گیری</a>
        <a class="btn btn--ghost btn--sm" href="/m/jobs">کارهای پس‌زمینه</a>
        <a class="btn btn--ghost btn--sm" href="/go-live">چک‌لیست راه‌اندازی</a>
        <a class="btn btn--ghost btn--sm" href="/updates">مرکز به‌روزرسانی</a>
    </div>
</section>
