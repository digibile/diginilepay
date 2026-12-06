<section class="card">
    <div class="card__head"><h2>داشبوردهای نقش‌محور</h2></div>
    <p class="hint">هر نقش فقط منو و صفحه‌هایی را می‌بیند که مجوزشان را دارد. این جدول نشان می‌دهد هر نقش چند کاربر و چند منو دارد و آیا به ماژول‌های دیجی‌پی دسترسی دارد. دسترسی‌ها را در «نقش‌ها و دسترسی» تغییر دهید.</p>
    <div class="table-wrap"><table class="table table--stack">
        <thead><tr><th>نقش</th><th>کاربران</th><th>مجوزها</th><th>منوهای قابل‌دیدن</th><th>دیجی‌پی (مشاهده)</th><th>دیجی‌پی (مدیریت)</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= e($r['name']) ?></td><td><?= num((int) $r['users']) ?></td><td><?= num((int) $r['perms']) ?></td><td><?= num((int) $r['visible']) ?> از <?= num($total) ?></td>
            <td><?= (int) $r['dpv'] ? badge('دارد', 'ok') : badge('ندارد', 'muted') ?></td><td><?= (int) $r['dpm'] ? badge('دارد', 'ok') : badge('ندارد', 'muted') ?></td>
            <td class="table__actions"><?php if ($canRoles): ?><a class="btn btn--secondary btn--sm" href="/roles/<?= (int) $r['id'] ?>/edit"><?= icon('edit', 16) ?><span>ویرایش</span></a><?php endif; ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
