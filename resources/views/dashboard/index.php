<?php
use App\Core\Auth;
$me = Auth::user() ?? [];
$hr = (int) date('G');
$greet = $hr < 5 ? 'شب بخیر' : ($hr < 12 ? 'صبح بخیر' : ($hr < 17 ? 'ظهر بخیر' : ($hr < 20 ? 'عصر بخیر' : 'شب بخیر')));
$quick = [
    ['/customers/create', 'مشتری جدید', 'users', 'view', 'customers.manage'],
    ['/loans/create', 'درخواست تسهیلات', 'file-text', 'ok', 'loans.create'],
    ['/treasury/create?kind=receipt', 'ثبت دریافت', 'banknote', 'edit', 'accounting.post'],
    ['/installments?filter=overdue', 'اقساط معوق', 'alert', 'bad', 'installments.view'],
    ['/orders/create', 'سفارش جدید', 'cart', 'warn', 'orders.create'],
    ['/reports', 'گزارش‌ها', 'chart', 'print', 'reports.view'],
];
?>
<section class="hero">
    <div class="hero__txt">
        <span class="hero__date"><?= icon('calendar', 16) ?><?= jdate(date('Y-m-d')) ?></span>
        <h2><?= e($greet) ?>، <?= e($me['full_name'] ?? '') ?></h2>
        <p><?= (int) $stats['overdue_count'] > 0 ? fa((int) $stats['overdue_count']) . ' قسط معوق' : 'قسط معوقی نیست' ?><?= (int) $stats['pending'] > 0 ? ' · ' . fa((int) $stats['pending']) . ' درخواست در انتظار تأیید' : '' ?> · وصولی این ماه <?= money_unit($stats['collected_month']) ?></p>
    </div>
    <nav class="hero__quick" aria-label="میانبرهای سریع">
        <?php foreach ($quick as [$qh, $ql, $qi, $qt, $qp]): if (!Auth::can($qp)) { continue; } ?>
            <a class="hero__q" href="<?= e($qh) ?>"><span class="rbtn rbtn--<?= e($qt) ?>"><?= icon($qi, 18) ?></span><span><?= e($ql) ?></span></a>
        <?php endforeach; ?>
    </nav>
