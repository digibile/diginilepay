<?php /** @var array $pr @var list<array> $quotes @var int $down @var string $rawDown @var ?string $downError @var bool $available @var list<array> $related @var list<array> $crumbs @var list<array> $plans */ ?>
<div class="container page">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => $crumbs]); ?>
    <div class="pdp">
        <div class="pdp__gallery card"><?php if ($pr['image']): ?><img src="<?= e($pr['image']) ?>" alt="<?= e($pr['name']) ?>" width="520" height="520"><?php else: ?><span class="pcard__ph"><?= icon('box', 72) ?></span><?php endif; ?></div>
        <div class="pdp__info">
            <h1><?= e($pr['name']) ?></h1>
            <?php if (\App\Core\Auth::can('products.manage')): ?><a class="btn btn--ghost btn--sm" href="/products/<?= (int) $pr['id'] ?>/edit"><?= icon('edit', 16) ?><span>ویرایش</span></a><?php endif; ?>
            <p class="pdp__meta"><?php if ($pr['category']): ?><a class="tag" href="/catalog?cat=<?= (int) $pr['category_id'] ?>"><?= e($pr['category']) ?></a><?php endif; ?><?php if ($pr['sku']): ?><span>کد کالا: <bdi><?= e($pr['sku']) ?></bdi></span><?php endif; ?></p>
            <div class="pdp__price"><?= (int) $pr['price'] > 0 ? money((int) $pr['price']) : 'قیمت نامشخص' ?></div>
            <p class="pdp__seller"><?= icon('store', 16) ?> فروشنده: <a href="/shop/<?= (int) $pr['merchant_id'] ?>"><?= e($pr['merchant']) ?></a><?= $pr['city'] ? ' — ' . e($pr['city']) : '' ?></p>
            <?php if (!$available): ?>
                <div class="notice notice--error" role="status">این کالا در حال حاضر قابل خرید نیست<?= (int) $pr['stock'] <= 0 ? ' (ناموجود)' : '' ?>.</div>
            <?php else: ?>
                <p class="pdp__stock"><?= (int) $pr['stock'] <= 5 ? 'فقط ' . fa((string) (int) $pr['stock']) . ' عدد باقی مانده' : 'موجود' ?></p>
            <?php endif; ?>
        </div>
        <?php if ($available): ?>
        <aside class="pdp__credit card" aria-labelledby="creditH">
            <h2 id="creditH">خرید اقساطی</h2>
            <form class="form pdp__down" method="get" action="/product/<?= (int) $pr['id'] ?>#creditH">
                <div class="field"><label for="down">پیش‌پرداخت (ریال) <small>اختیاری</small></label>
                    <input class="input input--ltr" id="down" name="down" inputmode="numeric" data-money value="<?= $down ? e(number_format($down)) : '' ?>" placeholder="0"></div>
                <button class="btn btn--secondary" type="submit">محاسبه</button>
            </form>
            <?php if ($downError): ?><p class="quote__error"><?= e($downError) ?></p><?php endif; ?>
            <?php if (!$quotes): ?>
                <p class="empty">برای این مبلغ طرح واجد شرایطی وجود ندارد<?= $down ? '؛ پیش‌پرداخت را تغییر دهید.' : '.' ?></p>
            <?php else: ?>
            <ul class="plan-opts">
                <?php foreach ($quotes as $o): $q = $o['quote']; ?>
                <li class="plan-opt"><div><strong><?= e($q['plan']) ?></strong><small><?= $q['months'] ?> قسط · مجموع پرداختی <?= e($q['total']) ?></small></div>
                    <span class="plan-opt__monthly"><?= e($q['monthly']) ?><small>در ماه</small></span></li>
                <?php endforeach; ?>
            </ul>
            <p class="hint">مبلغ تأمین مالی: <?= e($quotes[0]['quote']['financed']) ?>. محاسبه توسط سرور انجام می‌شود و اعتبار آن تا 15 دقیقه است؛ شرایط نهایی در قرارداد درج می‌شود.</p>
            <a class="btn btn--primary btn--block" href="/#apply" data-prefill-amount="<?= (int) $pr['price'] - $down ?>">ثبت درخواست اعتبار<?= icon('arrow-left', 18) ?></a>
            <?php endif; ?>
        </aside>
        <?php endif; ?>
    </div>
    <?php if ($related): ?><section class="section-tight"><h2>کالاهای مرتبط</h2><div class="grid grid--products"><?php foreach ($related as $r): \App\Core\View::partial('site-product-card', ['pr' => $r]); endforeach; ?></div></section><?php endif; ?>
</div>
