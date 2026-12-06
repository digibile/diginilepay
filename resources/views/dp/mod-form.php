<?php
use App\Services\ModuleDefs;
$isEdit = $rec !== null;
$action = '/m/' . $slug . ($isEdit ? '/' . (int) $rec['id'] : '');
$val = static function (array $f) use ($rec, $isEdit): string {
    $col = $f['col'] ?? $f['k'];
    $o = old($f['k'], '');
    if ($o !== '') { return $o; }
    if (!$isEdit) { return (string) ($f['default'] ?? ''); }
    return match ($f['t']) {
        'nc' => (string) ($rec['_nc'] ?? ''),
        'wh' => (string) ($rec['_whc'] ?? ''),
        'date' => $rec[$col] ? \App\Core\Jalali::format((string) $rec[$col]) : '',
        default => (string) ($rec[$col] ?? ''),
    };
};
?>
<form class="card form" method="post" action="<?= e($action) ?>">
    <?= csrf_field() ?>
    <div class="form-grid">
    <?php foreach (ModuleDefs::inputs($def) as $f): $id = 'f_' . $f['k']; $v = $val($f); $req = $f['r'] ? ' required' : ''; ?>
        <div class="field<?= $f['t'] === 'area' ? ' field--wide' : '' ?>"><label for="<?= e($id) ?>"><?= e($f['l']) ?></label>
        <?php if ($f['t'] === 'select'): ?>
            <select class="input" id="<?= e($id) ?>" name="<?= e($f['k']) ?>"<?= $req ?>><?php foreach ($f['o'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $v === (string) $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <?php elseif ($f['t'] === 'wh'): ?>
            <select class="input" id="<?= e($id) ?>" name="<?= e($f['k']) ?>"<?= $req ?>><option value="">— انتخاب —</option><?php foreach ($whs as $w): ?><option value="<?= e($w['code']) ?>"<?= $v === $w['code'] ? ' selected' : '' ?>><?= e($w['name']) ?> (<?= e($w['code']) ?>)</option><?php endforeach; ?></select>
            <?php if (!$whs): ?><small class="hint">ابتدا در <a href="/m/erp-warehouses/create">انبارها</a> یک انبار بسازید.</small><?php endif; ?>
        <?php elseif ($f['t'] === 'area'): ?>
            <textarea class="input" id="<?= e($id) ?>" name="<?= e($f['k']) ?>" rows="3" maxlength="<?= (int) ($f['max'] ?? 500) ?>"><?= e($v) ?></textarea>
        <?php else: $ltr = in_array($f['t'], ['money', 'int', 'pct', 'date', 'nc', 'iban', 'last4', 'expiry', 'key', 'ncode'], true); ?>
            <input class="input<?= $ltr ? ' input--ltr' : '' ?>" id="<?= e($id) ?>" name="<?= e($f['k']) ?>" value="<?= e($v) ?>"<?= $req ?><?= $f['t'] === 'date' ? ' placeholder="1405/09/15"' : '' ?><?= in_array($f['t'], ['money', 'int', 'pct', 'last4'], true) ? ' inputmode="numeric"' : '' ?> maxlength="<?= (int) ($f['max'] ?? 190) ?>">
        <?php endif; ?>
        </div>
    <?php endforeach; ?>
    </div>
    <div class="form__actions">
        <button class="btn btn--primary" type="submit">ذخیره</button>
        <a class="btn btn--ghost" href="/m/<?= e($slug) ?>">بازگشت</a>
    </div>
</form>
