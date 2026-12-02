<?php /** @var array $shop @var list<array> $products @var int $total */
$crumbs = [['خانه', '/'], ['فروشگاه‌ها', '/shops'], [$shop['name'], null]]; ?>
<div class="container page">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => $crumbs]); ?>
    <header class="shop-head card">
        <span class="scard__avatar scard__avatar--lg"><?= e(mb_substr($shop['name'], 0, 1)) ?></span>
        <div>
            <h1><?= e($shop['name']) ?></h1>
            <?php if (\App\Core\Auth::can('merchants.manage')): ?><a class="btn btn--ghost btn--sm" href="/merchants/<?= (int) $shop['id'] ?>/edit"><?= icon('edit', 16) ?><span>ویرایش</span></a><?php endif; ?>
            <p class="scard__meta"><span class="tag"><?= e(\App\Services\SiteService::kindLabel((string) $shop['kind'])) ?></span><?php if ($shop['city']): ?><span><?= icon('pin', 14) ?><?= e($shop['city']) ?></span><?php endif; ?></p>
            <?php if ($shop['description']): ?><p><?= e($shop['description']) ?></p><?php endif; ?>
            <?php if ($shop['address'] && $shop['kind'] !== 'online'): ?><p class="shop-head__addr"><?= icon('pin', 16) ?><span><?= e($shop['address']) ?></span></p><?php endif; ?>
        </div>
    </header>
    <section class="section-tight"><div class="section__row"><h2>کالاهای این فروشگاه</h2><?php if ($total > 12): ?><a href="/catalog?merchant=<?= (int) $shop['id'] ?>">مشاهده‌ی همه (<?= fa((string) $total) ?>)</a><?php endif; ?></div>
    <?php if (!$products): ?><p class="empty">فعلاً کالای موجودی ثبت نشده است.</p><?php else: ?>
    <div class="grid grid--products"><?php foreach ($products as $pr): \App\Core\View::partial('site-product-card', ['pr' => $pr]); endforeach; ?></div><?php endif; ?></section>
</div>
