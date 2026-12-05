<?php /** @var array $presets @var ?string $active @var bool $enabled @var string $driver @var string $model @var string $base @var bool $keySet @var string $keyMask
 * @var array $areas @var array $allAreas @var string $limit @var string $tone @var array $tones @var string $brand @var int $used @var bool $isLocal */ ?>
<section class="card ai-status ai-status--<?= $enabled ? 'on' : 'off' ?>">
    <div class="card__head"><h2>نصب هوش مصنوعی</h2><?= $enabled ? badge('فعال', 'ok') : badge('غیرفعال', 'warn') ?></div>
    <?php if ($enabled && $active): ?>
        <p>سرویس فعلی: <strong><?= e($presets[$active]['name'] ?? $active) ?></strong> · مدل: <bdi class="ltr"><?= e($model !== '' ? $model : '—') ?></bdi> · کلید: <bdi class="ltr"><?= e($keyMask) ?></bdi> · مصرف امروز شما: <?= fa((string) $used) ?> از <?= fa($limit) ?></p>
        <div class="row-actions">
            <form method="post" action="/ai-providers/test"><?= csrf_field() ?><button class="btn btn--primary btn--sm" type="submit">آزمایش اتصال</button></form>
            <form method="post" action="/ai-providers/disable" data-confirm="هوش مصنوعی غیرفعال شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">غیرفعال‌سازی</button></form>
            <form method="post" action="/ai-providers/remove-key" data-confirm="کلید ذخیره‌شده حذف و سرویس غیرفعال شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف کلید</button></form>
        </div>
    <?php else: ?>
        <p class="muted">یک سرویس را انتخاب و کلید API آن را وارد کنید. «نصب و آزمایش» تنظیمات را ذخیره می‌کند و بلافاصله یک درخواست واقعی کوتاه می‌فرستد تا درستی کلید و مدل معلوم شود.<?= $keySet ? ' (یک کلید از قبل ذخیره شده است.)' : '' ?></p>
    <?php endif; ?>
    <p class="hint">کلیدها رمزنگاری‌شده ذخیره می‌شوند و دوباره نمایش داده نمی‌شوند. پیش از ارسال به سرویس، موبایل و کد ملی ماسک می‌شود. پیش‌تنظیم‌ها هنوز با سرویس واقعی آزمایش نشده‌اند و نام مدل‌ها زود تغییر می‌کند؛ مدل را در صورت نیاز ویرایش کنید و نتیجه‌ی «آزمایش اتصال» را ملاک بگیرید.</p>
</section>
<section class="card">
    <div class="card__head"><h2>انتخاب سرویس</h2></div>
    <div class="ai-grid">
        <?php foreach ($presets as $k => $p): $on = $enabled && $active === $k; ?>
        <form class="ai-card<?= $on ? ' is-on' : '' ?>" method="post" action="/ai-providers/install" autocomplete="off"><?= csrf_field() ?>
            <input type="hidden" name="preset" value="<?= e($k) ?>">
            <div class="ai-card__head"><strong><?= e($p['name']) ?></strong><?= $on ? badge('فعال', 'ok') : '' ?></div>
            <small class="muted"><?= e($p['note']) ?><?= $p['site'] !== '' ? ' · دریافت کلید: <bdi class="ltr">' . e($p['site']) . '</bdi>' : '' ?></small>
            <label class="field"><span>کلید API</span><input class="input input--ltr" type="password" name="api_key" maxlength="300" autocomplete="new-password" placeholder="<?= $keySet ? 'خالی = نگه‌داشتن کلید فعلی' : 'sk-…' ?>" data-noclear></label>
            <label class="field"><span>مدل</span><input class="input input--ltr" name="model" maxlength="80" value="<?= e($on && $model !== '' ? $model : $p['model']) ?>" placeholder="<?= e($p['model']) ?>"></label>
            <?php if ($p['driver'] === 'openai'): ?>
            <label class="field"><span>آدرس API (https)</span><input class="input input--ltr" name="base" maxlength="200" value="<?= e($on && $base !== '' ? $base : $p['base']) ?>" placeholder="https://…/v1"<?= $k === 'custom' ? ' required' : '' ?>></label>
            <?php endif; ?>
            <button class="btn btn--<?= $on ? 'secondary' : 'primary' ?>" type="submit"><?= $on ? 'به‌روزرسانی و آزمایش' : 'نصب و آزمایش' ?></button>
        </form>
        <?php endforeach; ?>
    </div>
</section>
<section class="card">
    <div class="card__head"><h2>رفتار دستیار</h2></div>
    <form class="form" method="post" action="/ai-providers/settings"><?= csrf_field() ?>
        <fieldset class="ai-areas"><legend>بخش‌هایی که دکمه‌ی دستیار در آن‌ها نمایش داده می‌شود</legend>
            <?php foreach ($allAreas as $k => $l): ?><label class="check"><input type="checkbox" name="areas[]" value="<?= e($k) ?>"<?= in_array($k, $areas, true) ? ' checked' : '' ?>> <?= e($l) ?></label><?php endforeach; ?>
        </fieldset>
        <div class="form-grid">
            <div class="field"><label for="ai_limit">سقف روزانه‌ی هر کاربر</label><input class="input" id="ai_limit" name="limit" inputmode="numeric" data-digits value="<?= e($limit) ?>"></div>
            <div class="field"><label for="ai_tone">لحن متن‌ها</label><select class="input" id="ai_tone" name="tone"><?php foreach ($tones as $k => $l): ?><option value="<?= e($k) ?>"<?= $tone === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="field field--wide"><label for="ai_brand">توضیح سبک و برند (اختیاری)</label><textarea class="input" id="ai_brand" name="brand" rows="3" maxlength="400" data-no-ai><?= e($brand) ?></textarea></div>
        </div>
        <div class="form-actions"><button class="btn btn--primary" type="submit">ذخیره‌ی تنظیمات</button></div>
    </form>
</section>
