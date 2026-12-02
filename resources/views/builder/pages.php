<?php /** @var array $rows @var array $builtin @var array $saved */
use App\Modules\Site\PageBuilderController as P;
?>
<section class="card">
    <div class="card__head"><h2>صفحه‌ساز</h2></div>
    <p class="muted">صفحه‌ی عمومی از بلوک‌ها بسازید (سربرگ، ویژگی‌ها، مراحل، پرسش‌ها، فرم…). آدرس هر صفحه <code class="ltr">/p/شناسه</code> است. هیچ HTML خامی پذیرفته نمی‌شود، پس صفحه‌ها امن‌اند.</p>
    <form class="bld-new" method="post" action="/pages"><?= csrf_field() ?>
        <label class="field"><span>ساخت از قالب</span>
            <select class="input" name="template"><option value="">صفحه‌ی خالی</option>
                <optgroup label="قالب‌های آماده"><?php foreach ($builtin as $k => $b): ?><option value="b:<?= e($k) ?>"><?= e($b[0]) ?> — <?= e($b[1]) ?></option><?php endforeach; ?></optgroup>
                <?php if ($saved): ?><optgroup label="قالب‌های من"><?php foreach ($saved as $s): ?><option value="s:<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></optgroup><?php endif; ?>
            </select></label>
        <button class="btn btn--primary" type="submit">صفحه‌ی جدید</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>عنوان</th><th>وضعیت</th><th>آدرس</th><th>به‌روزرسانی</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><a href="/pages/<?= (int) $r['id'] ?>"><?= e($r['title']) ?></a></td>
                <td><?= badge(P::STATUS[$r['status']] ?? $r['status'], $r['status'] === 'published' ? 'ok' : 'warn') ?></td>
                <td class="ltr"><?= $r['status'] === 'published' ? '<a href="/p/' . e($r['slug']) . '" target="_blank" rel="noopener">/p/' . e($r['slug']) . '</a>' : '—' ?></td>
                <td><?= jdate($r['updated_at'], true) ?></td>
                <td class="row-actions">
                    <form method="post" action="/pages/<?= (int) $r['id'] ?>/duplicate"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">کپی</button></form>
                    <form method="post" action="/pages/<?= (int) $r['id'] ?>/delete" data-confirm="صفحه حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form>
                </td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="muted">هنوز صفحه‌ای نساخته‌اید.</td></tr><?php endif; ?>
        </tbody></table></div>
</section>
