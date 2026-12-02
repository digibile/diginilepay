<?php /** @var list<array> $rows @var array $pg @var string $q @var string $city @var string $kind @var list<string> $cities */
$crumbs = [['خانه', '/'], ['فروشگاه‌ها', null]]; ?>
<div class="container page">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => $crumbs]); ?>
    <header class="page__head"><h1>فروشگاه‌های طرف قرارداد</h1><p>از میان فروشگاه‌های فعال انتخاب کنید و خرید اقساطی را شروع کنید.</p></header>
    <form class="filters card" method="get" action="/shops">
        <div class="field"><label for="f_q">نام فروشگاه</label><input class="input" id="f_q" name="q" value="<?= e($q) ?>" maxlength="80"></div>
        <div class="field"><label for="f_city">شهر</label><select class="input" id="f_city" name="city"><option value="">همه‌ی شهرها</option><?php foreach ($cities as $c): ?><option<?= $c === $city ? ' selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="f_kind">نوع</label><select class="input" id="f_kind" name="kind"><option value="">همه</option><option value="online"<?= $kind === 'online' ? ' selected' : '' ?>>آنلاین</option><option value="instore"<?= $kind === 'instore' ? ' selected' : '' ?>>حضوری</option></select></div>
        <div class="filters__actions"><button class="btn btn--primary" type="submit">اعمال فیلتر</button><?php if ($q !== '' || $city !== '' || $kind !== ''): ?><a class="btn btn--ghost" href="/shops">پاک‌کردن</a><?php endif; ?></div>
    </form>
    <?php if (!$rows): ?><p class="empty">فروشگاهی با این مشخصات پیدا نشد.</p><?php else: ?>
    <div class="grid grid--shops"><?php foreach ($rows as $s): \App\Core\View::partial('site-shop-card', ['s' => $s]); endforeach; ?></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); endif; ?>
</div>
