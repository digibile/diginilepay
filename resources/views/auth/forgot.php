<section class="login-card">
    <div class="login-card__brand">
        <?= icon('logo', 44) ?>
        <h1>بازیابی رمز عبور</h1>
        <p>نام کاربری یا موبایل حساب را وارد کنید؛ کد تأیید پیامک می‌شود.</p>
    </div>
    <form method="post" action="/forgot" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field">
            <label for="ident">نام کاربری یا شماره‌ی موبایل</label>
            <div class="iconfield"><span class="iconfield__i"><?= icon('user', 18) ?></span>
            <input class="input input--ltr" id="ident" name="ident" type="text" value="<?= e(old('ident')) ?>" required autofocus></div>
        </div>
        <?php \App\Core\View::partial('captcha', ['scope' => 'forgot']); ?>
        <button class="btn btn--primary btn--block" type="submit">ارسال کد بازیابی</button>
        <a class="btn btn--ghost btn--block" href="/manage/login">بازگشت به ورود</a>
    </form>
</section>
