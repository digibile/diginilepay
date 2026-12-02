<?php /** @var array $sv @var string $slug @var list<array> $plans */
$minRate = $plans ? min(array_map(static fn ($p) => (float) $p['annual_rate_percent'], $plans)) : null; ?>
<div class="container page page--narrow">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => [['خانه', '/'], ['خدمات', null], [$sv['title'], null]]]); ?>
    <header class="page__head"><span class="feature__icon"><?= icon($sv['icon'], 24) ?></span><h1><?= e($sv['title']) ?></h1><p><?= e($sv['lead']) ?></p></header>
    <ul class="check-list card"><?php foreach ($sv['points'] as $pt): ?><li><?= icon('check', 18) ?><span><?= e($pt) ?></span></li><?php endforeach; ?></ul>
    <?php if ($plans && in_array($slug, ['loan', 'installment'], true)): ?>
    <section class="section-tight"><h2>طرح‌های فعال</h2>
        <ul class="plan-opts"><?php foreach ($plans as $p): ?><li class="plan-opt"><div><strong><?= e($p['name']) ?></strong><small><?= fa((string) $p['months']) ?> ماهه · نرخ سالانه <?= fa((string) (float) $p['annual_rate_percent']) ?>٪ · از <?= money((int) $p['min_amount']) ?> تا <?= money((int) $p['max_amount']) ?></small></div><a class="btn btn--secondary btn--sm" href="/?plan=<?= (int) $p['id'] ?>&amp;amount=<?= (int) $p['min_amount'] ?>#calc">محاسبه</a></li><?php endforeach; ?></ul></section>
    <?php endif; ?>
    <p><a class="btn btn--primary btn--lg" href="<?= e($sv['cta'][0]) ?>"><?= e($sv['cta'][1]) ?><?= icon('arrow-left', 18) ?></a></p>
</div>
