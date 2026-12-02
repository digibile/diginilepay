<?php /** @var string $mobile @var int $wait */ ?>
<section class="login-card portal-card">
    <div class="login-card__brand">
        <span class="portal-card__badge"><?= icon('lock', 26) ?></span>
        <h1>تعیین رمز جدید</h1>
        <p>کد 6 رقمی به <bdi class="portal-hint__num"><?= e(fa($mobile)) ?></bdi> پیامک شد و 5 دقیقه اعتبار دارد.</p>
    </div>
    <form method="post" action="/portal/reset" class="form" autocomplete="off">
        <?= csrf_field() ?>
        <div class="field">
            <label for="code">کد بازیابی</label>
            <input class="input input--ltr portal-code" id="code" name="code" type="text" inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="------" required autofocus>
        </div>
        <div class="field">
            <label for="password">رمز جدید</label>
            <input class="input input--ltr" id="password" name="password" type="password" autocomplete="new-password" minlength="8" required data-strength>
            <small class="hint">حداقل 8 نویسه، شامل حرف و عدد.</small>
            <div class="strength" data-strength-bar hidden><i></i><span></span></div>
        </div>
        <div class="field">
            <label for="password2">تکرار رمز جدید</label>
            <input class="input input--ltr" id="password2" name="password2" type="password" autocomplete="new-password" required>
        </div>
        <button class="btn btn--primary btn--block" type="submit">تغییر رمز عبور</button>
        <p class="portal-resend">
            <a class="portal-resend__link<?= $wait > 0 ? ' is-wait' : '' ?>" href="/portal/forgot" data-countdown="<?= (int) $wait ?>">
                <span data-countdown-label><?= $wait > 0 ? 'ارسال دوباره تا ' . e(fa((string) $wait)) . ' ثانیه' : 'ارسال دوباره‌ی کد / تغییر شماره' ?></span>
            </a>
        </p>
    </form>
    <a class="btn btn--ghost btn--block login-card__back" href="/portal/login"><?= icon('arrow-right', 18) ?><span>بازگشت به ورود</span></a>
</section>
