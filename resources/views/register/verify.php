<?php /** @var string $mobile @var int $left @var int $wait */ ?>
<section class="login-card portal-card">
    <div class="login-card__brand">
        <span class="portal-card__badge"><?= icon('lock', 26) ?></span>
        <h1>تأیید موبایل</h1>
        <p>کد 6 رقمی به <bdi class="portal-hint__num"><?= e(fa($mobile)) ?></bdi> پیامک شد.</p>
        <p class="reg-timer" data-expire="<?= (int) $left ?>" aria-live="polite">
            <?php if ($left > 0): ?>اعتبار کد: <b data-expire-label><?= e(fa(sprintf('%d:%02d', intdiv($left, 60), $left % 60))) ?></b><?php else: ?><b class="reg-timer__off">کد منقضی شده است.</b><?php endif; ?>
        </p>
    </div>
    <form method="post" action="/register/verify" class="form" autocomplete="off" novalidate data-guard>
        <?= csrf_field() ?>
        <div class="field<?= ferr('code') !== '' ? ' is-bad' : '' ?>">
            <label for="code">کد تأیید</label>
            <input class="input input--ltr portal-code" id="code" name="code" type="text" inputmode="numeric" maxlength="6" minlength="6" autocomplete="one-time-code" placeholder="------" data-digits data-v="code" data-msg-required="کد ۶ رقمی را وارد کنید." required autofocus>
            <small class="field__msg" data-msg aria-live="polite"><?= e(ferr('code')) ?></small>
        </div>
        <button class="btn btn--primary btn--block" type="submit">تأیید و ساخت حساب</button>
    </form>
    <form method="post" action="/register/resend" class="resend">
        <?= csrf_field() ?>
        <button class="resend__btn<?= $wait > 0 ? ' is-wait' : '' ?>" type="submit" data-countdown="<?= (int) $wait ?>"<?= $wait > 0 ? ' disabled' : '' ?>>
            <span data-countdown-label><?= $wait > 0 ? 'ارسال دوباره تا ' . e(fa((string) $wait)) . ' ثانیه' : 'ارسال دوباره‌ی کد' ?></span>
        </button>
        <a class="resend__alt" href="/register">تغییر مشخصات</a>
    </form>
</section>
