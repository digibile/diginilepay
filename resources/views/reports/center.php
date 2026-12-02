<section class="rc-intro">
    <p class="hint">گزارش‌های تفصیلی با بازه‌ی تاریخ شمسی و خروجی CSV / Excel. برای نمودارها و سن مطالبات به <a href="/reports">داشبورد گزارش‌ها</a> بروید.</p>
</section>
<div class="rc-grid">
    <?php $n = 0; foreach ($defs as $k => $d): $n++; ?>
        <a class="rc-card" href="/report-center/<?= e($k) ?>">
            <span class="rc-card__no"><?= fa($n) ?></span>
            <span class="rc-card__ico"><?= icon($d['icon'], 22) ?></span>
            <span class="rc-card__title"><?= e($d['title']) ?></span>
            <?php if (!empty($d['hint'])): ?><small class="rc-card__hint"><?= e($d['hint']) ?></small><?php endif; ?>
        </a>
    <?php endforeach; ?>
</div>
