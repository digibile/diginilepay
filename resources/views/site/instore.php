<?php /** @var list<array> $rows @var list<array> $plans */ ?>
<div class="container page">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => [['خانه', '/'], ['خرید حضوری', null]]]); ?>
    <header class="page__head"><h1>خرید اقساطی حضوری</h1><p>به فروشگاه‌های حضوری طرف قرارداد مراجعه کنید؛ همان شرایط و جدول اقساط خرید آنلاین برای شما اعمال می‌شود.</p></header>
    <ol class="steps steps--sm"><?php foreach ([['file-text', 'ثبت درخواست', 'پیش از مراجعه درخواست اعتبار را ثبت کنید.'], ['shield', 'تأیید اعتبار', 'پس از بررسی، سقف اعتبار شما اعلام می‌شود.'], ['store', 'خرید در فروشگاه', 'هنگام خرید، پذیرنده سفارش اقساطی ثبت می‌کند.'], ['calendar', 'پرداخت اقساط', 'اقساط در سررسید از پورتال یا کیف پول پرداخت می‌شود.']] as $i => [$ic, $t, $d]): ?>
        <li class="step"><span class="step__num"><?= fa((string) ($i + 1)) ?></span><span class="step__icon"><?= icon($ic, 22) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li><?php endforeach; ?></ol>
    <section class="section-tight"><h2>فروشگاه‌های حضوری</h2>
    <?php if (!$rows): ?><p class="empty">هنوز فروشگاه حضوری با نشانی تأییدشده ثبت نشده است.</p>
    <?php else: ?><div class="grid grid--shops"><?php foreach ($rows as $s): ?>
        <article class="scard"><span class="scard__avatar"><?= e(mb_substr($s['name'], 0, 1)) ?></span><div class="scard__body"><h3><a href="/shop/<?= (int) $s['id'] ?>"><?= e($s['name']) ?></a></h3>
        <p class="scard__meta"><?php if ($s['city']): ?><span><?= icon('pin', 14) ?><?= e($s['city']) ?></span><?php endif; ?></p>
        <?php if ($s['address']): ?><p class="scard__desc"><?= e($s['address']) ?></p><?php endif; ?></div></article><?php endforeach; ?></div><?php endif; ?></section>
    <p><a class="btn btn--primary btn--lg" href="/#apply">ثبت درخواست اعتبار<?= icon('arrow-left', 18) ?></a></p>
</div>
