<?php use App\Core\Auth; use App\Core\Jalali; ?>
<section class="card">
    <div class="card__head"><h2><?= e($a['code']) ?> — <?= e($a['name']) ?></h2><?= $a['status'] === 'active' ? badge('فعال', 'ok') : badge('واگذارشده', 'bad') ?>
        <a class="btn btn--c-print btn--sm" href="/fixed-assets/<?= (int) $a['id'] ?>/print" target="_blank" rel="noopener"><?= icon('printer', 16) ?><span>چاپ</span></a>
        <?php \App\Core\View::partial('edit-btn', ['type' => 'fixed_asset', 'row' => $a, 'href' => '/fixed-assets/' . (int) $a['id'] . '/edit', 'perm' => 'accounting.post', 'size' => 'sm']); ?></div>
    <dl class="journal-facts">
        <div><dt>تاریخ تحصیل</dt><dd><?= e(jdate($a['acquire_date'])) ?></dd></div>
        <div><dt>بهای تمام‌شده</dt><dd><?= money((int) $a['cost']) ?></dd></div>
        <div><dt>ارزش باقیمانده</dt><dd><?= money((int) $a['salvage']) ?></dd></div>
        <div><dt>عمر مفید</dt><dd><?= (int) $a['life_months'] ?> ماه</dd></div>
        <div><dt>استهلاک انباشته</dt><dd><?= money((int) $accum) ?></dd></div>
        <div><dt>ارزش دفتری</dt><dd><?= money((int) $a['cost'] - (int) $accum) ?></dd></div>
        <div><dt>حساب دارایی</dt><dd><?= e($ac[0]['code'] . ' · ' . $ac[0]['name']) ?></dd></div>
        <div><dt>استهلاک انباشته (حساب)</dt><dd><?= e($ac[1]['code'] . ' · ' . $ac[1]['name']) ?></dd></div>
        <div><dt>هزینه‌ی استهلاک (حساب)</dt><dd><?= e($ac[2]['code'] . ' · ' . $ac[2]['name']) ?></dd></div>
        <?php if ($a['status'] === 'disposed'): ?><div><dt>تاریخ واگذاری</dt><dd><?= e(jdate($a['disposed_at'])) ?></dd></div><div><dt>سند واگذاری</dt><dd><?= $disposeEntry ? '<a href="/journal/' . (int) $disposeEntry['id'] . '">#' . (int) $disposeEntry['entry_no'] . '</a>' : '—' ?></dd></div><?php endif; ?>
    </dl>
</section>
<section class="card">
    <div class="card__head"><h2>جدول استهلاک ثبت‌شده</h2></div>
    <?php if (!$deps): ?><p class="empty">هنوز استهلاکی صادر نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>دوره</th><th class="num">مبلغ</th><th>سند</th></tr></thead><tbody>
        <?php foreach ($deps as $d): $y = intdiv((int) $d['period'], 12); $m = (int) $d['period'] % 12; ?>
        <tr><td><?= e(Jalali::MONTHS[$m] . ' ' . $y) ?></td><td class="num"><?= money((int) $d['amount']) ?></td><td><?= $d['entry_id'] ? '<a href="/journal/' . (int) $d['entry_id'] . '">#' . (int) $d['entry_no'] . '</a>' : '—' ?></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</section>
<?php if ($a['status'] === 'active' && Auth::can('accounting.post')): ?>
<form class="card form" method="post" action="/fixed-assets/<?= (int) $a['id'] ?>/dispose" data-confirm="دارایی واگذار و سند قطعی صادر شود؟">
    <?= csrf_field() ?>
    <div class="card__head"><h2>واگذاری / فروش</h2></div>
    <div class="form-grid">
        <div class="field"><label for="disposed_at">تاریخ واگذاری</label><input class="input input--ltr" id="disposed_at" name="disposed_at" value="<?= e(Jalali::format(date('Y-m-d'))) ?>" required></div>
        <div class="field"><label for="price">قیمت فروش (ریال؛ صفر = اسقاط)</label><input class="input input--ltr" id="price" name="price" value="0" inputmode="numeric"></div>
        <div class="field"><label for="cash_account_id">حساب دریافت وجه</label><select class="input" id="cash_account_id" name="cash_account_id"><?php foreach ($disposeAccounts as $x): if ($x['type'] !== 'asset') { continue; } ?><option value="<?= (int) $x['id'] ?>" <?= $x['code'] === '1101' ? 'selected' : '' ?>><?= e($x['code'] . ' · ' . $x['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="gl_account_id">حساب سود/زیان واگذاری</label><select class="input" id="gl_account_id" name="gl_account_id"><?php foreach ($disposeAccounts as $x): if (!in_array($x['type'], ['revenue', 'expense'], true)) { continue; } ?><option value="<?= (int) $x['id'] ?>"><?= e($x['code'] . ' · ' . $x['name']) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form__actions"><button class="btn btn--danger" type="submit"><?= icon('check', 18) ?><span>ثبت واگذاری</span></button></div>
</form>
<?php endif; ?>
