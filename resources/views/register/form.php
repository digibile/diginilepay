<?php /** @var bool $enabled */ ?>
<section class="login-card portal-card">
    <div class="login-card__brand">
        <span class="portal-card__badge"><?= icon('user', 26) ?></span>
        <h1>ثبت‌نام</h1>
        <p>حساب مشتری بسازید تا درخواست اعتبار، اقساط و پیگیری‌هایتان را از یک‌جا ببینید.</p>
    </div>
<?php if (!$enabled): ?>
    <div class="notice notice--warning">ثبت‌نام آنلاین فعلاً در دسترس نیست. می‌توانید از «درخواست اعتبار» استفاده کنید یا با پشتیبانی تماس بگیرید.</div>
<?php else: ?>
    <form method="post" action="/register" class="form" autocomplete="on" novalidate data-guard>
        <?= csrf_field() ?>
        <?php $fe = static fn (string $k): string => ferr($k); ?>
        <div class="field<?= $fe('full_name') ? ' is-bad' : '' ?>">
            <label for="full_name">نام و نام خانوادگی</label>
            <input class="input" id="full_name" name="full_name" type="text" maxlength="150" minlength="3" value="<?= e(old('full_name')) ?>" autocomplete="name" data-msg-required="نام و نام خانوادگی را وارد کنید." required autofocus>
            <small class="field__msg" data-msg aria-live="polite"><?= e($fe('full_name')) ?></small>
        </div>
        <div class="field<?= $fe('national_code') ? ' is-bad' : '' ?>">
            <label for="national_code">کد ملی</label>
            <input class="input input--ltr" id="national_code" name="national_code" type="text" inputmode="numeric" maxlength="10" value="<?= e(old('national_code')) ?>" data-digits data-v="nid" data-msg-required="کد ملی را وارد کنید." required>
            <small class="hint">فقط عدد، ۱۰ رقم.</small>
            <small class="field__msg" data-msg aria-live="polite"><?= e($fe('national_code')) ?></small>
        </div>
        <div class="field<?= $fe('mobile') ? ' is-bad' : '' ?>">
            <label for="mobile">شماره‌ی موبایل</label>
            <input class="input input--ltr" id="mobile" name="mobile" type="tel" inputmode="numeric" maxlength="11" placeholder="09123456789" value="<?= e(old('mobile')) ?>" autocomplete="tel" data-digits data-v="mobile" data-msg-required="شماره‌ی موبایل را وارد کنید." required>
            <small class="hint">کد تأیید به همین شماره پیامک می‌شود.</small>
            <small class="field__msg" data-msg aria-live="polite"><?= e($fe('mobile')) ?></small>
        </div>
        <div class="field<?= $fe('password') ? ' is-bad' : '' ?>">
            <label for="password">رمز عبور</label>
            <input class="input input--ltr" id="password" name="password" type="password" autocomplete="new-password" minlength="8" data-v="pass" data-msg-required="رمز عبور را وارد کنید." required data-strength>
            <small class="hint">حداقل 8 نویسه، شامل حرف و عدد.</small>
            <div class="strength" data-strength-bar hidden><i></i><span></span></div>
            <small class="field__msg" data-msg aria-live="polite"><?= e($fe('password')) ?></small>
        </div>
        <div class="field<?= $fe('password2') ? ' is-bad' : '' ?>">
            <label for="password2">تکرار رمز عبور</label>
            <input class="input input--ltr" id="password2" name="password2" type="password" autocomplete="new-password" data-same="password" data-msg-required="تکرار رمز عبور را وارد کنید." required>
            <small class="field__msg" data-msg aria-live="polite"><?= e($fe('password2')) ?></small>
        </div>
        <div class="field<?= $fe('consent') ? ' is-bad' : '' ?>">
            <label class="check"><input type="checkbox" name="consent" value="1" data-msg-required="پذیرش قوانین لازم است." required> <span>قوانین و شرایط استفاده را می‌پذیرم.</span></label>
            <small class="field__msg" data-msg aria-live="polite"><?= e($fe('consent')) ?></small>
        </div>
        <div class="field<?= $fe('captcha') ? ' is-bad' : '' ?>">
            <?php \App\Core\View::partial('captcha', ['scope' => 'register']); ?>
            <small class="field__msg" data-msg aria-live="polite"><?= e($fe('captcha')) ?></small>
        </div>
        <button class="btn btn--primary btn--block" type="submit">دریافت کد تأیید</button>
    </form>
<?php endif; ?>
    <a class="btn btn--ghost btn--block login-card__back" href="/login"><?= icon('arrow-right', 18) ?><span>قبلاً ثبت‌نام کرده‌اید؟ ورود</span></a>
</section>
