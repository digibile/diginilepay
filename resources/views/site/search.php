<?php /** @var string $q @var array $res */ ?>
<div class="container page">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => [['خانه', '/'], ['نتایج جست‌وجو', null]]]); ?>
    <header class="page__head"><h1>نتایج جست‌وجو<?= $q !== '' ? ' برای «' . e($q) . '»' : '' ?></h1></header>
    <?php if ($q === ''): ?><p class="empty">عبارتی برای جست‌وجو وارد کنید.</p>
    <?php elseif (!$res['products'] && !$res['shops']): ?>
        <div class="empty-state card"><?= icon('search', 32) ?><h2>نتیجه‌ای پیدا نشد</h2><p>عبارت دیگری را امتحان کنید یا دسته‌ها را مرور کنید.</p><a class="btn btn--secondary" href="/catalog">مشاهده‌ی همه‌ی محصولات</a></div>
    <?php else: ?>
        <?php if ($res['shops']): ?><section class="section-tight"><h2>فروشگاه‌ها</h2><div class="grid grid--shops"><?php foreach ($res['shops'] as $s): \App\Core\View::partial('site-shop-card', ['s' => $s]); endforeach; ?></div></section><?php endif; ?>
        <?php if ($res['products']): ?><section class="section-tight"><div class="section__row"><h2>محصولات</h2><?php if ($res['total'] > count($res['products'])): ?><a href="/catalog?q=<?= e(rawurlencode($q)) ?>">مشاهده‌ی همه (<?= fa((string) $res['total']) ?>)</a><?php endif; ?></div>
            <div class="grid grid--products"><?php foreach ($res['products'] as $pr): \App\Core\View::partial('site-product-card', ['pr' => $pr]); endforeach; ?></div></section><?php endif; ?>
    <?php endif; ?>
</div>
