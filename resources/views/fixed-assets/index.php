<?php use App\Core\Auth; use App\Core\Jalali; $can = Auth::can('accounting.post'); ?>
<section class="stat-grid">
    <article class="stat-card stat-card--c1"><span class="stat-card__label">بهای تمام‌شده (فعال)</span><strong class="stat-card__value"><?= money($cost) ?></strong></article>
    <article class="stat-card stat-card--c3"><span class="stat-card__label">استهلاک انباشته</span><strong class="stat-card__value"><?= money($accum) ?></strong></article>
    <article class="stat-card stat-card--c2"><span class="stat-card__label">ارزش دفتری</span><strong class="stat-card__value"><?= money($cost - $accum) ?></strong></article>
</section>
<section class="card">
    <div class="card__head"><h2>دارایی‌های ثابت</h2>
        <?php if ($can): ?><a class="btn btn--primary btn--sm" href="/fixed-assets/create"><?= icon('plus', 16) ?><span>دارایی جدید</span></a><?php endif; ?></div>
    <?php if ($can): ?>
    <form class="period-bar" method="post" action="/fixed-assets/depreciate" data-confirm="استهلاک تا ماه انتخابی محاسبه و سند قطعی صادر شود؟"><?= csrf_field() ?>
        <div class="field"><label for="jy">سال</label><input class="input input--ltr input--sm" id="jy" name="jy" value="<?= (int) $jy ?>" inputmode="numeric"></div>
        <div class="field"><label for="jm">ماه</label><select class="input input--sm" id="jm" name="jm"><?php foreach (Jalali::MONTHS as $i => $mn): ?><option value="<?= $i + 1 ?>" <?= $i + 1 === (int) $jm ? 'selected' : '' ?>><?= e($mn) ?></option><?php endforeach; ?></select></div>
        <button class="btn btn--c-edit btn--sm" type="submit"><?= icon('play', 16) ?><span>محاسبه و صدور استهلاک</span></button>
    </form>
    <?php endif; ?>
    <?php if (!$rows): ?><p class="empty">دارایی ثابتی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>کد</th><th>نام</th><th>تاریخ تحصیل</th><th class="num">بها</th><th>عمر (ماه)</th><th class="num">استهلاک انباشته</th><th class="num">ارزش دفتری</th><th>وضعیت</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr class="<?= $r['status'] === 'disposed' ? 'is-muted' : '' ?>"><td><?= e($r['code']) ?></td><td><?= e($r['name']) ?></td><td><?= e(jdate($r['acquire_date'])) ?></td>
                <td class="num"><?= money((int) $r['cost']) ?></td><td><?= (int) $r['months'] ?> / <?= (int) $r['life_months'] ?></td>
                <td class="num"><?= money((int) $r['accum']) ?></td><td class="num"><?= money((int) $r['cost'] - (int) $r['accum']) ?></td>
                <td><?= $r['status'] === 'active' ? badge('فعال', 'ok') : badge('واگذارشده', 'bad') ?></td>
                <td class="table__actions"><a class="btn btn--secondary btn--sm" href="/fixed-assets/<?= (int) $r['id'] ?>" title="مشاهده" aria-label="مشاهده"><?= icon('eye', 16) ?></a>
                    <?php \App\Core\View::partial('edit-btn', ['type' => 'fixed_asset', 'row' => $r, 'href' => '/fixed-assets/' . (int) $r['id'] . '/edit', 'perm' => 'accounting.post', 'size' => 'sm']); ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
