<?php
/**
 * نوار فیلتر فشرده: جست‌وجو + فیلترهای اصلی در یک ردیف، پنل «فیلتر پیشرفته»، چیپ فیلترهای فعال و خروجی.
 * @var \App\Core\ListFilter|null $lf  (یا به‌جای آن $values و $errors)
 * @var string $action
 * @var list<array{key:string,label:string,type:string,options?:array<string,string>,adv?:bool,money?:bool}> $fields
 * type: text | date | money | number | select
 * بدون JS: پنل پیشرفته همیشه باز و دکمه‌ی تغییر وضعیت پنهان است (CSS با کلاس .js).
 */
static $fbSeq = 0;
$fbSeq++;
$fbId = 'fb-adv-' . $fbSeq;
$vals = isset($lf) ? $lf->v : ($values ?? []);
$errs = isset($lf) ? $lf->errors : ($errors ?? []);
$hiddenIn = $hidden ?? [];
$fbQs = static function (array $over) use ($vals): string {
    return http_build_query(array_filter(array_merge($vals, $over), static fn ($x) => $x !== '' && $x !== null));
};
$searchField = null;
$main = [];
$adv = [];
foreach ($fields as $f) {
    if (!empty($f['adv'])) {
        $adv[] = $f;
    } elseif ($searchField === null && ($f['type'] ?? '') === 'text') {
        $searchField = $f;
    } else {
        $main[] = $f;
    }
}
$short = static fn (string $l): string => trim((string) preg_replace('/\s*\(.*\)\s*$/u', '', $l));
$activeChips = [];
$advActive = 0;
foreach ($fields as $f) {
    $k = $f['key'];
    $v = (string) ($vals[$k] ?? '');
    if ($v === '') {
        continue;
    }
    $shown = ($f['type'] === 'select') ? (string) (($f['options'] ?? [])[$v] ?? $v) : $v;
    $activeChips[] = ['key' => $k, 'label' => $short($f['label']), 'value' => $shown];
    if (!empty($f['adv'])) {
        $advActive++;
    }
}
$clearQs = http_build_query(array_filter($hiddenIn, static fn ($x) => $x !== '' && $x !== null));
$clearHref = $action . ($clearQs !== '' ? '?' . $clearQs : '');
$ctl = static function (array $f) use ($vals): void {
    $k = $f['key'];
    $val = (string) ($vals[$k] ?? '');
    $type = $f['type'] ?? 'text';
    $sel = $type === 'select';
    echo '<label class="fb-ctl' . ($sel ? ' fb-ctl--select' : ' fb-ctl--input') . ($val !== '' ? ' is-set' : '') . '" for="f_' . e($k) . '"><span class="fb-ctl__lab">' . e($f['label']) . '</span>';
    if ($sel) {
        echo '<select id="f_' . e($k) . '" name="' . e($k) . '" data-autosubmit><option value="">همه</option>';
        foreach (($f['options'] ?? []) as $ov => $ol) {
            echo '<option value="' . e($ov) . '"' . ((string) $ov === $val ? ' selected' : '') . '>' . e($ol) . '</option>';
        }
        echo '</select>';
    } else {
        $ph = $type === 'date' ? ' placeholder="1405/01/01"' : '';
        $money = $type === 'money' ? ' data-money inputmode="numeric"' : '';
        $ltr = $type === 'text' ? '' : ' dir="ltr"';
        echo '<input id="f_' . e($k) . '" name="' . e($k) . '" value="' . e($val) . '"' . $ph . $money . $ltr . ' autocomplete="off">';
    }
    echo '</label>';
};
?>
<form class="filter-bar" method="get" action="<?= e($action) ?>" data-filter-bar>
    <?php foreach ($hiddenIn as $hk => $hv): ?><input type="hidden" name="<?= e($hk) ?>" value="<?= e($hv) ?>"><?php endforeach; ?>
    <div class="filter-bar__row">
        <?php if ($searchField): ?>
            <label class="fb-search<?= ($vals[$searchField['key']] ?? '') !== '' ? ' is-set' : '' ?>" for="f_<?= e($searchField['key']) ?>">
                <?= icon('search', 16) ?>
                <input id="f_<?= e($searchField['key']) ?>" name="<?= e($searchField['key']) ?>" value="<?= e($vals[$searchField['key']] ?? '') ?>" placeholder="<?= e($searchField['label']) ?>" aria-label="<?= e($searchField['label']) ?>" autocomplete="off" data-filter-search>
                <kbd class="fb-search__key" aria-hidden="true">/</kbd>
            </label>
        <?php endif; ?>
        <?php foreach ($main as $f) { $ctl($f); } ?>
        <?php if ($adv): ?>
            <button class="fb-toggle<?= $advActive ? ' is-set' : '' ?>" type="button" data-filter-toggle aria-expanded="<?= $advActive ? 'true' : 'false' ?>" aria-controls="<?= e($fbId) ?>">
                <svg class="icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h10M18 7h2M4 17h2M10 17h10"/><circle cx="16" cy="7" r="2"/><circle cx="8" cy="17" r="2"/></svg>
                <span>فیلتر پیشرفته</span>
                <?php if ($advActive): ?><b class="fb-toggle__n"><?= (int) $advActive ?></b><?php endif; ?>
            </button>
        <?php endif; ?>
        <div class="filter-bar__actions">
            <button class="btn btn--primary btn--sm" type="submit"><?= icon('search', 16) ?><span>اعمال فیلتر</span></button>
            <?php if (!empty($csv)): ?>
                <span class="fb-export" role="group" aria-label="خروجی">
                    <a class="fb-export__btn" href="<?= e($action . '?' . $fbQs(['format' => 'csv'])) ?>" title="دریافت خروجی CSV"><?= icon('download', 14) ?><span>CSV</span></a>
                    <a class="fb-export__btn" href="<?= e($action . '?' . $fbQs(['format' => 'xlsx'])) ?>" title="دریافت خروجی Excel"><?= icon('download', 14) ?><span>Excel</span></a>
                </span>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($adv): ?>
        <div class="filter-bar__panel<?= $advActive ? ' is-open' : '' ?>" id="<?= e($fbId) ?>">
            <div class="filter-bar__grid">
                <?php foreach ($adv as $f):
                    $k = $f['key']; $val = (string) ($vals[$k] ?? ''); ?>
                    <div class="field"><label for="f_<?= e($k) ?>"><?= e($f['label']) ?></label>
                    <?php if ($f['type'] === 'select'): ?>
                        <select class="input input--sm" id="f_<?= e($k) ?>" name="<?= e($k) ?>"><option value="">همه</option>
                            <?php foreach (($f['options'] ?? []) as $ov => $ol): ?><option value="<?= e($ov) ?>"<?= (string) $ov === $val ? ' selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
                        </select>
                    <?php else: ?>
                        <input class="input input--sm<?= $f['type'] === 'text' ? '' : ' input--ltr' ?>" id="f_<?= e($k) ?>" name="<?= e($k) ?>" value="<?= e($val) ?>"<?= $f['type'] === 'date' ? ' placeholder="1405/01/01"' : '' ?><?= $f['type'] === 'money' ? ' data-money' : '' ?>>
                    <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
    <?php if ($activeChips): ?>
        <div class="filter-chips" aria-label="فیلترهای فعال">
            <?php foreach ($activeChips as $c): ?>
                <a class="chip" href="<?= e($action . '?' . $fbQs([$c['key'] => '', 'page' => ''])) ?>" title="حذف این فیلتر"><span class="chip__k"><?= e($c['label']) ?>:</span> <b class="chip__v"><?= e($c['value']) ?></b><svg class="icon" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg></a>
            <?php endforeach; ?>
            <a class="chip-clear filter-bar__clear" href="<?= e($clearHref) ?>">پاک‌کردن</a>
        </div>
    <?php endif; ?>
</form>
<?php foreach ($errs as $er): ?><p class="neg"><?= e($er) ?></p><?php endforeach; ?>
