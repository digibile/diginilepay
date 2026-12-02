<?php /** @var array $pr  ردیف محصول از SiteService::decorate */ ?>
<article class="pcard">
    <a class="pcard__media" href="/product/<?= (int) $pr['id'] ?>" tabindex="-1" aria-hidden="true">
        <?php if (!empty($pr['image'])): ?><img src="<?= e($pr['image']) ?>" alt="" width="240" height="240" loading="lazy"><?php else: ?><span class="pcard__ph"><?= icon('box', 40) ?></span><?php endif; ?>
    </a>
    <div class="pcard__body">
        <h3 class="pcard__title"><a href="/product/<?= (int) $pr['id'] ?>"><?= e($pr['name']) ?></a></h3>
        <small class="pcard__seller"><?= e($pr['merchant']) ?></small>
        <div class="pcard__price"><?= money((int) $pr['price']) ?></div>
        <?php if (!empty($pr['plan'])): ?><span class="pcard__monthly">قسط از <strong><?= money((int) $pr['monthly']) ?></strong> · <?= fa((string) $pr['plan']['months']) ?> ماهه</span><?php endif; ?>
        <?php if (isset($pr['stock']) && (int) $pr['stock'] <= 0): ?><span class="badge badge--bad">ناموجود</span><?php endif; ?>
    </div>
</article>
