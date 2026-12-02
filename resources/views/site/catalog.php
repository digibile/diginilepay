<?php /** @var list<array> $rows @var array $pg @var array $f @var list<array> $cats @var ?string $catName @var list<array> $merchantsAll */
$crumbs = array_values(array_filter([['خانه', '/'], ['محصولات', $catName ? '/catalog' : null], $catName ? [$catName, null] : null]));
if (!$catName) { $crumbs = [['خانه', '/'], ['محصولات', null]]; }
$hasFilter = $f['q'] !== '' || $f['min'] || $f['max'] || $f['merchant'] || $f['cat'] || $f['sort'] !== 'new' || !$f['stock']; ?>
<div class="container page">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => $crumbs]); ?>
    <header class="page__head"><h1><?= e($catName ?? 'همه‌ی محصولات') ?></h1><p><?= fa((string) $pg['total']) ?> کالا — قسط ماهانه‌ی هر کالا با طرح مناسب نمایش داده می‌شود.</p></header>
    <div class="plp">
        <details class="plp__filters card" open data-filters data-active="<?= $hasFilter ? '1' : '0' ?>">
            <summary>فیلتر و مرتب‌سازی<?php if ($hasFilter): ?> <span class="tag">فعال</span><?php endif; ?></summary>
            <form class="form" method="get" action="/catalog">
                <div class="field"><label for="p_q">جست‌وجو</label><input class="input" id="p_q" name="q" value="<?= e($f['q']) ?>" maxlength="80"></div>
                <div class="field"><label for="p_cat">دسته‌بندی</label><select class="input" id="p_cat" name="cat"><option value="">همه</option><?php foreach ($cats as $c): ?><option value="<?= (int) $c['id'] ?>"<?= (int) $c['id'] === $f['cat'] ? ' selected' : '' ?>><?= e($c['name']) ?> (<?= fa((string) $c['products']) ?>)</option><?php endforeach; ?></select></div>
                <div class="field"><label for="p_m">فروشنده</label><select class="input" id="p_m" name="merchant"><option value="">همه</option><?php foreach ($merchantsAll as $m): ?><option value="<?= (int) $m['id'] ?>"<?= (int) $m['id'] === $f['merchant'] ? ' selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?></select></div>
                <div class="field"><label for="p_min">حداقل قیمت (ریال)</label><input class="input input--ltr" id="p_min" name="min" inputmode="numeric" data-money value="<?= $f['min'] ? e(number_format($f['min'])) : '' ?>"></div>
                <div class="field"><label for="p_max">حداکثر قیمت (ریال)</label><input class="input input--ltr" id="p_max" name="max" inputmode="numeric" data-money value="<?= $f['max'] ? e(number_format($f['max'])) : '' ?>"></div>
                <div class="field"><label for="p_sort">مرتب‌سازی</label><select class="input" id="p_sort" name="sort"><?php foreach (['new' => 'جدیدترین', 'price_asc' => 'ارزان‌ترین', 'price_desc' => 'گران‌ترین'] as $k => $l): ?><option value="<?= $k ?>"<?= $f['sort'] === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
                <label class="check"><input type="checkbox" name="stock" value="1"<?= $f['stock'] ? ' checked' : '' ?>> فقط کالاهای موجود</label>
                <input type="hidden" name="stock_sent" value="1">
                <div class="filters__actions"><button class="btn btn--primary" type="submit">اعمال</button><a class="btn btn--ghost" href="/catalog">پاک‌کردن همه</a></div>
            </form>
        </details>
        <div class="plp__main">
            <?php if (!$rows): ?>
                <div class="empty-state card"><?= icon('search', 32) ?><h2>کالایی پیدا نشد</h2><p>فیلترها را کم کنید یا عبارت دیگری جست‌وجو کنید.</p><a class="btn btn--secondary" href="/catalog">پاک‌کردن فیلترها</a></div>
            <?php else: ?>
                <div class="grid grid--products"><?php foreach ($rows as $pr): \App\Core\View::partial('site-product-card', ['pr' => $pr]); endforeach; ?></div>
                <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
            <?php endif; ?>
        </div>
    </div>
</div>
