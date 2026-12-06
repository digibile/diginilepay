<section class="card">
    <div class="card__head"><h2>کارهای پس‌زمینه</h2></div>
    <p class="hint">این کارها با Cron هاست اجرا می‌شوند، نه از داخل مرورگر. سامانه زمان آخرین اجرای هر کار را ثبت نمی‌کند؛ فقط وجود اسکریپت، دستور پیشنهادی و وضعیت صف نمایش داده می‌شود. دستورها را در بخش «Cron Jobs» cPanel وارد کنید.</p>
    <div class="table-wrap"><table class="table table--stack">
        <thead><tr><th>کار</th><th>زمان‌بندی پیشنهادی</th><th>دستور (Cron)</th><th>اسکریپت</th></tr></thead>
        <tbody>
        <?php foreach ($jobs as [$file, $title, $when, $cron, $exists]): ?>
            <tr><td><?= e($title) ?></td><td><?= e($when) ?></td><td class="ltr"><code><?= e($cron . ' php ' . $base . '/bin/' . $file) ?></code></td><td><?= $exists ? badge('موجود', 'ok') : badge('یافت نشد', 'bad') ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<section class="card">
    <div class="card__head"><h2>وضعیت صف‌ها</h2></div>
    <table class="table"><tbody>
        <?php foreach ($queue as [$l, $n]): ?><tr><th><?= e($l) ?></th><td><?= $n === null ? '—' : num($n) ?></td></tr><?php endforeach; ?>
        <tr><th>آخرین فایل پشتیبان</th><td><?= $newest ? e(jdate(date('Y-m-d H:i:s', $newest), true)) : 'هنوز پشتیبانی ساخته نشده' ?></td></tr>
    </tbody></table>
</section>
