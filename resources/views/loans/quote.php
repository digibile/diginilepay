<section class="hub">
    <header class="hub__head"><h2>مبلغ تسویه آتی</h2><span class="hub__sub">وام #<?= fa($loan['id']) ?> · محاسبه برای امروز <?= jdate($today) ?></span>
        <nav class="hub__links"><a class="btn btn--sm btn--c-print" href="/customers/<?= (int) $loan['customer_id'] ?>/loans" data-modal><?= icon('arrow-right', 16) ?><span>بازگشت</span></a></nav></header>
    <?php if (!$q || $q['total'] <= 0): ?><p class="empty">قسط بازی برای تسویه وجود ندارد.</p><?php else: ?>
    <div class="info-cards">
        <div class="is-ok"><span>مبلغ تسویه امروز</span><strong><?= money($q['total']) ?></strong></div>
        <div><span>جریمه‌ی دیرکرد</span><strong><?= money($q['fees']) ?></strong></div>
        <div><span>سود بخشوده‌شده‌ی آینده</span><strong><?= money($q['waived']) ?></strong></div>
    </div>
    <div class="table-wrap"><table class="table"><thead><tr><th>قسط</th><th class="num">مانده در تسویه</th><th>نوع</th></tr></thead><tbody>
    <?php foreach ($q['rows'] as $r): ?><tr><td><?= fa($r['seq']) ?></td><td class="num"><?= money($r['remaining']) ?></td><td><?= $r['future'] ? 'آینده (بدون سود)' : 'سررسیدشده' ?></td></tr><?php endforeach; ?></tbody></table></div>
    <p class="hint">این صفحه فقط محاسبه است؛ تسویه از صفحه‌ی وام انجام می‌شود.</p>
    <?php endif; ?>
</section>
