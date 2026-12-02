<?php /** @var string $purpose @var string $masked @var int $wait */
$reset = $purpose === 'reset';
$action = $reset ? '/forgot/verify' : '/login/otp';
?>
<section class="login-card">
    <div class="login-card__brand">
        <?= icon('logo', 44) ?>
        <h1><?= $reset ? 'تعیین رمز جدید' : 'ورود با کد پیامکی' ?></h1>
        <p>کد شش‌رقمی به <bdi class="login-num"><?= e(fa($masked)) ?></bdi> ارسال شد و 5 دقیقه اعتبار دارد.</p>
    </div>
    <form method="post" action="<?= e($action) ?>" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field">
            <label for="code">کد پیامکی</label>
            <input class="input input--ltr otp-code" id="code" name="code" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="------" required autofocus>
        </div>
<?php if ($reset): ?>
        <div class="field">
            <label for="password">رمز جدید</label>
            <input class="input input--ltr" id="password" name="password" type="password" autocomplete="new-password" minlength="10" required data-strength>
            <small class="hint">حداقل 10 نویسه، شامل حرف و عدد.</small>
            <div class="strength" data-strength-bar hidden><i></i><span></span></div>
        </div>
        <div class="field">
            <label for="password2">تکرار رمز جدید</label>
            <input class="input input--ltr" id="password2" name="password2" type="password" autocomplete="new-password" required>
        </div>
<?php endif; ?>
        <button class="btn btn--primary btn--block" type="submit"><?= $reset ? 'تغییر رمز عبور' : 'ورود به حساب' ?></button>
    </form>
    <form method="post" action="/login/otp-resend" class="resend">
        <?= csrf_field() ?><input type="hidden" name="purpose" value="<?= $reset ? 'reset' : 'login' ?>">
        <button class="resend__btn<?= $wait > 0 ? ' is-wait' : '' ?>" type="submit" data-countdown="<?= (int) $wait ?>"<?= $wait > 0 ? ' disabled' : '' ?>>
            <span data-countdown-label><?= $wait > 0 ? 'ارسال دوباره تا ' . e(fa((string) $wait)) . ' ثانیه' : 'ارسال دوباره‌ی کد' ?></span>
        </button>
        <a class="resend__alt" href="<?= $reset ? '/forgot' : '/manage/login?mode=otp' ?>">تغییر مشخصات</a>
    </form>
    <a class="btn btn--ghost btn--block login-card__back" href="/manage/login"><?= icon('arrow-right', 18) ?><span>بازگشت به ورود</span></a>
</section>
