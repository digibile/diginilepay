<?php use App\Core\Auth; use App\Modules\Finance\VatController as V;
$net = $sum['sale'][1] - $sum['purchase'][1]; ?>
<section class="stat-grid">
    <article class="stat-card stat-card--c2"><span class="stat-card__label">مالیات فروش (دریافتی)</span><strong class="stat-card__value"><?= money($sum['sale'][1]) ?></strong></article>
    <article class="stat-card stat-card--c3"><span class="stat-card__label">مالیات خرید (قابل کسر)</span><strong class="stat-card__value"><?= money($sum['purchase'][1]) ?></strong></article>
    <article class="stat-card <?= $net > 0 ? 'stat-card--bad' : 'stat-card--c1' ?>"><span class="stat-card__label"><?= $net >= 0 ? 'مالیات قابل پرداخت' : 'مالیات قابل استرداد/انتقالی' ?></span><strong class="stat-card__value"><?= money(abs($net)) ?></strong></article>
</section>
<section class="card">
    <div class="card__head"><h2>مالیات بر ارزش افزوده</h2>
        <button class="btn btn--c-print btn--sm" type="button" data-print><?= icon('printer', 16) ?><span>چاپ</span></button>
        <?php if (Auth::can('accounting.post')): ?><a class="btn btn--c-edit btn--sm" href="/vat/create?kind=sale"><?= icon('plus', 16) ?><span>فاکتور فروش</span></a><a class="btn btn--primary btn--sm" href="/vat/create?kind=purchase"><?= icon('plus', 16) ?><span>فاکتور خرید</span></a><?php endif; ?></div>
    <form class="period-bar" method="get" action="/vat">
        <div class="field"><label for="jy">سال</label><input class="input input--ltr input--sm" id="jy" name="jy" value="<?= (int) $jy ?>" inputmode="numeric"></div>
        <div class="field"><label for="season">دوره</label><select class="input input--sm" id="season" name="season"><option value="0">کل سال</option><?php foreach ([1 => 'بهار', 2 => 'تابستان', 3 => 'پاییز', 4 => 'زمستان'] as $k => $l): ?><option value="<?= $k ?>" <?= $season === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn--primary btn--sm" type="submit"><span>نمایش</span></button>
    </form>
    <div class="table-wrap"><table class="table"><thead><tr><th>نوع</th><th class="num">جمع مبلغ قبل از مالیات</th><th class="num">مالیات</th><th class="num">جمع کل</th></tr></thead><tbody>
        <?php foreach (V::KINDS as $k => $l): ?><tr><td><?= e($l) ?></td><td class="num"><?= money($sum[$k][0]) ?></td><td class="num"><?= money($sum[$k][1]) ?></td><td class="num"><?= money($sum[$k][2]) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php if (!$rows): ?><p class="empty">فاکتوری در این دوره ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>شماره</th><th>نوع</th><th>تاریخ</th><th>طرف حساب</th><th class="num">قبل از مالیات</th><th class="num">مالیات</th><th class="num">جمع</th><th>وضعیت</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr class="<?= $r['status'] === 'cancelled' ? 'is-muted' : '' ?>"><td>#<?= (int) $r['inv_no'] ?></td><td><?= badge(V::KINDS[$r['kind']], $r['kind'] === 'sale' ? 'ok' : 'warn') ?></td><td><?= e(jdate($r['inv_date'])) ?></td><td><?= e($r['party']) ?></td>
                <td class="num"><?= money((int) $r['base_amount']) ?></td><td class="num"><?= money((int) $r['vat_amount']) ?></td><td class="num"><?= money((int) $r['total_amount']) ?></td>
                <td><?= $r['status'] === 'posted' ? badge('ثبت‌شده', 'ok') : badge('باطل', 'bad') ?></td>
                <td class="table__actions"><a class="btn btn--secondary btn--sm" href="/vat/<?= (int) $r['id'] ?>" title="مشاهده" aria-label="مشاهده"><?= icon('eye', 16) ?></a>
                    <?php \App\Core\View::partial('edit-btn', ['type' => 'vat_invoice', 'row' => $r, 'href' => '/vat/' . (int) $r['id'], 'perm' => 'accounting.post', 'size' => 'sm']); ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
    <p class="hint">این گزارش خلاصه‌ی فاکتورهای ثبت‌شده در این سیستم است و جایگزین ارسال اظهارنامه در سامانه‌ی مؤدیان نیست.</p>
</section>
