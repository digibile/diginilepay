<?php /** @var array $rows @var array $missing @var array $active */ ?>
<section class="card" data-lv="contracts">
    <div class="card__head"><h2>فهرست قراردادها</h2><div class="card__tools"><a class="btn btn--secondary btn--sm" href="/contract-templates">ویرایشگر قالب</a></div></div>
    <p class="hint">قراردادهای صادرشده‌ی تسهیلات؛ متن هر قرارداد هنگام صدور ثابت می‌شود. نسخه‌ی فعال قالب: <strong><?= fa((string) $active['version']) ?></strong></p>
    <div class="lv-tools"><input class="input" type="search" data-lv-filter placeholder="جست‌وجو: نام مشتری، شماره‌ی تسهیلات…" aria-label="جست‌وجو">
        <select class="input" data-lv-status aria-label="وضعیت تسهیلات"><option value="">همه</option><option value="active">فعال</option><option value="closed">تسویه‌شده</option></select>
        <div class="lv-toggle" role="group" aria-label="نوع نمایش"><button type="button" data-lv-mode="list"><?= icon('list', 16) ?> جدول</button><button type="button" data-lv-mode="cards"><?= icon('grid', 16) ?> کارت</button></div>
        <span class="lv-count" data-lv-count></span></div>
    <div class="lv-table table-wrap"><table class="table"><thead><tr><th>تسهیلات</th><th>مشتری</th><th>اصل (ریال)</th><th>نسخه</th><th>تاریخ صدور</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
        <tr data-lv-item data-status="<?= e($r['status']) ?>"><td>#<?= fa((string) $r['loan_id']) ?></td><td><?= e($r['full_name']) ?></td><td><?= fa(number_format((int) $r['principal'])) ?></td><td><?= fa((string) $r['version']) ?></td><td><?= jdate($r['issued_at'], true) ?></td>
            <td class="row-actions"><a class="btn btn--ghost btn--sm" href="/loans/<?= (int) $r['loan_id'] ?>/contract">مشاهده و چاپ</a></td></tr>
    <?php endforeach; ?>
    <?php if (!$rows): ?><tr><td colspan="6" class="muted">هنوز قراردادی صادر نشده است.</td></tr><?php endif; ?>
    </tbody></table></div>
    <div class="lv-cards">
    <?php foreach ($rows as $r): ?>
        <article class="lv-card" data-lv-item data-status="<?= e($r['status']) ?>"><h3>تسهیلات #<?= fa((string) $r['loan_id']) ?> — <?= e($r['full_name']) ?></h3>
            <small class="muted"><?= fa(number_format((int) $r['principal'])) ?> ریال · نسخه‌ی <?= fa((string) $r['version']) ?> · <?= jdate($r['issued_at'], true) ?></small>
            <div class="row-actions"><a class="btn btn--primary btn--sm" href="/loans/<?= (int) $r['loan_id'] ?>/contract">مشاهده و چاپ</a></div></article>
    <?php endforeach; ?>
    </div>
</section>
<?php if ($missing): ?>
<section class="card">
    <div class="card__head"><h2>تسهیلات بدون قرارداد</h2><?= badge(fa((string) count($missing)), 'warn') ?></div>
    <p class="hint">این تسهیلات فعال/تسویه‌شده هنوز قراردادی ندارند. صدور با نسخه‌ی فعال قالب انجام می‌شود.</p>
    <div class="table-wrap"><table class="table"><thead><tr><th>تسهیلات</th><th>مشتری</th><th>اصل (ریال)</th><th></th></tr></thead><tbody>
    <?php foreach ($missing as $m): ?>
        <tr><td>#<?= fa((string) $m['id']) ?></td><td><?= e($m['full_name']) ?></td><td><?= fa(number_format((int) $m['principal'])) ?></td>
            <td class="row-actions"><?php if (\App\Core\Auth::can('loans.create')): ?><form method="post" action="/loans/<?= (int) $m['id'] ?>/contract"><?= csrf_field() ?><button class="btn btn--secondary btn--sm" type="submit">صدور قرارداد</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
</section>
<?php endif; ?>
<script src="<?= e(asset('js/lv.js')) ?>" defer></script>
