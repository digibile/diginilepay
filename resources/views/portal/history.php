<?php $tl = ['topup' => 'شارژ کیف پول', 'installment' => 'پرداخت قسط', 'order' => 'خرید', 'refund' => 'بازگشت وجه']; ?>
<h1 class="portal-title">گردش حساب و پرداخت‌ها</h1>
<p class="portal-links"><a class="btn btn--ghost btn--sm" href="/portal">بازگشت به حساب</a></p>
<section class="card"><header class="card__head"><h2>گردش کیف پول</h2></header>
<?php if (!$wallet): ?><p class="portal-empty">تراکنشی ثبت نشده است.</p><?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>تاریخ</th><th>نوع</th><th>مبلغ</th><th>مانده</th></tr></thead><tbody>
<?php foreach ($wallet as $w): ?><tr><td><?= jdate($w['created_at'], true) ?></td><td><?= e($tl[$w['type']] ?? $w['type']) ?></td><td><?= money((int) $w['amount']) ?></td><td><?= money((int) $w['balance_after']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
<section class="card"><header class="card__head"><h2>پرداخت‌های آنلاین</h2></header>
<?php if (!$payments): ?><p class="portal-empty">پرداختی ثبت نشده است.</p><?php else: ?><div class="table-wrap"><table class="table"><thead><tr><th>تاریخ</th><th>نوع</th><th>مبلغ</th><th>وضعیت</th><th>کد پیگیری</th></tr></thead><tbody>
<?php foreach ($payments as $p): ?><tr><td><?= jdate($p['paid_at'] ?: $p['created_at'], true) ?></td><td><?= e($tl[$p['kind']] ?? $p['kind']) ?></td><td><?= money((int) $p['amount']) ?></td><td><?= e(\App\Services\PaymentLinkService::STATUS_LABELS[$p['status']] ?? $p['status']) ?></td><td class="ltr"><?= e((string) ($p['ref_id'] ?? '—')) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
