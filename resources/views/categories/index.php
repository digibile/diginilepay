<?php /** @var list<array> $rows */ ?>
<form class="card form cat-form" method="post" action="/categories">
    <?= csrf_field() ?>
    <div class="form-grid">
        <div class="field"><label for="c_name">نام دسته</label><input class="input" id="c_name" name="name" maxlength="100" required></div>
        <div class="field"><label for="c_icon">آیکون</label>
            <select class="input" id="c_icon" name="icon"><?php foreach (\App\Modules\Commerce\CategoryController::ICONS as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="form__actions"><button class="btn btn--primary" type="submit"><?= icon('plus', 16) ?><span>افزودن دسته</span></button><a class="btn btn--ghost" href="/products" data-back>بازگشت</a></div>
</form>
<section class="card">
    <?php if (!$rows): ?><p class="empty">هنوز دسته‌ای ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>ویرایش دسته</th><th>تعداد کالا</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr><td><form class="cat-edit" method="post" action="/categories/<?= (int) $r['id'] ?>"><?= csrf_field() ?><?= icon($r['icon'], 18) ?>
                    <input class="input" name="name" value="<?= e($r['name']) ?>" maxlength="100" required aria-label="نام دسته">
                    <select class="input" name="icon" aria-label="آیکون"><?php foreach (\App\Modules\Commerce\CategoryController::ICONS as $k => $l): ?><option value="<?= e($k) ?>"<?= $r['icon'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
                    <input class="input input--ltr cat-edit__order" name="sort_order" value="<?= (int) $r['sort_order'] ?>" inputmode="numeric" maxlength="4" aria-label="ترتیب">
                    <button class="btn btn--secondary btn--sm" type="submit"><?= icon('edit', 16) ?><span>ذخیره</span></button></form></td><td><?= fa((string) $r['products']) ?></td>
                <td class="table__actions"><form method="post" action="/categories/<?= (int) $r['id'] ?>/delete"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= icon('trash', 16) ?><span>حذف</span></button></form></td></tr>
        <?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</section>
