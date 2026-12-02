<?php /** @var array $rows @var array $builtin @var array $saved */
use App\Modules\Site\FormBuilderController as F;
$base = rtrim((string) \App\Core\Env::get('APP_URL', ''), '/');
?>
<section class="card">
    <div class="card__head"><h2>فرم‌ساز</h2></div>
    <p class="muted">فرم بسازید، منتشر کنید و پاسخ‌ها را ببینید. آدرس عمومی هر فرم <code class="ltr">/f/شناسه</code> است و می‌توان آن را در «صفحه‌ساز» جاسازی کرد.</p>
    <form class="bld-new" method="post" action="/forms"><?= csrf_field() ?>
        <label class="field"><span>ساخت از قالب</span>
            <select class="input" name="template"><option value="">فرم خالی</option>
                <optgroup label="قالب‌های آماده"><?php foreach ($builtin as $k => $b): ?><option value="b:<?= e($k) ?>"><?= e($b[0]) ?> — <?= e($b[1]) ?></option><?php endforeach; ?></optgroup>
                <?php if ($saved): ?><optgroup label="قالب‌های من"><?php foreach ($saved as $s): ?><option value="s:<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></optgroup><?php endif; ?>
            </select></label>
        <button class="btn btn--primary" type="submit">فرم جدید</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>عنوان</th><th>وضعیت</th><th>پاسخ‌ها</th><th>آدرس</th><th>به‌روزرسانی</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><a href="/forms/<?= (int) $r['id'] ?>"><?= e($r['title']) ?></a></td>
                <td><?= badge(F::STATUS[$r['status']] ?? $r['status'], $r['status'] === 'published' ? 'ok' : ($r['status'] === 'closed' ? 'bad' : 'warn')) ?></td>
                <td><a href="/forms/<?= (int) $r['id'] ?>/submissions"><?= fa((int) $r['n']) ?></a></td>
                <td class="ltr"><?= $r['status'] === 'draft' ? '—' : '<a href="/f/' . e($r['slug']) . '" target="_blank" rel="noopener">/f/' . e($r['slug']) . '</a>' ?></td>
                <td><?= jdate($r['updated_at'], true) ?></td>
                <td class="row-actions">
                    <form method="post" action="/forms/<?= (int) $r['id'] ?>/duplicate"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">کپی</button></form>
                    <form method="post" action="/forms/<?= (int) $r['id'] ?>/delete" data-confirm="فرم و همه‌ی پاسخ‌هایش حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form>
                </td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="muted">هنوز فرمی نساخته‌اید.</td></tr><?php endif; ?>
        </tbody></table></div>
</section>
