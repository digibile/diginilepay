<?php use App\Core\Auth; use App\Modules\Finance\TreasuryController as T;
$can = Auth::can('accounting.post'); ?>
<section class="stat-grid">
    <article class="stat-card stat-card--c2"><span class="stat-card__label">جمع دریافت‌ها</span><strong class="stat-card__value"><?= money($receipts) ?></strong></article>
    <article class="stat-card stat-card--c3"><span class="stat-card__label">جمع پرداخت‌ها</span><strong class="stat-card__value"><?= money($payments) ?></strong></article>
    <article class="stat-card stat-card--c1"><span class="stat-card__label">خالص</span><strong class="stat-card__value"><?= money($receipts - $payments) ?></strong></article>
</section>
<section class="card">
    <div class="card__head"><h2>دریافت و پرداخت</h2>
        <?php if ($can): ?><a class="btn btn--c-edit btn--sm" href="/treasury/create?kind=receipt"><?= icon('plus', 16) ?><span>دریافت جدید</span></a><a class="btn btn--primary btn--sm" href="/treasury/create?kind=payment"><?= icon('plus', 16) ?><span>پرداخت جدید</span></a><?php endif; ?></div>
    <nav class="tabs"><a class="tabs__link<?= $kind === '' ? ' is-active' : '' ?>" href="/treasury">همه</a>
        <?php foreach (T::KINDS as $k => $l): ?><a class="tabs__link<?= $kind === $k ? ' is-active' : '' ?>" href="/treasury?kind=<?= e($k) ?>"><?= e($l) ?></a><?php endforeach; ?></nav>
    <?php if (!$rows): ?><p class="empty">سندی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>شماره</th><th>نوع</th><th>تاریخ</th><th>طرف حساب</th><th>روش</th><th>حساب مقابل</th><th class="num">مبلغ</th><th>وضعیت</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr class="<?= $r['status'] === 'cancelled' ? 'is-muted' : '' ?>">
                <td>#<?= (int) $r['doc_no'] ?></td><td><?= badge(T::KINDS[$r['kind']], $r['kind'] === 'receipt' ? 'ok' : 'warn') ?></td><td><?= e(jdate($r['doc_date'])) ?></td>
                <td><?= e($r['party']) ?></td><td><?= e(T::METHODS[$r['method']] ?? $r['method']) ?></td><td><?= e($r['counter_name']) ?></td>
                <td class="num"><?= money((int) $r['amount']) ?></td>
                <td><?= $r['status'] === 'posted' ? badge('ثبت‌شده', 'ok') : badge('باطل', 'bad') ?></td>
                <td class="table__actions"><a class="btn btn--secondary btn--sm" href="/treasury/<?= (int) $r['id'] ?>" title="مشاهده" aria-label="مشاهده"><?= icon('eye', 16) ?></a>
                    <?php \App\Core\View::partial('edit-btn', ['type' => 'treasury', 'row' => $r, 'href' => '/treasury/' . (int) $r['id'], 'perm' => 'accounting.post', 'size' => 'sm']); ?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
