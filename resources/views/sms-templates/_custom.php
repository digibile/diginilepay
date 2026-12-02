<?php
/** فرم قالب سفارشی: سامانه‌ی پیامک اجباری، متغیرهای همان سامانه (کلیک = درج در متن) و نگاشت به متغیر سیستم.
 *  @var array $providers @var array $pvars @var array $v [title, provider, pattern, body, map] */
use App\Services\SmsTemplateService as T;
$prov = (string) ($v['provider'] ?? '');
$map = (array) ($v['map'] ?? []);
?>
<div class="field"><label for="tpl_title">عنوان (برای خودتان)</label><input class="input" id="tpl_title" name="title" maxlength="80" required value="<?= e($v['title'] ?? '') ?>"></div>
<div class="field"><label for="tpl_prov">سامانه‌ی پیامک <span class="req">*</span></label>
    <select class="input" id="tpl_prov" name="provider" required data-prov-select>
        <option value="">— انتخاب کنید —</option>
        <?php foreach ($providers as $c => $l): ?><option value="<?= e($c) ?>"<?= $prov === $c ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
    </select>
    <small class="hint">متغیرهای قابل استفاده بسته به سامانه‌ی انتخابی عوض می‌شود.</small></div>
<div class="field"><label for="tpl_pat">کد/نام الگو در پنل سامانه (اختیاری)</label><input class="input input--ltr" id="tpl_pat" name="pattern_code" maxlength="60" value="<?= e($v['pattern'] ?? '') ?>"></div>
<div class="field"><label for="tpl_body">متن پیامک</label><textarea class="input" id="tpl_body" name="body" rows="4" maxlength="300" required data-tpl-body><?= e($v['body'] ?? '') ?></textarea>
    <small class="hint" data-tpl-count>—</small></div>
<div class="tpl-vars" aria-label="متغیرهای سیستم">
    <p class="tpl-vars__t">متغیرها — روی هر کدام کلیک کنید تا در متن پیامک (جای نشانگر) درج شود:</p>
    <div class="tpl-vars__list"><?php foreach (T::sources() as $k => $l): ?><button class="tpl-chip tpl-chip--lg<?= isset(T::SOURCES[$k]) ? '' : ' tpl-chip--mine' ?>" type="button" data-tpl-ph="{<?= e($k) ?>}" data-keep-label title="درج {<?= e($k) ?>}"><?= e($l) ?><small>{<?= e($k) ?>}</small></button><?php endforeach; ?></div>
    <p class="hint">در کمپین گروهی فقط «نام مشتری»، «نام شرکت» و متغیرهای دلخواه (مقدار ثابت) مقدار می‌گیرند؛ قالب‌هایی که متغیر دیگری دارند در کمپین گروهی نمایش داده نمی‌شوند و برای پیامک‌های رویدادی/آزمایشی‌اند.</p>
</div>
<?php foreach ($pvars as $code => $info): ?>
<fieldset class="tpl-prov" data-prov-block="<?= e($code) ?>"<?= $prov === $code ? '' : ' hidden' ?>>
    <legend>متغیرهای الگوی <?= e($providers[$code] ?? $code) ?></legend>
    <p class="hint"><?= e($info['hint']) ?></p>
    <?php if ($info['mode'] === 'fixed' || $info['mode'] === 'positional'): ?>
        <?php foreach ($info['vars'] as $var): ?>
        <div class="tpl-var"><button class="tpl-chip" type="button" data-tpl-ph="{<?= e($var) ?>}" data-keep-label>{<?= e($var) ?>}</button>
            <label class="sr-only" for="vm_<?= e($code . '_' . $var) ?>">منبع مقدار <?= e($var) ?></label>
            <select class="input" id="vm_<?= e($code . '_' . $var) ?>" name="vm[<?= e($var) ?>]" <?= $prov === $code ? '' : 'disabled' ?> data-prov-field>
                <option value="">— بدون مقدار (استفاده نمی‌شود) —</option>
                <?php foreach (T::sources() as $k => $l): ?><option value="<?= e($k) ?>"<?= ($prov === $code && ($map[$var] ?? '') === $k) ? ' selected' : '' ?>><?= e($l) ?> ← {<?= e($k) ?>}</option><?php endforeach; ?>
            </select></div>
        <?php endforeach; ?>
    <?php elseif ($info['mode'] === 'free'): ?>
        <?php $names = $prov === $code ? array_keys($map) : []; for ($i = 0; $i < 4; $i++): $n = $names[$i] ?? ''; ?>
        <div class="tpl-var">
            <input class="input input--ltr" name="fv_name[]" maxlength="20" placeholder="مثلاً code" aria-label="نام متغیر الگو" value="<?= e($n) ?>" <?= $prov === $code ? '' : 'disabled' ?> data-prov-field data-free-name>
            <select class="input" name="fv_src[]" aria-label="منبع مقدار" <?= $prov === $code ? '' : 'disabled' ?> data-prov-field>
                <?php foreach (T::sources() as $k => $l): ?><option value="<?= e($k) ?>"<?= ($n !== '' && ($map[$n] ?? '') === $k) ? ' selected' : '' ?>><?= e($l) ?> ← {<?= e($k) ?>}</option><?php endforeach; ?>
            </select>
            <button class="tpl-chip" type="button" data-free-insert data-keep-label>درج</button></div>
        <?php endfor; ?>
    <?php endif; ?>
</fieldset>
<?php endforeach; ?>
