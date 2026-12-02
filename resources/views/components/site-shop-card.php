<?php /** @var array $s ردیف فروشگاه */ ?>
<article class="scard">
    <span class="scard__avatar"><?= e(mb_substr($s['name'], 0, 1)) ?></span>
    <div class="scard__body">
        <h3><a href="/shop/<?= (int) $s['id'] ?>"><?= e($s['name']) ?></a></h3>
        <p class="scard__meta"><span class="tag"><?= e(\App\Services\SiteService::kindLabel((string) ($s['kind'] ?? 'online'))) ?></span><?php if (!empty($s['city'])): ?><span><?= icon('pin', 14) ?><?= e($s['city']) ?></span><?php endif; ?><span><?= fa((string) (int) ($s['products'] ?? 0)) ?> کالا</span></p>
        <?php if (!empty($s['description'])): ?><p class="scard__desc"><?= e(mb_substr($s['description'], 0, 110)) ?></p><?php endif; ?>
    </div>
</article>
