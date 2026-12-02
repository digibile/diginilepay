<?php
/**
 * @var array $sections @var string $tab @var array $vals @var array $src @var array $secretSet @var array $status
 * @var bool $local @var bool $prod @var int $aiUsed @var string $appUrl @var int $cid
 */
use App\Services\Integrations as I;
$srcLabel = ['db' => 'ذخیره‌شده در سامانه', 'env' => 'از فایل .env', 'default' => 'پیش‌فرض'];
$lbl = static fn (string $k): string => I::KEYS[$k][0];
$show = static function (array $f): string {
    if (empty($f['show'])) {
        return '';
    }
    $k = (string) array_key_first($f['show']);
    return ' data-show-key="' . e($k) . '" data-show-vals="' . e(implode(',', $f['show'][$k])) . '"';
};
?>
<section class="int-status" aria-label="وضعیت اتصال">
    <?php foreach ($sections as $sk => $sec): if (!isset($status[$sk])) { continue; } [$on, $txt] = $status[$sk]; ?>
    <div class="int-pill int-pill--<?= $on ? 'ok' : 'off' ?>"><?= icon($on ? 'check' : 'alert', 18) ?><div><strong><?= e($sec['title']) ?></strong><small><?= e($txt) ?></small></div></div>
    <?php endforeach; ?>
    <div class="int-pill int-pill--<?= $appUrl !== '' ? 'ok' : 'warn' ?>"><?= icon($appUrl !== '' ? 'check' : 'alert', 18) ?><div><strong>آدرس سایت (APP_URL)</strong><small><?= $appUrl !== '' ? e($appUrl) : 'تنظیم نشده' ?></small></div></div>
