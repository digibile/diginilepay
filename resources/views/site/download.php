<?php /** @var string $brand */ ?>
<div class="container page page--narrow">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => [['خانه', '/'], ['دریافت اپلیکیشن', null]]]); ?>
    <header class="page__head"><h1>پنل مشتریان روی موبایل</h1><p>اپلیکیشن بومی <?= e($brand) ?> هنوز منتشر نشده است؛ تا آن زمان پنل مشتریان کاملاً واکنش‌گرا است و مستقیم از مرورگر گوشی کار می‌کند.</p></header>
    <ul class="check-list card">
        <?php foreach (['ورود با شماره موبایل و کد یکبارمصرف', 'مشاهدهٔ اعتبار، موجودی کیف پول و تسهیلات', 'قسط بعدی، سررسیدها و پرداخت آنلاین', 'دریافت اعلان پیامکی یادآوری قسط'] as $t): ?><li><?= icon('check', 18) ?><span><?= e($t) ?></span></li><?php endforeach; ?>
    </ul>
    <section class="section-tight"><h2>افزودن به صفحهٔ اصلی گوشی</h2>
        <ol class="help-steps">
            <li>صفحهٔ <a href="/portal">ورود مشتریان</a> را در مرورگر گوشی باز کنید.</li>
            <li>در منوی مرورگر گزینهٔ «افزودن به صفحهٔ اصلی» (Add to Home screen) را بزنید.</li>
            <li>از این پس مثل یک برنامه از صفحهٔ اصلی گوشی باز می‌شود.</li>
        </ol></section>
    <p><a class="btn btn--primary" href="/portal"><?= icon('user', 18) ?>ورود به پنل مشتریان</a> <a class="btn btn--ghost" href="/help-center">مرکز راهنما</a></p>
</div>
