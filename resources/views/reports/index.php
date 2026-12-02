<p class="rc-link"><a class="btn btn--secondary btn--sm" href="/report-center"><?= icon('chart', 16) ?><span>مرکز گزارش‌ها (گزارش‌های تفصیلی با خروجی Excel)</span></a></p>
<section class="stat-grid">
    <?= stat_card(['label' => 'وصولی 6 ماه اخیر', 'value' => money_unit((int) $monthlyTotal), 'icon' => 'banknote', 'tone' => 'c5']) ?>
    <?php foreach (['pending' => ['در انتظار تأیید', 'c3', 'clipboard'], 'active' => ['تسهیلات فعال', 'c2', 'file-text'], 'closed' => ['تسویه‌شده', 'c6', 'check'], 'rejected' => ['ردشده', 'c4', 'alert']] as $k => [$label, $tone, $ic]): ?>
        <?= stat_card(['label' => $label, 'value' => num((int) ($portfolio[$k]['count'] ?? 0)), 'icon' => $ic, 'tone' => $tone, 'sub' => money((int) ($portfolio[$k]['principal'] ?? 0)), 'href' => '/loans?status=' . $k, 'perm' => 'loans.view']) ?>
    <?php endforeach; ?>
</section>
<div class="report-grid">
    <section class="card"><div class="card__head"><h2>وصولی ماهانه</h2></div><?= $monthlyChart ?></section>
    <section class="card">
        <div class="card__head"><h2>سن مطالبات معوق</h2><span class="card__actions"><a class="btn btn--secondary btn--sm" href="/reports/overdue.csv"><?= icon('download', 16) ?><span>CSV</span></a> <a class="btn btn--secondary btn--sm" href="/reports/overdue.csv?format=xlsx"><?= icon('download', 16) ?><span>Excel</span></a></span></div>
        <?= $agingChart ?>
    </section>
</div>
<div class="report-grid">
    <section class="card"><div class="card__head"><h2>مشتری جدید در ماه</h2></div><?= $growthCustomers ?></section>
    <section class="card"><div class="card__head"><h2>مبلغ تسهیلات ثبت‌شده در ماه (ریال)</h2></div><?= $growthLoans ?></section>
</div>
<section class="card">
    <div class="card__head"><h2>پراکندگی مشتریان</h2></div>
    <p class="hint">نرخ تأیید تسهیلات: <strong><?= $mix['decided'] > 0 ? fa((string) round($mix['approved'] / $mix['decided'] * 100)) . '٪' : '—' ?></strong> (از <?= num($mix['decided']) ?> درخواست تصمیم‌گرفته‌شده)
        · میانگین درآمد ماهانه‌ی اعلام‌شده: <strong><?= $mix['income_avg'] > 0 ? money($mix['income_avg']) : '—' ?></strong>
        <?php foreach ($mix['types'] as $t): ?> · <?= $t['customer_type'] === 'legal' ? 'حقوقی' : 'حقیقی' ?>: <strong><?= num((int) $t['cnt']) ?></strong><?php endforeach; ?></p>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>استان</th><th>تعداد مشتری</th><th>مجموع سقف اعتبار</th></tr></thead>
        <tbody><?php foreach ($mix['provinces'] as $p): ?>
            <tr><td><?= $p['province'] === 'نامشخص' ? e($p['province']) : '<a href="/customers?province=' . rawurlencode($p['province']) . '">' . e($p['province']) . '</a>' ?></td><td><?= num((int) $p['cnt']) ?></td><td><?= money((int) $p['credit']) ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
</section>
<section class="card">
    <div class="card__head"><h2>بدهکاران معوق برتر</h2></div>
    <?php if (!$debtors): ?><p class="empty">قسط معوقی وجود ندارد.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>مشتری</th><th>اقساط معوق</th><th>مبلغ معوق</th></tr></thead>
        <tbody><?php foreach ($debtors as $d): ?>
            <tr><td><a href="/customers/<?= (int) $d['id'] ?>"><?= e($d['full_name']) ?></a></td><td><?= num((int) $d['cnt']) ?></td><td><span class="neg"><?= money((int) $d['rem']) ?></span></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
<section class="card">
    <div class="card__head"><h2>عملکرد فروشندگان</h2><span class="card__actions"><a class="btn btn--secondary btn--sm" href="/reports/merchants.csv"><?= icon('download', 16) ?><span>CSV</span></a></span></div>
    <?php if (!$merchants): ?><p class="empty">فروشنده‌ای ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>فروشنده</th><th>سفارش تأییدشده</th><th>فروش</th><th>کارمزد</th></tr></thead>
        <tbody><?php foreach ($merchants as $m): ?>
            <tr><td><a href="/merchants/<?= (int) $m['id'] ?>"><?= e($m['name']) ?></a></td><td><?= num((int) $m['orders_count']) ?></td><td><?= money((int) $m['sales']) ?></td><td><?= money((int) $m['commission']) ?></td></tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
