<?php
/** @var array $account @var string $providerLabel @var array $fields @var array $configured */
?>
<nav class="tabs nt-tabs" aria-label="بخش‌های پیامک">
    <a class="tabs__btn" href="/notifications">صف و یادآوری‌ها</a>
    <a class="tabs__btn" href="/sms">گزارش ارسال و سرویس‌دهنده</a>
    <a class="tabs__btn is-active" href="/sms/accounts">حساب‌ها و failover</a>
    <a class="tabs__btn" href="/integrations?tab=sms">تنظیمات پیامک</a>
</nav>
<section class="card">
    <div class="card__head">
        <div>
            <h2>ویرایش حساب پیامک</h2>
            <p class="hint"><?= e($providerLabel) ?> · شناسه حساب #<?= fa((string) $account['id']) ?></p>
        </div>
        <a class="btn btn--ghost btn--sm" href="/sms/accounts">بازگشت به حساب‌ها</a>
    </div>
    <form method="post" action="/sms/accounts/<?= (int) $account['id'] ?>/edit" class="form" novalidate data-guard>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field">
                <label for="sms_account_label">نام نمایشی حساب</label>
                <input class="input" id="sms_account_label" name="label" maxlength="80" required value="<?= e(old('label', $account['label'])) ?>" data-msg-required="نام حساب را وارد کنید.">
            </div>
            <div class="field">
                <label for="sms_account_priority">اولویت (عدد کمتر = زودتر)</label>
                <input class="input input--ltr" id="sms_account_priority" name="priority" inputmode="numeric" min="1" max="999" value="<?= e(old('priority', (string) $account['priority'])) ?>" data-digits>
            </div>
            <div class="field">
                <label class="check">
                    <input type="checkbox" name="allow_otp" value="1"<?= old('allow_otp', (int) $account['allow_otp'] === 1 ? '1' : '') === '1' ? ' checked' : '' ?>>
                    <span>اجازه استفاده برای کد یک‌بارمصرف (OTP)</span>
                </label>
            </div>
        </div>
        <div class="divider"></div>
        <h3>اطلاعات اتصال</h3>
        <p class="hint">مقادیر قبلی به دلایل امنیتی نمایش داده نمی‌شوند. فیلد را خالی بگذار تا مقدار ذخیره‌شده حفظ شود. برای پاک‌کردن یک مقدار، گزینه «پاک شود» همان فیلد را فعال کن.</p>
        <div class="form-grid">
            <?php foreach ($fields as $key => $meta): $label = is_array($meta) ? $meta[0] : $meta; $secret = is_array($meta) && !empty($meta[1]); $isSet = isset($configured[$key]); ?>
                <div class="field">
                    <label for="sms_cfg_<?= e($key) ?>"><?= e($label) ?></label>
                    <input class="input<?= $secret ? ' input--ltr' : '' ?>" id="sms_cfg_<?= e($key) ?>" name="<?= e($key) ?>"<?= $secret ? ' type="password" autocomplete="new-password"' : '' ?> placeholder="<?= $isSet ? 'مقدار قبلی ثبت شده؛ برای حفظ آن خالی بگذارید' : 'مقدار را وارد کنید' ?>">
                    <?php if ($isSet): ?>
                        <label class="check hint">
                            <input type="checkbox" name="clear_fields[]" value="<?= e($key) ?>">
                            <span>پاک‌کردن مقدار ذخیره‌شده</span>
                        </label>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="form-actions">
            <button class="btn btn--primary" type="submit">ذخیره تغییرات</button>
            <a class="btn btn--ghost" href="/sms/accounts">انصراف</a>
        </div>
    </form>
</section>
