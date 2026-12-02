<?php
$isEdit = $merchant !== null;
$action = $isEdit ? '/merchants/' . (int) $merchant['id'] : '/merchants';
$val = static fn (string $k, string $d = '') => old($k, $isEdit ? (string) ($merchant[$k] ?? $d) : $d);
?>
<form class="card form merchant-form" method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label for="name">نام فروشنده / فروشگاه</label><input class="input" id="name" name="name" value="<?= e($val('name')) ?>" required></div>
        <div class="field"><label for="contact_name">نام رابط</label><input class="input" id="contact_name" name="contact_name" value="<?= e($val('contact_name')) ?>"></div>
        <div class="field"><label for="mobile">موبایل</label><input class="input input--ltr" id="mobile" name="mobile" value="<?= e($val('mobile')) ?>" inputmode="numeric" maxlength="11" placeholder="09123456789"></div>
        <div class="field"><label for="commission_percent">کارمزد پلتفرم (٪ از فروش)</label><input class="input input--ltr" id="commission_percent" name="commission_percent" value="<?= e($val('commission_percent', '0')) ?>" inputmode="decimal" required></div>
        <div class="field"><label for="city">شهر</label><input class="input" id="city" name="city" value="<?= e($val('city')) ?>" maxlength="60"></div>
        <div class="field"><label for="kind">نوع فروشگاه</label>
            <select class="input" id="kind" name="kind"><?php foreach (['online' => 'آنلاین', 'instore' => 'حضوری', 'both' => 'آنلاین و حضوری'] as $k => $l): ?><option value="<?= $k ?>"<?= $val('kind', 'online') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
        <div class="field field--wide"><label for="address">نشانی <small>(فقط نشانی تأییدشده؛ در سایت عمومی نمایش داده می‌شود)</small></label><input class="input" id="address" name="address" value="<?= e($val('address')) ?>" maxlength="250"></div>
        <div class="field field--wide"><label for="description">معرفی فروشگاه</label><textarea class="input" id="description" name="description" rows="3" maxlength="500"><?= e($val('description')) ?></textarea>
            <?php \App\Core\View::partial('ai-assist', ['target' => '#description', 'purpose' => 'merchant_desc', 'context' => 'نام فروشگاه: ' . $val('name'), 'label' => 'معرفی فروشگاه', 'max' => 500]); ?></div>
    </div>
    <?= \App\Core\Fields::render(\App\Services\ProfileSpecs::merchant(), $merchant ?? [], $isEdit) ?>
    <div class="form__actions">
        <button class="btn btn--primary" type="submit">ذخیره</button>
        <a class="btn btn--ghost" href="/merchants">بازگشت</a>
    </div>
</form>
