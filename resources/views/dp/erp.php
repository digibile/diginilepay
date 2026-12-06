<section class="card">
    <div class="card__head"><h2>ماژول‌های عملیات سازمانی</h2></div>
    <div class="dp-cards">
    <?php foreach ($items as [$u, $t, $sub, $n]): ?>
        <a class="dp-card" href="<?= e($u) ?>"><strong><?= e($t) ?></strong><span class="hint"><?= e($sub) ?></span><?php if ($n !== null): ?><span class="badge badge--info"><?= num($n) ?> مورد</span><?php endif; ?></a>
    <?php endforeach; ?>
    </div>
</section>
