<?php /** @var array $cat @var string $prov @var ?array $acct @var array $vals @var array $filters */
use App\Services\Gateway\GatewayCatalog as G;
$edit = $acct !== null;
?>
<?php if ($prov === ''): ?>
<section class="card">
    <div class="card__head"><h2>انتخاب درگاه</h2><a class="btn btn--ghost btn--sm" href="/payment-gateways" data-keep-label>بازگشت</a></div>
    <form class="gw-filter" method="get" action="/payment-gateways/new" data-keep-label>
        <input class="input" type="search" name="q" placeholder="جستجو: زرین‌پال، سپ، دیجی‌پی، Stripe…" aria-label="جستجو" value="<?= e($filters['q']) ?>">
        <select class="input" name="g" aria-label="دسته"><option value="">همه‌ی دسته‌ها</option><?php foreach (G::GROUPS as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['g'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <button class="btn btn--secondary btn--sm" type="submit" data-keep-label>فیلتر</button>
    </form>
    <?php foreach (G::GROUPS as $gk => $gl): if ($filters['g'] !== '' && $filters['g'] !== $gk) { continue; }
        $items = array_filter($cat, static fn ($p, $c) => $p['group'] === $gk && $c !== 'sandbox' && ($filters['q'] === '' || mb_stripos($p['label'], $filters['q']) !== false), ARRAY_FILTER_USE_BOTH);
        if (!$items) { continue; } ?>
    <h3 class="gw-group"><?= e($gl) ?> <small class="muted">(<?= fa((string) count($items)) ?>)</small></h3>
    <div class="gw-tiles">
        <?php foreach ($items as $c => $p): ?>
        <a class="gw-tile" href="/payment-gateways/new?provider=<?= e($c) ?>"><?= G::badge($p['color'], $p['abbr'], 40) ?><span><strong><?= e($p['label']) ?></strong><small><?= $p['status'] === 'implemented' ? 'درایور آماده' : 'فقط تعریف' ?></small></span></a>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <?php if (\App\Core\Env::get('APP_ENV') === 'local'): ?><p><a href="/payment-gateways/new?provider=sandbox">درگاه آزمایشی داخلی (فقط توسعه)</a></p><?php endif; ?>
</section>
<?php else: $p = $cat[$prov]; $bankSel = $edit ? (string) ($acct['bank'] ?: 'other') : (string) ($p['bank'] ?? 'other'); ?>
<section class="card">
    <div class="card__head"><h2><?= $edit ? 'ویرایش: ' . e($acct['label']) : 'درگاه جدید: ' . e($p['label']) ?></h2><a class="btn btn--ghost btn--sm" href="/payment-gateways" data-keep-label>بازگشت</a></div>
    <?php if ($p['status'] !== 'implemented'): ?><p class="notice notice--warning">درایور این درگاه هنوز نوشته نشده است؛ کلیدها فقط ذخیره می‌شود و تا آماده‌شدن درایور نمی‌تواند پرداخت بگیرد. نام فیلدها طبق الگوی رایج است و باید با مستندات رسمی تطبیق داده شود.</p><?php endif; ?>
    <form class="form-grid" method="post" enctype="multipart/form-data" action="<?= $edit ? '/payment-gateways/' . (int) $acct['id'] : '/payment-gateways' ?>" novalidate>
        <?= csrf_field() ?><input type="hidden" name="provider" value="<?= e($prov) ?>">
        <label class="field"><span>نام نمایشی (به مشتری نشان داده می‌شود)</span><input class="input" name="label" maxlength="80" required value="<?= e($edit ? $acct['label'] : (old('label') ?: $p['label'])) ?>"></label>
        <label class="field"><span>بانک (برای لوگو)</span>
            <select class="input" name="bank" data-gw-bank>
                <?php foreach (G::BANKS as $bc => [$bl, $col, $ab]): ?><option value="<?= e($bc) ?>" data-color="<?= e($col) ?>" data-abbr="<?= e($ab) ?>"<?= $bankSel === $bc ? ' selected' : '' ?>><?= e($bl) ?></option><?php endforeach; ?>
            </select>
            <small class="hint">مثلاً «سپ» را برای ترمینال بانک رفاه تعریف کنید و «رفاه» را انتخاب کنید.</small></label>
        <div class="field"><span>پیش‌نمایش لوگو</span><div class="gw-preview" data-gw-preview><?= $edit ? gw_logo($acct + ['company_id' => $acct['company_id'] ?? 0], 56) : G::badge($p['color'], $p['abbr'], 56) ?></div></div>
        <label class="field"><span>لوگوی رسمی (PNG/JPG/WebP، اختیاری)</span><input class="input" type="file" name="logo" accept="image/png,image/jpeg,image/webp">
            <small class="hint">بدون آپلود، نشان رنگی بانک نمایش داده می‌شود (لوگوی رسمی نیست). لوگوی رسمی را خودتان از بانک بگیرید و اینجا بارگذاری کنید.</small>
            <?php if ($edit): ?><label class="check"><input type="checkbox" name="remove_logo" value="1"> حذف لوگوی آپلودشده</label><?php endif; ?></label>
        <?php foreach ($p['fields'] as $k => [$lab, $secret]): ?>
        <label class="field"><span><?= e($lab) ?></span><input class="input input--ltr" name="f[<?= e($k) ?>]" autocomplete="off"<?= $secret ? ' type="password"' : '' ?> placeholder="<?= $edit && in_array($k, $vals, true) ? '•••••• (برای نگه‌داشتن مقدار قبلی خالی بگذارید)' : '' ?>"></label>
        <?php endforeach; ?>
        <?php if ($p['sandbox']): ?><label class="check field--wide"><input type="checkbox" name="sandbox" value="1"<?= $edit && (int) $acct['sandbox'] === 1 ? ' checked' : '' ?>> حالت آزمایشی (sandbox)</label><?php endif; ?>
        <label class="field"><span>ترتیب نمایش (کمتر = بالاتر)</span><input class="input input--ltr" name="sort_order" inputmode="numeric" maxlength="3" value="<?= e($edit ? (string) $acct['sort_order'] : '100') ?>"></label>
        <label class="field field--wide"><span>یادداشت (اختیاری)</span><input class="input" name="note" maxlength="200" value="<?= e($edit ? (string) $acct['note'] : '') ?>"></label>
        <button class="btn btn--primary" type="submit"><?= $edit ? 'ذخیره' : 'ثبت درگاه' ?></button>
    </form>
</section>
<?php endif; ?>
