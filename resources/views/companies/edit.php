<form class="card form company-form" method="post" action="/companies/<?= (int) $co['id'] ?>/update">
    <?= csrf_field() ?>
    <fieldset class="fset"><legend>اطلاعات اصلی <small class="muted">(کد شرکت: <span class="ltr"><?= e($co['code']) ?></span> — غیرقابل تغییر)</small></legend><div class="form-grid">
        <div class="field"><label for="name">نام شرکت <small class="req">*</small></label><input class="input" id="name" name="name" value="<?= e(old('name', $co['name'])) ?>" required maxlength="190"></div>
        <div class="field"><label for="brand_name">نام برند</label><input class="input" id="brand_name" name="brand_name" value="<?= e(old('brand_name', (string) $co['brand_name'])) ?>" maxlength="190"></div>
    </div></fieldset>
    <?= \App\Core\Fields::render(\App\Services\ProfileSpecs::company(), $co, true) ?>
    <div class="form__actions"><button class="btn btn--primary" type="submit">ذخیره</button><a class="btn btn--ghost" href="/companies">بازگشت</a></div>
</form>
