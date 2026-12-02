<?php /** @var array $s @var list<array> $orders @var string $company */ ?>
<section class="card statement">
    <div class="card__head"><h2>صورتحساب تسویه #<?= fa((string) $s['id']) ?></h2>
        <a class="btn btn--ghost btn--sm" href="/settlements/<?= (int) $s['id'] ?>/export"><?= icon('download', 16) ?><span>خروجی CSV</span></a></div>
    <dl class="statement__facts">
        <div><dt>شرکت</dt><dd><?= e($company) ?></dd></div>
        <div><dt>فروشنده</dt><dd><a href="/merchants/<?= (int) $s['merchant_id'] ?>"><?= e($s['merchant_name']) ?></a></dd></div>
        <div><dt>تاریخ تسویه</dt><dd><?= jdate($s['created_at'], true) ?></dd></div>
        <div><dt>ثبت‌کننده</dt><dd><?= e($s['creator']) ?></dd></div>
        <div><dt>نرخ کارمزد فعلی</dt><dd><?= fa((string) $s['commission_percent']) ?>٪ <small class="muted">(کارمزد هر سفارش در زمان ثبت آن قفل شده است)</small></dd></div>
    </dl>
    <div class="table-wrap"><table class="table"><thead><tr><th>سفارش</th><th>تاریخ</th><th>مشتری</th><th>ناخالص</th><th>کارمزد</th><th>خالص</th></tr></thead><tbody>
    <?php foreach ($orders as $o): ?><tr><td><a href="/orders/<?= (int) $o['id'] ?>">#<?= fa((string) $o['id']) ?></a></td><td><?= jdate($o['created_at']) ?></td><td><?= e($o['full_name']) ?></td><td><?= money((int) $o['total']) ?></td><td><?= money((int) $o['commission_amount']) ?></td><td><?= money((int) $o['total'] - (int) $o['commission_amount']) ?></td></tr>
    <?php endforeach; ?></tbody>
    <tfoot><tr><th colspan="3">جمع (<?= num((int) $s['orders_count']) ?> سفارش)</th><th><?= money((int) $s['gross_amount']) ?></th><th><?= money((int) $s['commission_amount']) ?></th><th><?= money((int) $s['net_amount']) ?></th></tr></tfoot></table></div>
</section>
