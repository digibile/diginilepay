<?php /** @var string $step @var string $mobile @var bool $enabled @var int $wait */
$wait = $wait ?? 0; $mode = $mode ?? 'otp'; ?>
<section class="login-card portal-card">
    <div class="login-card__brand">
        <span class="portal-card__badge"><?= icon('user', 26) ?></span>
        <h1>ورود مشتریان</h1>
        <p><?= $step === 'code' ? 'کد ارسال‌شده را وارد کنید' : 'شماره‌ی موبایل ثبت‌شده‌ی خود را وارد کنید' ?></p>
    </div>
<?php if ($step === 'mobile'): ?>
    <nav class="seg" aria-label="روش ورود">
        <a class="seg__t<?= $mode === 'password' ? ' is-on' : '' ?>" href="/portal/login"><?= icon('lock', 16) ?><span>رمز عبور</span></a>
        <a class="seg__t<?= $mode === 'otp' ? ' is-on' : '' ?>" href="/portal/login?mode=otp"><?= icon('phone', 16) ?><span>کد پیامکی</span></a>
    </nav>
<?php endif; ?>
<?php if ($enabled && !($step === 'mobile' && $mode === 'password')): ?>
    <ol class="portal-steps" aria-label="مراحل ورود">
        <li class="<?= $step === 'mobile' ? 'is-current' : 'is-done' ?>"><span><?= $step === 'mobile' ? '1' : icon('check', 14) ?></span><b>شماره‌ی موبایل</b></li>
        <li class="portal-steps__line" aria-hidden="true"></li>
        <li class="<?= $step === 'code' ? 'is-current' : '' ?>"><span>2</span><b>کد پیامکی</b></li>
    </ol>
<?php endif; ?>
<?php if ($step === 'mobile' && $mode === 'password'): ?>
    <form method="post" action="/portal/login-password" class="form" autocomplete="on">
        <?= csrf_field() ?>
        <div class="field">
            <label for="mobile">شماره‌ی موبایل</label>
            <div class="portal-field">
                <span class="portal-field__icon"><?= icon('phone', 20) ?></span>
                <input class="input input--ltr portal-field__input" id="mobile" name="mobile" type="tel" inputmode="numeric" maxlength="11" placeholder="09123456789" value="<?= e(old('mobile')) ?>" autocomplete="username" required autofocus>
            </div>
        </div>
        <div class="field">
            <label for="password">رمز عبور</label>
            <input class="input input--ltr" id="password" name="password" type="password" autocomplete="current-password" required>
        </div>
        <?php \App\Core\View::partial('captcha', ['scope' => 'portal']); ?>
        <button class="btn btn--primary btn--block" type="submit">ورود به حساب</button>
        <a class="portal-link" href="/portal/forgot">رمز عبور را فراموش کرده‌اید؟</a>
        <p class="hint portal-hint2">رمز ثابت ندارید؟ با «کد پیامکی» وارد شوید و از بخش پروفایل رمز تعیین کنید.</p>
    </form>
<?php elseif (!$enabled): ?>
    <div class="notice notice--error">ورود با پیامک فعلاً فعال نیست؛ لطفاً با پشتیبانی تماس بگیرید.</div>
<?php elseif ($step === 'mobile'): ?>
    <form method="post" action="/portal/login" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field">
            <label for="mobile">شماره‌ی موبایل</label>
            <div class="portal-field">
                <span class="portal-field__icon"><?= icon('phone', 20) ?></span>
                <input class="input input--ltr portal-field__input" id="mobile" name="mobile" type="tel" inputmode="numeric" maxlength="11" placeholder="09123456789" value="<?= e(old('mobile')) ?>" required autofocus>
            </div>
        </div>
        <?php \App\Core\View::partial('captcha', ['scope' => 'portal']); ?>
        <button class="btn btn--primary btn--block" type="submit">دریافت کد ورود</button>
    </form>
<?php else: ?>
    <form method="post" action="/portal/code" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <p class="portal-hint">کد 6 رقمی به <bdi class="portal-hint__num"><?= e(fa($mobile)) ?></bdi> پیامک شد و 5 دقیقه اعتبار دارد.</p>
        <div class="field">
            <label for="code">کد ورود</label>
            <input class="input input--ltr portal-code" id="code" name="code" type="password" data-eye inputmode="numeric" pattern="[0-9۰-۹]{6}" maxlength="6" autocomplete="one-time-code" placeholder="••••••" required autofocus>
        </div>
        <button class="btn btn--primary btn--block" type="submit">ورود به حساب</button>
        <p class="portal-resend">
            <a class="portal-resend__link<?= $wait > 0 ? ' is-wait' : '' ?>" href="/portal/login" data-countdown="<?= (int) $wait ?>">
                <span data-countdown-label><?= $wait > 0 ? 'ارسال دوباره تا ' . e(fa((string) $wait)) . ' ثانیه' : 'ارسال دوباره‌ی کد / تغییر شماره' ?></span>
            </a>
        </p>
    </form>
<?php endif; ?>
    <a class="btn btn--ghost btn--block login-card__back" href="/"><?= icon('home', 18) ?><span>بازگشت به صفحه اصلی</span></a>
</section>