</section>
<form class="form int-form" method="post" action="/integrations" autocomplete="off" data-tabs>
    <?= csrf_field() ?>
    <input type="hidden" name="tab" value="<?= e($tab) ?>" data-tab-input>
    <div class="tabs int-tabs" role="tablist" aria-label="بخش‌های تنظیمات">
        <?php foreach ($sections as $sk => $sec): ?>
        <button class="tabs__btn<?= $sk === $tab ? ' is-active' : '' ?>" type="button" role="tab" data-tab="<?= e($sk) ?>"><?= icon($sec['icon'], 16) ?><span><?= e($sec['title']) ?></span></button>
        <?php endforeach; ?>
    </div>
    <?php foreach ($sections as $sk => $sec): ?>
    <div class="int-pane" data-pane="<?= e($sk) ?>"<?= $sk === $tab ? '' : ' hidden' ?>>
        <?php foreach ($sec['groups'] as $g): ?>
        <section class="card">
            <div class="card__head"><h2><?= e($g['title']) ?></h2></div>
            <?php if (!empty($g['hint'])): ?><p class="hint"><?= e($g['hint']) ?></p><?php endif; ?>
            <?php foreach ($g['info'] ?? [] as $inf): $iv = str_replace(['{app}', '{cid}'], [rtrim($appUrl, '/') !== '' ? rtrim($appUrl, '/') : 'https://YOUR-DOMAIN', (string) $cid], $inf['tpl']); ?>
            <div class="int-info"><span class="int-info__l"><?= e($inf['label']) ?></span><code class="ltr int-info__v" data-copy-src><?= e($iv) ?></code><button class="btn btn--ghost btn--sm" type="button" data-copy data-keep-label>کپی</button></div>
            <?php endforeach; ?>
            <div class="form-grid">
            <?php foreach ($g['fields'] as $f): $k = $f['key']; $t = $f['type']; $wide = !empty($f['wide']) || $t === 'multi' || $t === 'textarea'; $cls = 'field' . ($wide ? ' field--wide' : ''); ?>
                <?php if ($t === 'bool' && !empty($f['local']) && !$local) { continue; } ?>
                <?php if ($t === 'bool'): ?>
                <div class="<?= $cls ?>"<?= $show($f) ?>><label class="check"><input type="checkbox" name="<?= e($k) ?>" value="1"<?= $vals[$k] === '1' ? ' checked' : '' ?>> <?= e($lbl($k)) ?></label><?php if (!empty($f['hint'])): ?><small class="hint"><?= e($f['hint']) ?></small><?php endif; ?></div>
                <?php elseif ($t === 'multi'): $on = array_map('trim', explode(',', $vals[$k])); ?>
                <fieldset class="<?= $cls ?>"<?= $show($f) ?>><legend><?= e($lbl($k)) ?></legend>
                    <div class="int-checks"><?php foreach ($f['options'] as $ok => $ol): ?><label class="check"><input type="checkbox" name="<?= e($k) ?>[]" value="<?= e($ok) ?>"<?= in_array($ok, $on, true) ? ' checked' : '' ?>> <?= e($ol) ?></label><?php endforeach; ?></div></fieldset>
                <?php else: ?>
                <div class="<?= $cls ?>"<?= $show($f) ?>><label for="f_<?= e($k) ?>"><?= e($lbl($k)) ?></label>
                    <?php if ($t === 'select'): ?>
                    <select class="input" id="f_<?= e($k) ?>" name="<?= e($k) ?>"><?php foreach ($f['options'] as $ok => $ol): if (in_array($ok, \App\Services\IntegrationCatalog::LOCAL_ONLY, true) && $prod) { continue; } ?><option value="<?= e($ok) ?>"<?= $vals[$k] === (string) $ok ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?></select>
                    <?php elseif ($t === 'secret'): ?>
                    <input class="input input--ltr" id="f_<?= e($k) ?>" name="<?= e($k) ?>" type="password" data-eye maxlength="500" autocomplete="new-password" placeholder="<?= !empty($secretSet[$k]) ? 'ذخیره شده؛ برای تغییر مقدار تازه وارد کنید' : '' ?>">
                    <small class="hint"><?= !empty($secretSet[$k]) ? '✔ ثبت‌شده (' . e($srcLabel[$src[$k]]) . ')' : 'ثبت نشده' ?></small>
                    <?php if (!empty($f['gen'])): ?><button class="btn btn--ghost btn--sm" type="button" data-gen="f_<?= e($k) ?>" data-keep-label>ساخت کلید تصادفی</button><small class="hint" data-gen-note="f_<?= e($k) ?>" hidden>کلید ساخته شد؛ همین حالا آن را کپی و به نواتل بدهید، سپس «ذخیره تنظیمات» را بزنید (پس از ذخیره دیگر نمایش داده نمی‌شود).</small><?php endif; ?>
                    <?php elseif ($t === 'textarea'): ?>
                    <textarea class="input" id="f_<?= e($k) ?>" name="<?= e($k) ?>" rows="3" maxlength="<?= (int) ($f['max'] ?? 500) ?>"><?= e($vals[$k]) ?></textarea>
                    <?php if (in_array($k, ['voice_greeting', 'voice_record_notice', 'voice_kb', 'email_signature', 'ai_brand_note'], true)): \App\Core\View::partial('ai-assist', ['target' => '#f_' . $k, 'purpose' => $k === 'voice_kb' || str_starts_with($k, 'voice_') ? 'voice' : 'settings_text', 'label' => $lbl($k), 'max' => (int) ($f['max'] ?? 300)]); endif; ?>
                    <?php else: ?>
                    <input class="input<?= ($t === 'number' || !empty($f['ltr'])) ? ' input--ltr' : '' ?>" id="f_<?= e($k) ?>" name="<?= e($k) ?>" type="text"<?= $t === 'number' ? ' inputmode="numeric"' : '' ?> maxlength="<?= (int) ($f['max'] ?? 300) > 20 && $t === 'number' ? 18 : (int) ($f['max'] ?? 300) ?>" value="<?= e($vals[$k]) ?>">
                    <?php endif; ?>
                    <?php if (!empty($f['hint'])): ?><small class="hint"><?= e($f['hint']) ?></small><?php endif; ?>
                    <?php if ($t === 'select' && isset($src[$k]) && $src[$k] !== 'default'): ?><small class="hint"><?= e($srcLabel[$src[$k]]) ?></small><?php endif; ?>
                    <?php if ($k === 'ai_daily_limit'): ?><small class="hint">امروز <?= fa($aiUsed) ?> درخواست مصرف کرده‌اید.</small><?php endif; ?>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>
            </div>
        </section>
        <?php endforeach; ?>
        <?php if (!empty($sec['test']) || !empty($sec['links'])): ?>
        <section class="card int-tests">
            <div class="card__head"><h2>آزمون و میانبرها</h2></div>
            <p class="hint">آزمون با مقدارهای <strong>ذخیره‌شده</strong> انجام می‌شود؛ ابتدا «ذخیره تنظیمات» را بزنید.</p>
            <div class="int-tests__row">
                <?php foreach ($sec['test'] ?? [] as $tst): ?>
                <?php if (!empty($tst['input'])): ?><input class="input input--ltr int-tests__in" type="text" name="test_<?= e($sk) ?>" placeholder="<?= e($tst['input'][2]) ?>" aria-label="<?= e($tst['input'][1]) ?>" maxlength="120"><?php endif; ?>
                <button class="btn btn--secondary" type="submit" formaction="<?= e($tst['action']) ?>" formnovalidate data-keep-label><?= icon($tst['icon'], 18) ?><?= e($tst['label']) ?></button>
                <?php endforeach; ?>
                <?php foreach ($sec['links'] ?? [] as $ln): ?><a class="btn btn--ghost" href="<?= e($ln['url']) ?>" data-keep-label><?= e($ln['label']) ?></a><?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>
    <div class="form-actions"><button class="btn btn--primary" type="submit"><?= icon('check', 18) ?>ذخیره تنظیمات</button></div>
</form>
<?php
$stored = [];
foreach (I::KEYS as $k => $d) {
    if ($d[2] && ($src[$k] ?? '') === 'db' && !empty($secretSet[$k])) {
        $stored[$k] = $d[0];
    }
}
if ($stored): ?>
<section class="card int-tests">
    <details class="int-danger"><summary>حذف کلیدهای ذخیره‌شده</summary>
        <?php foreach ($stored as $k => $l): ?>
        <form method="post" action="/integrations/clear" class="int-danger__row" data-confirm="مقدار ذخیره‌شده حذف شود؟"><?= csrf_field() ?><input type="hidden" name="key" value="<?= e($k) ?>"><span><?= e($l) ?></span><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form>
        <?php endforeach; ?>
    </details>
</section>
<?php endif; ?>
