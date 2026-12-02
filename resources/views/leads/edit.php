<form class="card form" method="post" action="/leads/<?= (int) $l['id'] ?>/update">
    <?= csrf_field() ?>
    <fieldset class="fset"><legend>مشخصات درخواست‌دهنده</legend><div class="form-grid">
        <div class="field"><label for="full_name">نام <small class="req">*</small></label><input class="input" id="full_name" name="full_name" value="<?= e(old('full_name', $l['full_name'])) ?>" maxlength="150" required></div>
        <div class="field"><label for="mobile">موبایل <small class="req">*</small></label><input class="input input--ltr" id="mobile" name="mobile" value="<?= e(old('mobile', $l['mobile'])) ?>" inputmode="numeric" maxlength="11" required></div>
        <div class="field"><label for="national_code">کد ملی</label><input class="input input--ltr" id="national_code" name="national_code" value="<?= e(old('national_code', (string) $l['national_code'])) ?>" inputmode="numeric" maxlength="10"></div>
    </div></fieldset>
    <fieldset class="fset"><legend>درخواست</legend><div class="form-grid">
        <div class="field"><label for="requested_amount">مبلغ درخواستی (ریال)</label><input class="input input--ltr" id="requested_amount" name="requested_amount" value="<?= e(old('requested_amount', (string) $l['requested_amount'])) ?>" inputmode="numeric" data-money></div>
        <div class="field"><label for="plan_id">طرح موردنظر</label><select class="input" id="plan_id" name="plan_id"><option value="0">—</option><?php foreach ($plans as $pl): ?><option value="<?= (int) $pl['id'] ?>"<?= (int) old('plan_id', (string) $l['plan_id']) === (int) $pl['id'] ? ' selected' : '' ?>><?= e($pl['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field field--wide"><label for="message">توضیحات</label><textarea class="input" id="message" name="message" rows="3" maxlength="500"><?= e(old('message', (string) $l['message'])) ?></textarea></div>
            <?php \App\Core\View::partial('ai-assist', ['target' => '#message', 'purpose' => 'lead_note', 'label' => 'توضیحات سرنخ', 'max' => 300]); ?>
    </div></fieldset>
    <div class="form__actions"><button class="btn btn--primary" type="submit">ذخیره</button><a class="btn btn--ghost" href="/leads/<?= (int) $l['id'] ?>">بازگشت</a></div>
</form>
