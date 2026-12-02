<section class="login-card">
    <div class="login-card__brand">
        <?= icon('logo', 44) ?>
        <h1>ورود به سامانه</h1>
        <p>با شماره‌ی موبایل (یا نام کاربری) و رمز عبور وارد شوید. حساب شما نسبت به نقش‌تان باز می‌شود.</p>
    </div>
    <form method="post" action="/login" class="form" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field">
            <label for="ident">موبایل یا نام کاربری</label>
            <div class="iconfield"><span class="iconfield__i"><?= icon('user', 18) ?></span>
            <input class="input input--ltr" id="ident" name="ident" type="text" value="<?= e(old('ident')) ?>" placeholder="09123456789" autocomplete="username" required autofocus></div>
        </div>
        <div class="field">
            <label for="password">رمز عبور</label>
            <input class="input input--ltr" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <?php \App\Core\View::partial('captcha', ['scope' => 'login']); ?>
        <button class="btn btn--primary btn--block" type="submit">ورود</button>
        <a class="login-link" href="/portal/login?mode=otp">ورود مشتریان با کد پیامکی</a>
        <a class="login-link" href="/portal/forgot">رمز عبور را فراموش کرده‌اید؟</a>
    </form>
    <a class="btn btn--ghost btn--block login-card__back" href="/"><?= icon('home', 18) ?><span>بازگشت به صفحه اصلی</span></a>
</section>
