<link rel="stylesheet" href="<?= e(asset('css/components/listview.css')) ?>">
<script src="<?= e(asset('js/lv.js')) ?>" defer></script>
<?php /** @var list<array> $lists @var ?array $cur @var array $scopes @var array $starters */
$v = static fn (string $k, string $d = '') => old($k) !== '' ? old($k) : $d; ?>
<section class="card" data-lv="checklists">
    <div class="card__head"><h2>چک‌لیست‌های داینامیک</h2>
        <?php if (!$lists): ?><form method="post" action="/checklists/starters"><?= csrf_field() ?><button class="btn btn--secondary btn--sm" type="submit">افزودن ۳ چک‌لیست نمونه</button></form><?php endif; ?></div>
    <p class="hint">چک‌لیست «تسهیلات» روی صفحه‌ی هر تسهیلات، «مشتری» روی صفحه‌ی هر مشتری و «عمومی» در صفحه‌ی «چک‌لیست راه‌اندازی» نمایش داده می‌شود و پیشرفت هر مورد جداگانه ثبت می‌شود (چه کسی و کِی). هر مورد در یک خط؛ با <code>*</code> در ابتدای خط، مورد «الزامی» می‌شود.</p>
    <?php if ($lists): ?>
    <div class="lv-tools"><input class="input" type="search" data-lv-filter placeholder="جست‌وجو…" aria-label="جست‌وجو">
        <select class="input" data-lv-status aria-label="نوع"><option value="">همه‌ی انواع</option><?php foreach ($scopes as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select>
        <div class="lv-toggle" role="group" aria-label="نوع نمایش"><button type="button" data-lv-mode="list"><?= icon('list', 16) ?> جدول</button><button type="button" data-lv-mode="cards"><?= icon('grid', 16) ?> کارت</button></div>
        <span class="lv-count" data-lv-count></span></div>
    <div class="lv-table table-wrap"><table class="table"><thead><tr><th>نام</th><th>نوع</th><th>موردها</th><th>وضعیت</th><th></th></tr></thead><tbody>
    <?php foreach ($lists as $l): ?>
        <tr data-lv-item data-status="<?= e($l['scope']) ?>"><td><strong><?= e($l['name']) ?></strong></td><td><?= e($scopes[$l['scope']] ?? $l['scope']) ?></td><td><?= fa((string) count($l['items'])) ?></td>
            <td><?= (int) $l['is_active'] ? badge('فعال', 'ok') : badge('غیرفعال', 'warn') ?></td>
            <td class="row-actions"><a class="btn btn--ghost btn--sm" href="/checklists?edit=<?= (int) $l['id'] ?>#cl-form">ویرایش</a>
                <form method="post" action="/checklists/<?= (int) $l['id'] ?>/delete" data-confirm="چک‌لیست و پیشرفت‌هایش حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <div class="lv-cards">
    <?php foreach ($lists as $l): ?>
        <article class="lv-card" data-lv-item data-status="<?= e($l['scope']) ?>"><h3><?= e($l['name']) ?></h3>
            <div><?= badge($scopes[$l['scope']] ?? $l['scope'], 'info') ?> <small class="muted"><?= fa((string) count($l['items'])) ?> مورد</small></div>
            <div class="row-actions"><a class="btn btn--primary btn--sm" href="/checklists?edit=<?= (int) $l['id'] ?>#cl-form">ویرایش</a></div></article>
    <?php endforeach; ?></div>
    <?php endif; ?>
</section>
<section class="card" id="cl-form">
    <div class="card__head"><h2><?= $cur ? 'ویرایش چک‌لیست' : 'چک‌لیست تازه' ?></h2><?php if ($cur): ?><a class="btn btn--ghost btn--sm" href="/checklists">چک‌لیست تازه</a><?php endif; ?></div>
    <form class="form" method="post" action="/checklists"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) ($cur['id'] ?? 0) ?>">
        <div class="form-grid">
            <div class="field"><label for="cl_name">نام</label><input class="input" id="cl_name" name="name" maxlength="100" required value="<?= e($v('name', $cur['name'] ?? '')) ?>"></div>
            <div class="field"><label for="cl_scope">نوع</label><select class="input" id="cl_scope" name="scope"><?php foreach ($scopes as $k => $l): ?><option value="<?= e($k) ?>"<?= ($cur['scope'] ?? 'general') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="field field--wide"><label for="cl_items">موردها (هر خط یک مورد؛ * = الزامی)</label>
                <textarea class="input" id="cl_items" name="items" rows="9" data-no-ai required><?= e($v('items', $cur ? \App\Services\ChecklistService::itemsText($cur['items']) : '')) ?></textarea></div>
        </div>
        <label class="check"><input type="checkbox" name="is_active" value="1"<?= !$cur || (int) $cur['is_active'] ? ' checked' : '' ?>> فعال</label>
        <div class="form-actions"><button class="btn btn--primary" type="submit">ذخیره</button></div>
    </form>
</section>
