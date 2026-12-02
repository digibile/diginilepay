<?php /** @var array $faq @var string $q @var string $brand */
$items = $q === '' ? $faq : array_values(array_filter($faq, static fn ($f) => mb_stripos($f[0] . ' ' . $f[1], $q) !== false));
$topics = [['calculator', 'محاسبهٔ قسط', '/#calc'], ['file-text', 'ثبت درخواست اعتبار', '/#apply'], ['user', 'پنل مشتریان', '/portal'], ['store', 'خرید از فروشگاه‌ها', '/shops'], ['phone', 'تماس با پشتیبانی', '/contact-us']];
?>
<div class="container page page--narrow">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => [['خانه', '/'], ['مرکز راهنما', null]]]); ?>
    <header class="page__head"><h1>مرکز راهنما</h1><p>پاسخ سؤال‌های رایج دربارهٔ خرید اقساطی در <?= e($brand) ?>؛ اگر پاسخ را نیافتید با ما تماس بگیرید.</p></header>
    <form class="help-search" role="search" method="get" action="/help-center">
        <label class="sr-only" for="helpQ">جست‌وجو در راهنما</label>
        <input class="input" id="helpQ" type="search" name="q" maxlength="80" value="<?= e($q) ?>" placeholder="جست‌وجو در پرسش‌ها…">
        <button class="btn btn--primary" type="submit">جست‌وجو</button>
        <?php if ($q !== ''): ?><a class="btn btn--ghost" href="/help-center">پاک‌کردن</a><?php endif; ?>
    </form>
    <ul class="help-topics"><?php foreach ($topics as [$ic, $t, $h]): ?><li><a href="<?= e($h) ?>"><?= icon($ic === 'calculator' ? 'scale' : $ic, 20) ?><span><?= e($t) ?></span></a></li><?php endforeach; ?></ul>
    <?php if (!$items): ?>
        <p class="empty">پرسشی با «<?= e($q) ?>» پیدا نشد. <a href="/contact-us">از ما بپرسید</a>.</p>
    <?php else: ?>
        <div class="faq"><?php foreach ($items as [$qq, $a]): ?><details class="faq__item"><summary><?= e($qq) ?></summary><p><?= e($a) ?></p></details><?php endforeach; ?></div>
    <?php endif; ?>
    <p class="section__more"><a class="btn btn--primary" href="/contact-us">ارسال پیام به پشتیبانی</a></p>
</div>