</section>
<?php
// کارت‌های آماری: رنگی، لینک‌دار (فقط با مجوز بخش مقصد) و محاسبه‌شده (روند ماه قبل، نمودار 6 ماهه، نرخ‌ها)
$cards = [
    ['label' => 'مشتریان فعال', 'value' => num($stats['customers']), 'icon' => 'users', 'tone' => 'c1', 'href' => '/customers?status=active', 'perm' => 'customers.view',
        'sub' => num($stats['customers_new']) . ' مشتری جدید این ماه', 'delta' => $deltas['customers'], 'spark' => $series['customers']],
    ['label' => 'تسهیلات فعال', 'value' => num($stats['active_loans']), 'icon' => 'file-text', 'tone' => 'c2', 'href' => '/loans?status=active', 'perm' => 'loans.view',
        'sub' => 'میانگین ' . money((int) $stats['avg_loan'])],
    ['label' => 'در انتظار تأیید', 'value' => num($stats['pending']), 'icon' => 'clipboard', 'tone' => 'c3', 'href' => '/loans?status=pending', 'perm' => 'loans.view',
        'sub' => $stats['pending'] > 0 ? 'نیازمند تصمیم کارشناس' : 'صف تصمیم خالی است'],
    ['label' => 'مطالبات باقی‌مانده', 'value' => money_unit($stats['outstanding']), 'icon' => 'wallet', 'tone' => 'c6', 'href' => '/installments', 'perm' => 'installments.view',
        'meter' => $stats['overdue_share'], 'meter_label' => 'سهم معوقات'],
    ['label' => 'اقساط معوق', 'value' => num($stats['overdue_count']), 'icon' => 'alert', 'tone' => 'c4', 'href' => '/installments?filter=overdue', 'perm' => 'installments.view',
        'sub' => money((int) $stats['overdue_sum'])],
    ['label' => 'وصولی این ماه', 'value' => money_unit($stats['collected_month']), 'icon' => 'banknote', 'tone' => 'c5', 'href' => '/reports', 'perm' => 'reports.view',
        'delta' => $deltas['collected'], 'spark' => $collectedSeries],
    ['label' => 'فروش این ماه', 'value' => money_unit($stats['sales_month']), 'icon' => 'cart', 'tone' => 'c7', 'href' => '/orders', 'perm' => 'orders.view',
        'sub' => num($stats['orders_month']) . ' سفارش', 'delta' => $deltas['sales'], 'spark' => $series['sales']],
    ['label' => 'فروشندگان فعال', 'value' => num($stats['merchants']), 'icon' => 'store', 'tone' => 'c8', 'href' => '/merchants?status=active', 'perm' => 'merchants.view'],
    ['label' => 'نرخ وصول این ماه', 'value' => fa(number_format($stats['collect_rate'], 1)) . '<span class="unit">٪</span>', 'icon' => 'chart', 'tone' => 'c5', 'href' => '/installments', 'perm' => 'installments.view',
        'meter' => $stats['collect_rate'], 'meter_label' => 'پرداخت‌شده از سررسیدهای ماه'],
    ['label' => 'تسهیلات تسویه‌شده', 'value' => num($stats['closed_loans']), 'icon' => 'check', 'tone' => 'c2', 'href' => '/loans?status=closed', 'perm' => 'loans.view'],
    ['label' => 'سهم معوقات از مطالبات', 'value' => fa(number_format($stats['overdue_share'], 1)) . '<span class="unit">٪</span>', 'icon' => 'alert', 'tone' => $stats['overdue_share'] > 20 ? 'bad' : 'warn', 'href' => '/reports', 'perm' => 'reports.view',
        'meter' => $stats['overdue_share'], 'meter_label' => 'از کل مانده اقساط'],
    ['label' => 'میانگین مبلغ تسهیلات', 'value' => money_unit((int) $stats['avg_loan']), 'icon' => 'scale', 'tone' => 'c1', 'href' => '/loans', 'perm' => 'loans.view'],
];
?>
<section class="stat-grid">
    <?php foreach ($cards as $card): ?><?= stat_card($card) ?><?php endforeach; ?>
</section>

<div class="dash-grid">
    <section class="card"><div class="card__head"><h2>وصولی 6 ماه اخیر</h2></div><?= $barsChart ?></section>
    <section class="card"><div class="card__head"><h2>وضعیت تسهیلات</h2></div><?= $donut ?></section>
    <section class="card"><div class="card__head"><h2>سن مطالبات معوق</h2></div><?= $agingChart ?></section>
    <section class="card">
        <div class="card__head"><h2>آخرین فعالیت‌ها</h2></div>
        <?php if (!$activity): ?><p class="empty">فعالیتی ثبت نشده است.</p><?php else: ?>
        <ul class="activity"><?php foreach ($activity as $a): ?>
            <li><span class="activity__act ltr"><?= e($a['action']) ?></span><span><?= e($a['full_name'] ?? 'سیستم') ?></span><time><?= jdate($a['created_at'], true) ?></time></li>
        <?php endforeach; ?></ul>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <div class="card__head">
        <h2>نزدیک‌ترین اقساط</h2>
        <?php if (\App\Core\Auth::can('installments.view')): ?>
            <a class="btn btn--secondary btn--sm" href="/installments">همه اقساط</a>
        <?php endif; ?>
    </div>
    <?php if (!$upcoming): ?>
        <p class="empty">قسط پرداخت‌نشده‌ای وجود ندارد.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--stack">
                <thead><tr><th>مشتری</th><th>تسهیلات</th><th>قسط</th><th>سررسید</th><th>باقی‌مانده</th></tr></thead>
                <tbody>
                <?php foreach ($upcoming as $r): ?>
                    <tr>
                        <td><?= e($r['full_name']) ?></td>
                        <td>#<?= fa($r['loan_id']) ?></td>
                        <td><?= fa($r['seq']) ?></td>
                        <td><?= jdate($r['due_date']) ?><?= $r['due_date'] < $today ? ' ' . badge('معوق', 'bad') : '' ?></td>
                        <td><?= money((int) $r['remaining']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
