<?php $stl = ['paid' => ['پرداخت‌شده', 'ok'], 'due' => ['در انتظار', 'muted'], 'partial' => ['پرداخت ناقص', 'warn']]; $today = date('Y-m-d'); ?>
<h1 class="portal-title">تسهیلات #<?= fa((string) $l['id']) ?> <?= status_badge('loan', (string) $l['status']) ?></h1>
<p class="portal-links"><a class="btn btn--ghost btn--sm" href="/portal">بازگشت به حساب</a></p>
<section class="card"><dl class="loan-facts">
    <div><dt>طرح</dt><dd><?= e($l['plan_name']) ?></dd></div>
    <div><dt>اصل تسهیلات</dt><dd><?= money((int) $l['principal']) ?></dd></div>
    <div><dt>نرخ سالانه</dt><dd><?= fa((float) $l['annual_rate_percent']) ?>٪</dd></div>
    <div><dt>مدت</dt><dd><?= fa((string) $l['months']) ?> ماه</dd></div>
    <div><dt>مجموع بازپرداخت</dt><dd><?= money((int) $l['total_payable']) ?></dd></div>
    <div><dt>تاریخ درخواست</dt><dd><?= jdate($l['created_at']) ?></dd></div>
</dl></section>
<section class="card">
    <header class="card__head"><h2>جدول اقساط</h2></header>
    <?php if (!$sched): ?><p class="portal-empty">جدول اقساط پس از تأیید تسهیلات ساخته می‌شود.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>قسط</th><th>سررسید</th><th>اصل</th><th>سود</th><th>مبلغ</th><th>پرداخت‌شده</th><th>وضعیت</th></tr></thead><tbody>
    <?php foreach ($sched as $r): $late = $r['status'] !== 'paid' && $r['due_date'] < $today; [$lb, $tn] = $late ? ['معوق', 'danger'] : ($stl[$r['status']] ?? [$r['status'], 'muted']); ?>
        <tr><td><?= fa((string) $r['seq']) ?></td><td><?= jdate($r['due_date']) ?></td><td><?= money((int) $r['principal_part']) ?></td><td><?= money((int) $r['interest_part']) ?></td><td><?= money((int) $r['amount']) ?></td><td><?= money((int) $r['paid_amount']) ?></td><td><span class="badge badge--<?= $tn ?>"><?= e($lb) ?></span></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
