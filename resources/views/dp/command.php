<section class="card">
    <div class="card__head"><h2>مرکز فرمان پروژه</h2></div>
    <p class="hint">نمای یک‌جای وضعیت عملیاتی شرکت جاری. هر کارت به صفحه‌ی مربوط می‌رود.</p>
    <div class="dp-kpis">
        <?php foreach ($kpi as [$l, $n, $u]): ?><a class="dp-kpi" href="<?= e($u) ?>"><span class="dp-kpi__n"><?= $n === null ? '—' : num($n) ?></span><span class="dp-kpi__l"><?= e($l) ?></span></a><?php endforeach; ?>
    </div>
</section>
<section class="card">
    <div class="card__head"><h2>ماژول‌های عملیات سازمانی</h2></div>
    <div class="dp-kpis">
        <?php foreach ($erp as [$l, $n, $u]): ?><a class="dp-kpi" href="<?= e($u) ?>"><span class="dp-kpi__n"><?= $n === null ? '—' : num($n) ?></span><span class="dp-kpi__l"><?= e($l) ?></span></a><?php endforeach; ?>
    </div>
</section>
<section class="card">
    <div class="card__head"><h2>سامانه</h2></div>
    <table class="table"><tbody>
        <tr><th>نسخه‌ی برنامه</th><td class="ltr"><?= e($ver) ?></td></tr>
        <tr><th>مهاجرت‌های اجراشده</th><td><?= $mig === null ? '—' : num($mig) ?></td></tr>
        <tr><th>پایگاه داده</th><td><?= e($db) ?></td></tr>
        <tr><th>PHP</th><td class="ltr"><?= e($php) ?></td></tr>
    </tbody></table>
    <div class="dp-links"><a class="btn btn--ghost btn--sm" data-keep-label href="/m/server-health"><span>سلامت سرور و عملیات</span></a><a class="btn btn--ghost btn--sm" data-keep-label href="/go-live"><span>چک‌لیست راه‌اندازی</span></a><a class="btn btn--ghost btn--sm" data-keep-label href="/updates"><span>به‌روزرسانی</span></a><a class="btn btn--ghost btn--sm" data-keep-label href="/exchange"><span>ورودی/خروجی Excel</span></a></div>
</section>
