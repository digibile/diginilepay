<?php $v = static fn (string $k, $d = '') => old($k, $a[$k] ?? $d);
$action = $a ? '/fixed-assets/' . (int) $a['id'] : '/fixed-assets';
$sel = static function (string $name, array $accounts, string $type, string $code) use ($a) {
    $cur = old($name, $a[$name] ?? '');
    foreach ($accounts as $ac) {
        if (!in_array($ac['type'], $type === 'expense' ? ['expense'] : ['asset'], true)) { continue; }
        $on = $cur !== '' ? (string) $ac['id'] === (string) $cur : $ac['code'] === $code;
        echo '<option value="' . (int) $ac['id'] . '"' . ($on ? ' selected' : '') . '>' . e($ac['code'] . ' · ' . $ac['name']) . '</option>';
    }
}; ?>
<form class="card form" method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <div class="card__head"><h2><?= $a ? 'ویرایش دارایی ' . e($a['code']) : 'ثبت دارایی ثابت' ?></h2></div>
    <div class="form-grid">
        <div class="field"><label for="code">کد دارایی</label><input class="input input--ltr" id="code" name="code" value="<?= e($v('code')) ?>" maxlength="30" required></div>
        <div class="field"><label for="name">نام دارایی</label><input class="input" id="name" name="name" value="<?= e($v('name')) ?>" maxlength="150" required></div>
        <div class="field"><label for="acquire_date">تاریخ تحصیل (شمسی)</label><input class="input input--ltr" id="acquire_date" name="acquire_date" value="<?= e(old('acquire_date', $a ? \App\Core\Jalali::format($a['acquire_date']) : \App\Core\Jalali::format(date('Y-m-d')))) ?>" required></div>
        <div class="field"><label for="cost">بهای تمام‌شده (ریال)</label><input class="input input--ltr" id="cost" name="cost" value="<?= e($v('cost')) ?>" inputmode="numeric" data-money required></div>
        <div class="field"><label for="salvage">ارزش باقیمانده (ریال)</label><input class="input input--ltr" id="salvage" name="salvage" value="<?= e($v('salvage', '0')) ?>" inputmode="numeric"></div>
        <div class="field"><label for="life_months">عمر مفید (ماه)</label><input class="input input--ltr" id="life_months" name="life_months" value="<?= e($v('life_months', '60')) ?>" inputmode="numeric" required></div>
        <div class="field"><label for="asset_account_id">حساب دارایی</label><select class="input" id="asset_account_id" name="asset_account_id"><?php $sel('asset_account_id', $accounts, 'asset', '1401'); ?></select></div>
        <div class="field"><label for="accum_account_id">حساب استهلاک انباشته</label><select class="input" id="accum_account_id" name="accum_account_id"><?php $sel('accum_account_id', $accounts, 'asset', '1402'); ?></select></div>
        <div class="field"><label for="expense_account_id">حساب هزینه‌ی استهلاک</label><select class="input" id="expense_account_id" name="expense_account_id"><?php $sel('expense_account_id', $accounts, 'expense', '5201'); ?></select></div>
    </div>
    <p class="hint">استهلاک به‌صورت خط‌مستقیم ماهانه و از ماه تحصیل محاسبه می‌شود. ثبت خرید دارایی (بدهکار حساب دارایی) را از «دریافت و پرداخت» یا سند دستی انجام دهید. پس از اولین استهلاک، ویرایش قفل می‌شود.</p>
    <div class="form__actions"><button class="btn btn--primary" type="submit"><?= icon('check', 18) ?><span>ذخیره</span></button><a class="btn btn--ghost" href="/fixed-assets">انصراف</a></div>
</form>
