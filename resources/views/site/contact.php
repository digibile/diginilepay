<?php /** @var array $contact */ ?>
<div class="container page">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => [['خانه', '/'], ['تماس با ما', null]]]); ?>
    <header class="page__head"><h1>تماس با ما</h1><p>پیام خود را بنویسید؛ کارشناسان پشتیبانی پاسخ می‌دهند.</p></header>
    <div class="apply">
        <div class="apply__intro">
            <?php if (empty($contact['phone']) && empty($contact['email']) && empty($contact['address'])): ?><p class="hint">اطلاعات تماس هنوز در بخش «تنظیمات سایت» ثبت نشده است؛ از فرم استفاده کنید.</p><?php endif; ?>
            <ul class="contact-list">
                <?php if (!empty($contact['phone'])): ?><li><?= icon('phone', 18) ?><bdi><?= e($contact['phone']) ?></bdi></li><?php endif; ?>
                <?php if (!empty($contact['email'])): ?><li><?= icon('mail', 18) ?><bdi><?= e($contact['email']) ?></bdi></li><?php endif; ?>
                <?php if (!empty($contact['address'])): ?><li><?= icon('pin', 18) ?><span><?= e($contact['address']) ?></span></li><?php endif; ?>
            </ul>
        </div>
        <form class="card form apply__form" method="post" action="/contact-us">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field"><label for="c_name">نام و نام خانوادگی</label><input class="input" id="c_name" name="full_name" maxlength="150" required value="<?= e(old('full_name')) ?>"></div>
                <div class="field"><label for="c_mobile">شماره موبایل</label><input class="input input--ltr" id="c_mobile" name="mobile" inputmode="numeric" maxlength="11" required placeholder="09121234567" value="<?= e(old('mobile')) ?>"></div>
                <div class="field field--wide"><label for="c_msg">پیام</label><textarea class="input" id="c_msg" name="message" rows="4" maxlength="450" required><?= e(old('message')) ?></textarea></div>
            </div>
            <div class="hp" aria-hidden="true"><label for="c_web">وب‌سایت</label><input id="c_web" name="website" tabindex="-1" autocomplete="off"></div>
            <?php \App\Core\View::partial('captcha', ['scope' => 'contact']); ?>
            <button class="btn btn--primary btn--lg" type="submit">ارسال پیام</button>
        </form>
    </div>
</div>
