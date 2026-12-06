<section class="card">
    <div class="card__head">
        <h2>پشتیبان‌گیری</h2>
        <?php if ($canManage): ?><form method="post" action="/m/backups/run" class="inline-form"><?= csrf_field() ?><button class="btn btn--primary btn--sm" type="submit"><?= icon('save', 16) ?><span>ساخت پشتیبان اکنون</span></button></form><?php endif; ?>
    </div>
    <p class="hint">پشتیبان منطقی کل دیتابیس (ساختار و داده) به‌صورت فایل <span class="ltr">.sql.gz</span> در پوشه‌ی محافظت‌شده‌ی <span class="ltr">storage/backups</span> نگه‌داری می‌شود (۱۴ روز). بازیابی: <span class="ltr">gunzip &lt; فایل | mysql نام_دیتابیس</span>. پشتیبان فایل‌های آپلودشده و تنظیمات سرور را جدا بگیرید. فایل پشتیبان شامل داده‌ی حساس است؛ امن نگه دارید.</p>
    <?php if (!$files): ?><p class="empty">هنوز پشتیبانی ساخته نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>فایل</th><th>زمان</th><th>حجم</th><th>SHA-256</th><th></th></tr></thead><tbody>
    <?php foreach ($files as $f): ?>
        <tr><td class="ltr"><?= e($f['name']) ?></td><td><?= e(jdate(date('Y-m-d H:i:s', $f['time']), true)) ?></td><td><?= e(fa(number_format($f['size'] / 1024, 1))) ?> کیلوبایت</td><td class="ltr"><?= e($f['sha256'] !== '' ? substr($f['sha256'], 0, 16) . '…' : 'ثبت نشده') ?></td>
        <td class="table__actions"><?php if ($canManage): ?><a class="btn btn--secondary btn--sm" data-keep-label href="/m/backups/download?f=<?= e(rawurlencode($f['name'])) ?>"><?= icon('download', 16) ?><span>دانلود</span></a><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</section>
