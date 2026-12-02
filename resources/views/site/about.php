<?php /** @var array $stats @var string $brand */ ?>
<div class="container page page--narrow">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => [['خانه', '/'], ['درباره ما', null]]]); ?>
    <header class="page__head"><h1>درباره‌ی <?= e($brand) ?></h1><p><?= e($contact['footer_note']) ?></p></header>
    <div class="stat-grid"><?= stat_card(['label' => 'فروشگاه فعال', 'value' => fa((string) $stats['merchants']), 'icon' => 'store', 'tone' => 'c1', 'href' => '/shops']) ?>
        <?= stat_card(['label' => 'کالای موجود', 'value' => fa((string) $stats['products']), 'icon' => 'box', 'tone' => 'c5', 'href' => '/catalog']) ?>
        <?= stat_card(['label' => 'طرح اعتباری فعال', 'value' => fa((string) $stats['plans']), 'icon' => 'scale', 'tone' => 'c3', 'href' => '/#plans']) ?></div>
    <section class="section-tight"><h2>ارزش‌های ما</h2>
        <ul class="check-list card"><?php foreach (['شفافیت: نرخ، کارمزد و جدول اقساط پیش از ثبت درخواست دیده می‌شود.', 'امنیت: دسترسی نقش‌محور، تأیید دومرحله‌ای و ثبت کامل رویدادها.', 'دقت: حسابداری دوطرفه و تسویه‌ی منظم با فروشندگان.', 'پاسخ‌گویی: پیگیری درخواست‌ها توسط کارشناسان.'] as $t): ?><li><?= icon('check', 18) ?><span><?= e($t) ?></span></li><?php endforeach; ?></ul></section>
    <p><a class="btn btn--primary" href="/contact-us">تماس با ما</a> <a class="btn btn--ghost" href="/merchant-register">ثبت پذیرنده</a></p>
</div>
