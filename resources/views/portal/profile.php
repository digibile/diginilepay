<h1 class="portal-title">پروفایل من</h1>
<p class="portal-links"><a class="btn btn--ghost btn--sm" href="/portal">بازگشت به حساب</a></p>
<?php if (($_GET['next'] ?? '') === 'apply'): ?><div class="notice notice--warning">برای ثبت درخواست اعتبار، همه‌ی موارد ستاره‌دار (*) را تکمیل و ذخیره کنید؛ سپس به فرم درخواست برمی‌گردید.</div><?php endif; ?>
<section class="card">
    <div class="profile-box"><dl>
        <dt>نام</dt><dd><?= e($c['full_name']) ?></dd>
        <dt>کد ملی</dt><dd><?= e(fa(substr((string) $c['national_code'], 0, 3) . '****' . substr((string) $c['national_code'], -3))) ?></dd>
        <dt>موبایل</dt><dd><?= e(fa(substr((string) $c['mobile'], 0, 4) . '***' . substr((string) $c['mobile'], -4))) ?></dd>
    </dl></div>
    <p class="hint">نام، کد ملی و موبایل فقط از طریق پشتیبانی تغییر می‌کند (یک درخواست در «پشتیبانی» ثبت کنید).</p>
</section>
<form class="card form" method="post" action="/portal/password">
    <?= csrf_field() ?>
    <div class="card__head"><h2>رمز عبور ثابت</h2></div>
    <p class="hint"><?= !empty($c['portal_password_hash']) ? 'رمز ثابت دارید؛ برای تغییر، رمز فعلی را وارد کنید.' : 'با تعیین رمز ثابت، علاوه بر کد پیامکی می‌توانید با موبایل و رمز هم وارد شوید.' ?></p>
    <?php if (!empty($c['portal_password_hash'])): ?>
    <div class="field"><label for="pw_cur">رمز فعلی</label><input class="input input--ltr" id="pw_cur" name="current" type="password" autocomplete="current-password" required></div>
    <?php endif; ?>
    <div class="field"><label for="pw_new">رمز جدید (حداقل 8 نویسه با حرف و عدد)</label><input class="input input--ltr" id="pw_new" name="password" type="password" autocomplete="new-password" minlength="8" required></div>
    <div class="field"><label for="pw_new2">تکرار رمز جدید</label><input class="input input--ltr" id="pw_new2" name="password2" type="password" autocomplete="new-password" required></div>
    <div class="form__actions"><button class="btn btn--primary" type="submit">ذخیره‌ی رمز</button></div>
</form>
<form class="card form" method="post" action="/portal/profile<?= ($_GET['next'] ?? '') === 'apply' ? '?next=apply' : '' ?>" novalidate data-guard>
    <?= csrf_field() ?>
    <?= \App\Core\Fields::render($spec, $c, true) ?>
    <div class="form__actions"><button class="btn btn--primary" type="submit">ذخیره‌ی اطلاعات</button></div>
</form>
