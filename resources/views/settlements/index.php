<?php /** @var array $rows @var array $pg @var array $sum @var array $merchants @var int $merchant */ ?>
<section class="stat-grid">
    <?= stat_card(['label' => 'جمع فروش تسویه‌شده', 'value' => money_unit((int) $sum['gross']), 'icon' => 'cart', 'tone' => 'c1']) ?>
    <?= stat_card(['label' => 'کارمزد پلتفرم', 'value' => money_unit((int) $sum['comm']), 'icon' => 'scale', 'tone' => 'c3']) ?>
    <?= stat_card(['label' => 'پرداخت‌شده به فروشندگان', 'value' => money_unit((int) $sum['net']), 'icon' => 'banknote', 'tone' => 'c5']) ?>
</section>
<section class="card">
    <div class="card__head"><h2>تسویه فروشندگان</h2></div>
    <form class="set-filter" method="get" action="/settlements">
        <select class="input" name="merchant" aria-label="فروشنده"><option value="0">همه‌ی فروشندگان</option>
            <?php foreach ($merchants as $m): ?><option value="<?= (int) $m['id'] ?>"<?= $merchant === (int) $m['id'] ? ' selected' : '' ?>><?= e($m['name']) ?></option><?php endforeach; ?></select>
        <button class="btn btn--ghost btn--sm" type="submit">اعمال</button>
    </form>
    <?php if (!$rows): ?><p class="empty">تسویه‌ای ثبت نشده است. از صفحه‌ی هر فروشنده می‌توانید تسویه ثبت کنید.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>شماره</th><th>فروشنده</th><th>تاریخ</th><th>سفارش</th><th>ناخالص</th><th>کارمزد</th><th>خالص</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $s): ?><tr><td>#<?= fa((string) $s['id']) ?></td><td><a href="/merchants/<?= (int) $s['merchant_id'] ?>"><?= e($s['merchant_name']) ?></a></td><td><?= jdate($s['created_at'], true) ?></td><td><?= num((int) $s['orders_count']) ?></td><td><?= money((int) $s['gross_amount']) ?></td><td><?= money((int) $s['commission_amount']) ?></td><td><?= money((int) $s['net_amount']) ?></td><td><a class="btn btn--ghost btn--sm" href="/settlements/<?= (int) $s['id'] ?>">صورتحساب</a></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
    <?php endif; ?>
</section>
