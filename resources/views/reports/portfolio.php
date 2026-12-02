<?php /** @var array $k @var array $aging @var list<array> $trend */
$tone = static fn (float $p): string => $p >= 15 ? 'c4' : ($p >= 5 ? 'c3' : 'c5');
?>
<section class="stat-grid">
    <?= stat_card(['label' => 'مانده‌ی سبد تسهیلات فعال', 'value' => money_unit((int) $k['outstanding']), 'icon' => 'scale', 'tone' => 'c1', 'sub' => num((int) $k['loans']) . ' تسهیلات', 'href' => '/loans?status=active', 'perm' => 'loans.view']) ?>
    <?= stat_card(['label' => 'NPL (بیش از 90 روز)', 'value' => fa((string) $k['npl_pct']) . '٪', 'icon' => 'alert', 'tone' => $tone($k['npl_pct']), 'meter' => min(100, $k['npl_pct']), 'meter_label' => 'سهم از سبد']) ?>
    <?= stat_card(['label' => 'کارایی وصول این ماه', 'value' => $k['efficiency_pct'] === null ? '—' : fa((string) $k['efficiency_pct']) . '٪', 'icon' => 'check', 'tone' => 'c5', 'meter' => (float) ($k['efficiency_pct'] ?? 0), 'meter_label' => 'پرداخت‌شده ÷ سررسید‌شده', 'sub' => money((int) $k['paid_month']) . ' از ' . money((int) $k['due_month']), 'href' => '/installments?filter=overdue', 'perm' => 'installments.view']) ?>
    <?= stat_card(['label' => 'میز وصول', 'value' => 'مشاهده', 'icon' => 'clipboard', 'tone' => 'c6', 'href' => '/collections', 'perm' => 'collections.view']) ?>
</section>
<section class="card">
    <div class="card__head"><h2>شاخص‌های PAR</h2></div>
    <p class="hint">PAR n: سهم مانده‌ی تسهیلاتی که دست‌کم یک قسط آن بیش از n روز معوق است (تعریف رایج؛ کل مانده‌ی آن تسهیلات حساب می‌شود).</p>
    <div class="par-grid">
        <?php foreach ($k['par'] as $d => $p): ?>
        <article class="par par--<?= $p['pct'] >= 15 ? 'bad' : ($p['pct'] >= 5 ? 'warn' : 'ok') ?>">
            <span class="par__label">PAR <?= fa((string) $d) ?></span>
            <strong><?= fa((string) $p['pct']) ?>٪</strong>
            <svg class="par__bar" viewBox="0 0 100 6" preserveAspectRatio="none" aria-hidden="true"><rect width="100" height="6" rx="3" class="par__track"/><rect width="<?= min(100, $p['pct']) ?>" height="6" rx="3" class="par__fill"/></svg>
            <small><?= money((int) $p['amount']) ?> · <?= num((int) $p['loans']) ?> تسهیلات</small>
        </article>
        <?php endforeach; ?>
    </div>
</section>
<section class="card">
    <div class="card__head"><h2>روند PAR</h2>
        <?php if (\App\Core\Auth::can('reports.view')): ?><form method="post" action="/reports/portfolio/snapshot"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= icon('refresh', 16) ?><span>ثبت اسنپ‌شات امروز</span></button></form><?php endif; ?></div>
    <p class="hint">هر اسنپ‌شات وضعیت همان روز را ثبت می‌کند؛ برای روند معتبر، دستور <code class="ltr">php bin/snapshot.php</code> را شبانه با cron اجرا کنید.</p>
    <?php if (count($trend) < 2): ?><p class="empty">برای نمایش روند دست‌کم دو اسنپ‌شات لازم است.</p><?php else:
        $n = count($trend); $max = max(5.0, ...array_map(static fn ($r) => (float) $r['par1_pct'], $trend)); $pts = static function (string $key) use ($trend, $n, $max): string {
            $o = []; foreach ($trend as $i => $r) { $o[] = round(10 + $i / ($n - 1) * 580, 1) . ',' . round(110 - (float) $r[$key] / $max * 100, 1); } return implode(' ', $o); }; ?>
    <svg class="trend" viewBox="0 0 600 120" preserveAspectRatio="none" role="img" aria-label="روند PAR1 و PAR30 و PAR90">
        <line x1="10" y1="110" x2="590" y2="110" class="trend__axis"/>
        <polyline points="<?= e($pts('par1_pct')) ?>" class="trend__l trend__l--1"/><polyline points="<?= e($pts('par30_pct')) ?>" class="trend__l trend__l--30"/><polyline points="<?= e($pts('par90_pct')) ?>" class="trend__l trend__l--90"/>
    </svg>
    <p class="trend__legend"><span class="lg lg--1">PAR1</span><span class="lg lg--30">PAR30</span><span class="lg lg--90">PAR90</span> <small class="muted">از <?= jdate($trend[0]['snap_date']) ?> تا <?= jdate($trend[$n - 1]['snap_date']) ?> · سقف محور <?= fa((string) $max) ?>٪</small></p>
    <div class="table-wrap"><table class="table"><thead><tr><th>تاریخ</th><th>مانده</th><th>PAR 1</th><th>PAR 30</th><th>PAR 90</th></tr></thead><tbody>
    <?php foreach (array_slice(array_reverse($trend), 0, 8) as $r): ?><tr><td><?= jdate($r['snap_date']) ?></td><td><?= money((int) $r['outstanding']) ?></td><td><?= fa((string) $r['par1_pct']) ?>٪</td><td><?= fa((string) $r['par30_pct']) ?>٪</td><td><?= fa((string) $r['par90_pct']) ?>٪</td></tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</section>
<div class="report-grid">
    <section class="card"><div class="card__head"><h2>سن مطالبات</h2></div>
        <div class="table-wrap"><table class="table"><thead><tr><th>بازه</th><th>تعداد قسط</th><th>مبلغ</th></tr></thead><tbody>
        <?php foreach ($aging as $b): ?><tr><td><?= badge($b['label'], $b['tone']) ?></td><td><?= num((int) $b['count']) ?></td><td><?= money((int) $b['amount']) ?></td></tr><?php endforeach; ?></tbody></table></div></section>
    <section class="card"><div class="card__head"><h2>پرخطرترین تسهیلات</h2></div>
        <?php if (!$k['top']): ?><p class="empty">تسهیلات دارای تأخیر وجود ندارد.</p><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>مشتری</th><th>تسهیلات</th><th>تأخیر</th><th>مانده</th></tr></thead><tbody>
        <?php foreach ($k['top'] as $t): ?><tr><td><a href="/customers/<?= (int) $t['customer_id'] ?>"><?= e($t['name']) ?></a></td><td><a href="/loans/<?= (int) $t['loan_id'] ?>">#<?= fa((string) $t['loan_id']) ?></a></td><td><?= badge(fa((string) $t['max_late']) . ' روز', $t['max_late'] > 90 ? 'bad' : ($t['max_late'] > 30 ? 'warn' : 'info')) ?></td><td><?= money((int) $t['rem']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?></section>
</div>
