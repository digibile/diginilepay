<section class="login-card portal-card">
    <div class="login-card__brand">
        <span class="portal-card__badge"><?= icon('lock', 26) ?></span>
        <h1>بازیابی رمز عبور</h1>
        <p>شماره‌ی موبایل ثبت‌شده را وارد کنید؛ کد بازیابی پیامک می‌شود.</p>
    </div>
<?php if (!$enabled): ?>
    <div class="notice notice--error">ارسال پیامک فعلاً فعال نیست؛ لطفاً با پشتیبانی تماس بگیرید.</div>
<?php else: ?>
    <form method="post" action="/portal/forgot" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field">
            <label for="mobile">شماره‌ی موبایل</label>
            <div class="portal-field">
                <span class="portal-field__icon"><?= icon('phone', 20) ?></span>
                <input class="input input--ltr portal-field__input" id="mobile" name="mobile" type="tel" inputmode="numeric" maxlength="11" placeholder="09123456789" required autofocus>
            </div>
        </div>
        <?php \App\Core\View::partial('captcha', ['scope' => 'portal']); ?>
        <button class="btn btn--primary btn--block" type="submit">ارسال کد بازیابی</button>
    </form>
<?php endif; ?>
    <a class="btn btn--ghost btn--block login-card__back" href="/portal/login"><?= icon('arrow-right', 18) ?><span>بازگشت به ورود</span></a>
</section>
