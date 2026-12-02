<?php
use App\Core\Auth;
$c = $customer;
$id = (int) $c['id'];
$canManage = Auth::can('customers.manage');
$val = static fn (string $k, string $d = '') => old($k, (string) ($c[$k] ?? $d));
?>
<section class="hub">
    <header class="hub__head">
        <h2>مشخصات مشتری</h2>
        <span class="hub__sub"><?= e($c['full_name']) ?> · کد ملی <?= fa($c['national_code']) ?><?= $agentName !== '' ? ' · نماینده: ' . e($agentName) : '' ?></span>
        <nav class="hub__links">
            <a class="rbtn rbtn--ok" href="/customers/<?= $id ?>/loans" data-modal title="مدیریت وام" aria-label="مدیریت وام"><?= icon('banknote', 16) ?></a>
            <a class="rbtn rbtn--edit" href="/customers/<?= $id ?>" title="پرونده‌ی کامل" aria-label="پرونده‌ی کامل"><?= icon('eye', 16) ?></a>
            <a class="rbtn rbtn--print" href="/customers/<?= $id ?>/print" target="_blank" rel="noopener" title="چاپ" aria-label="چاپ"><?= icon('printer', 16) ?></a>
        </nav>
    </header>

    <?php if ($canManage): ?>
    <form class="form customer-form" method="post" action="/customers/<?= $id ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="_back" value="profile">
        <fieldset class="fset"><legend>اطلاعات اصلی</legend><div class="form-grid">
            <div class="field"><label for="p_nc">کد ملی</label><input class="input input--ltr" id="p_nc" value="<?= e($c['national_code']) ?>" disabled></div>
            <div class="field"><label for="p_name">نام و نام خانوادگی</label><input class="input" id="p_name" name="full_name" value="<?= e($val('full_name')) ?>" required></div>
            <div class="field"><label for="p_mobile">موبایل</label><input class="input input--ltr" id="p_mobile" name="mobile" value="<?= e($val('mobile')) ?>" inputmode="numeric" maxlength="11" required></div>
            <div class="field"><label for="p_credit">سقف اعتبار (ریال)</label><input class="input input--ltr" id="p_credit" name="credit_limit" value="<?= e($val('credit_limit', '0')) ?>" inputmode="numeric" data-money></div>
        </div></fieldset>
        <?= \App\Core\Fields::render(\App\Services\ProfileSpecs::customer(), $c, true) ?>
        <div class="form__actions">
            <button class="btn btn--primary" type="submit"><?= icon('save', 16) ?><span>ذخیره</span></button>
        </div>
    </form>
    <?php else: ?>
        <p class="notice notice--info">برای ویرایش مشخصات، مجوز «مدیریت مشتریان» لازم است.</p>
    <?php endif; ?>

    <section class="hub__card">
        <h3>شماره حساب‌ها</h3>
        <?php if (!$accounts): ?><p class="empty">حسابی ثبت نشده است.</p><?php else: ?>
        <ul class="acc-list">
            <?php foreach ($accounts as $a): ?>
                <li>
                    <strong><?= e($a['bank_name']) ?></strong>
                    <span class="code"><?= $a['account_no'] ? fa($a['account_no']) : '' ?></span>
                    <span class="code"><?= $a['iban'] ? e($a['iban']) : '' ?></span>
                    <span class="hint"><?= e((string) $a['holder_name']) ?></span>
                    <?php if ($canManage): ?>
                    <form method="post" action="/customers/<?= $id ?>/accounts/<?= (int) $a['id'] ?>/delete" data-confirm="این شماره حساب حذف شود؟">
                        <?= csrf_field() ?>
                        <button class="rbtn rbtn--bad" type="submit" title="حذف" aria-label="حذف"><?= icon('trash', 16) ?></button>
                    </form>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
        <?php if ($canManage): ?>
        <form class="acc-add" method="post" action="/customers/<?= $id ?>/accounts">
            <?= csrf_field() ?>
            <input class="input" name="bank_name" placeholder="نام بانک" maxlength="60" required aria-label="نام بانک">
            <input class="input input--ltr" name="account_no" placeholder="شماره حساب" inputmode="numeric" maxlength="30" aria-label="شماره حساب">
            <input class="input input--ltr" name="iban" placeholder="IR…" maxlength="26" aria-label="شماره شبا">
            <input class="input" name="holder_name" placeholder="صاحب حساب" maxlength="120" aria-label="صاحب حساب">
            <button class="rbtn rbtn--ok" type="submit" title="افزودن حساب" aria-label="افزودن حساب"><?= icon('plus', 16) ?></button>
        </form>
        <?php endif; ?>
    </section>

    <footer class="hub__foot">
        <div class="hub__stat"><span>اعتبار کیف پول</span><strong><?= money((int) $c['wallet_balance']) ?></strong></div>
        <div class="hub__stat"><span>سقف اعتبار</span><strong><?= money((int) $c['credit_limit']) ?></strong></div>
        <div class="hub__stat"><span>وضعیت خوش‌حسابی</span><strong><span class="gp gp--<?= e($good['key']) ?>"><?= e($good['label']) ?></span></strong></div>
        <div class="hub__stat"><span>پیامک‌ها</span><strong><a class="chip-sms" href="/customers/<?= $id ?>/loans?tab=sms" data-modal><?= icon('mail', 14) ?><span><?= fa($sms) ?></span></a></strong></div>
        <div class="hub__stat"><span>وام‌های ضمانت‌شده</span><strong><a href="/customers/<?= $id ?>/loans?tab=guarantees" data-modal><?= fa($guaranteed) ?></a></strong></div>
        <div class="hub__stat"><span>اعتبارسنجی</span><strong><a href="/customers/<?= $id ?>#credit">مشاهده‌ی اعتبار</a></strong></div>
    </footer>
</section>
