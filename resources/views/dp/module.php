<section class="card">
    <div class="card__head"><h2><?= e($mod['title']) ?></h2></div>
    <p><?= e($mod['sub']) ?></p>
    <p class="import-msg import-msg--warn">این بخش از منوی دیجی‌پی است و ماژول عملیاتی آن هنوز در این سامانه ساخته نشده؛ داده‌ای در آن ثبت نمی‌شود. پس از دریافت دیتابیس دیجی‌پی، این بخش به همان داده‌ها وصل می‌شود.</p>
    <?php if ($links || $exchange): ?>
    <h3>بخش‌های مرتبط که هم‌اکنون کار می‌کنند</h3>
    <div class="dp-links">
        <?php foreach ($links as [$url, $label]): ?><a class="btn btn--ghost btn--sm" data-keep-label href="<?= e($url) ?>"><span><?= e($label) ?></span></a><?php endforeach; ?>
        <?php if ($exchange): ?><a class="btn btn--ghost btn--sm" data-keep-label href="/exchange"><?= icon('upload', 16) ?><span>ورودی/خروجی Excel</span></a><?php endif; ?>
    </div>
    <?php endif; ?>
</section>
