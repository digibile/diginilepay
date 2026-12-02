<?php
/** @var array $pg */
if ($pg['pages'] <= 1) {
    return;
}
$query = $_GET;
unset($query['page']);
$base = '?' . ($query ? http_build_query($query) . '&' : '');
$cur = (int) $pg['page'];
$last = (int) $pg['pages'];
$per = (int) ($pg['per'] ?? $pg['per_page'] ?? 0);
$from = $per > 0 ? ($cur - 1) * $per + 1 : 0;
$to = $per > 0 ? min((int) $pg['total'], $cur * $per) : 0;
// پنجره‌ی شماره‌ها: اول، آخر و دو صفحه‌ی اطراف صفحه‌ی جاری
$nums = [];
for ($i = 1; $i <= $last; $i++) {
    if ($i === 1 || $i === $last || abs($i - $cur) <= 1 || ($cur <= 3 && $i <= 4) || ($cur >= $last - 2 && $i >= $last - 3)) {
        $nums[] = $i;
    }
}
?>
<nav class="pagination" aria-label="صفحه‌بندی">
    <span class="pagination__info"><?php if ($per > 0): ?><b><?= fa($from) ?>–<?= fa($to) ?></b> از <b><?= fa($pg['total']) ?></b> مورد · <?php endif; ?>صفحه <?= fa($cur) ?> از <?= fa($last) ?><?php if ($per <= 0): ?> (<?= fa($pg['total']) ?> مورد)<?php endif; ?></span>
    <div class="pagination__list">
        <?php if ($cur > 1): ?>
            <a class="pagination__link pagination__link--nav" href="<?= e($base . 'page=' . ($cur - 1)) ?>" rel="prev"><?= icon('arrow-right', 14) ?><span>قبلی</span></a>
        <?php endif; ?>
        <?php $prev = 0; foreach ($nums as $n): ?>
            <?php if ($prev && $n - $prev > 1): ?><span class="pagination__gap" aria-hidden="true">…</span><?php endif; ?>
            <a class="pagination__link pagination__num<?= $n === $cur ? ' is-current' : '' ?>" href="<?= e($base . 'page=' . $n) ?>"<?= $n === $cur ? ' aria-current="page"' : '' ?>><?= fa($n) ?></a>
        <?php $prev = $n; endforeach; ?>
        <?php if ($cur < $last): ?>
            <a class="pagination__link pagination__link--nav" href="<?= e($base . 'page=' . ($cur + 1)) ?>" rel="next"><span>بعدی</span><?= icon('arrow-left', 14) ?></a>
        <?php endif; ?>
    </div>
</nav>
