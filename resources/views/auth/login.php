<?php /** @var string $mode @var array|null $staff */ ?>
<section class="login-card">
    <div class="login-card__brand">
        <?= icon('logo', 44) ?>
        <h1>ورود به پنل مدیریت</h1>
        <?php if (!empty($staff)): ?><p>سلام <?= e($staff['name']) ?>؛ برای امنیت، رمز عبور خود را دوباره وارد کنید.</p><?php else: ?><p>ورود کارکنان: رمز عبور یا کد یک‌بارمصرف پیامکی.</p><?php endif; ?>
    </div>
    <nav class="seg" aria-label="روش ورود">
        <a class="seg__t<?= $mode === 'password' ? ' is-on' : '' ?>" href="/manage/login"><?= icon('lock', 16) ?><span>رمز عبور</span></a>
        <a class="seg__t<?= $mode === 'otp' ? ' is-on' : '' ?>" href="/manage/login?mode=otp"><?= icon('phone', 16) ?><span>کد پیامکی</span></a>
    </nav>
<?php if ($mode === 'password'): ?>
    <form method="post" action="/manage/login" class="form" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field">
            <label for="username">نام کاربری</label>
            <div class="iconfield"><span class="iconfield__i"><?= icon('user', 18) ?></span>
            <input class="input input--ltr" id="username" name="username" type="text" value="<?= e(old('username') ?: ($staff['username'] ?? '')) ?>" autocomplete="username" required<?= empty($staff) ? ' autofocus' : '' ?>></div>
        </div>
        <div class="field">
            <label for="password">رمز عبور</label>
            <input class="input input--ltr" id="password" name="password" type="password" autocomplete="current-password" required<?= !empty($staff) ? ' autofocus' : '' ?>>
        </div>
        <?php \App\Core\View::partial('captcha', ['scope' => 'login']); ?>
        <button class="btn btn--primary btn--block" type="submit">ورود به سامانه</button>
        <a class="login-link" href="/forgot">رمز عبور را فراموش کرده‌اید؟</a>
    </form>
<?php else: ?>
    <form method="post" action="/login/otp-send" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field">
            <label for="ident">نام کاربری یا شماره‌ی موبایل</label>
            <div class="iconfield"><span class="iconfield__i"><?= icon('phone', 18) ?></span>
            <input class="input input--ltr" id="ident" name="ident" type="text" value="<?= e(old('ident')) ?>" placeholder="09123456789" required autofocus></div>
            <small class="hint">کد شش‌رقمی به موبایل ثبت‌شده‌ی حساب پیامک می‌شود.</small>
        </div>
        <?php \App\Core\View::partial('captcha', ['scope' => 'otp']); ?>
        <button class="btn btn--primary btn--block" type="submit">دریافت کد ورود</button>
    </form>
<?php endif; ?>
    <?php if (!empty($staff)): ?><a class="btn btn--ghost btn--block login-card__back" href="/me"><?= icon('arrow-right', 18) ?><span>بازگشت به حساب من</span></a><?php else: ?><a class="btn btn--ghost btn--block login-card__back" href="/login"><?= icon('arrow-right', 18) ?><span>ورود عمومی</span></a><?php endif; ?>
</section>
