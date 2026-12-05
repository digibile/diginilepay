<?php /** @var array $checks @var array $n */
$tone = ['ok' => 'ok', 'warn' => 'warn', 'bad' => 'bad'];
$txt = ['ok' => 'آماده', 'warn' => 'توصیه می‌شود', 'bad' => 'لازم است'];
$groups = [];
foreach ($checks as $c) {
    $groups[$c['group']][] = $c;
}
?>
<section class="card">
    <div class="card__head"><h2>چک‌لیست راه‌اندازی</h2></div>
    <p class="muted">این صفحه فقط وضعیت را نشان می‌دهد و چیزی را تغییر نمی‌دهد. <?= badge(fa($n['ok']) . ' آماده', 'ok') ?> <?= badge(fa($n['warn']) . ' توصیه', 'warn') ?> <?= badge(fa($n['bad']) . ' لازم', 'bad') ?></p>
</section>
<?php foreach ($groups as $g => $items): ?>
<section class="card">
    <div class="card__head"><h3><?= e($g) ?></h3></div>
    <ul class="gl">
        <?php foreach ($items as $c): ?>
        <li class="gl__row gl__row--<?= e($c['state']) ?>">
            <span class="gl__dot" aria-hidden="true"></span>
            <div class="gl__main"><strong><?= e($c['label']) ?></strong><small class="muted"><?= e($c['note']) ?></small></div>
            <span class="gl__state"><?= badge($txt[$c['state']], $tone[$c['state']]) ?></span>
            <?php if ($c['link'] && $c['state'] !== 'ok'): ?><a class="btn btn--ghost btn--sm" href="<?= e($c['link']) ?>">رفع</a><?php endif; ?>
        </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endforeach; ?>
<?php \App\Core\View::partial('checklist-panel', ['lists' => $custom ?? [], 'canTick' => true]); ?>
