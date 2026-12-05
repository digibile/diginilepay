<?php /** @var array $rows @var array $imgs @var ?array $cur @var array $themes @var int $max */
$v = static fn (string $k, string $d = '') => old($k) !== '' ? old($k) : ($cur[$k] ?? $d); ?>
<section class="card">
    <div class="card__head"><h2>اسلایدر صفحه‌ی اصلی</h2><a class="btn btn--ghost btn--sm" href="/" target="_blank" rel="noopener"><?= icon('home', 16) ?><span>مشاهده سایت</span></a></div>
    <p class="hint">تا <?= fa((string) $max) ?> اسلاید؛ ترتیب با عدد «ترتیب» (کوچک‌تر = اول). اگر اسلاید فعالی نداشته باشید، سه اسلاید پیش‌فرض نشان داده می‌شود. تصویر اختیاری است و پشت متن با لایه‌ی تیره می‌نشیند.</p>
    <?php if ($rows): ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>ترتیب</th><th>عنوان</th><th>پوسته</th><th>تصویر</th><th>وضعیت</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= fa((string) $r['sort_order']) ?></td><td><?= e($r['title']) ?></td><td><span class="slide-sw slide-sw--<?= e($r['theme']) ?>"></span> <?= e($themes[$r['theme']] ?? $r['theme']) ?></td>
            <td><?= isset($imgs[(int) $r['id']]) ? '<img class="slide-thumb" src="' . e($imgs[(int) $r['id']]) . '" alt="">' : '—' ?></td>
            <td><?= (int) $r['is_active'] ? '<span class="badge badge--success">فعال</span>' : '<span class="badge">غیرفعال</span>' ?></td>
            <td class="row-actions"><a class="btn btn--ghost btn--sm" href="/home-slides?edit=<?= (int) $r['id'] ?>#slide-form">ویرایش</a>
                <form method="post" action="/home-slides/<?= (int) $r['id'] ?>/delete" data-confirm="اسلاید حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php else: ?><p class="muted">هنوز اسلایدی نساخته‌اید؛ اسلایدهای پیش‌فرض نمایش داده می‌شود.</p><?php endif; ?>
</section>
<section class="card" id="slide-form">
    <div class="card__head"><h2><?= $cur ? 'ویرایش اسلاید' : 'اسلاید تازه' ?></h2><?php if ($cur): ?><a class="btn btn--ghost btn--sm" href="/home-slides">اسلاید تازه</a><?php endif; ?></div>
    <form class="form" method="post" action="/home-slides" enctype="multipart/form-data"><?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int) ($cur['id'] ?? 0) ?>">
        <div class="form-grid">
            <div class="field field--wide"><label for="sl_title">عنوان</label><input class="input" id="sl_title" name="title" maxlength="120" required value="<?= e($v('title')) ?>"></div>
            <div class="field field--wide"><label for="sl_sub">زیرعنوان</label><textarea class="input" id="sl_sub" name="subtitle" rows="3" maxlength="300"><?= e($v('subtitle')) ?></textarea></div>
            <div class="field"><label for="sl_bt">متن دکمه</label><input class="input" id="sl_bt" name="button_text" maxlength="40" value="<?= e($v('button_text')) ?>"></div>
            <div class="field"><label for="sl_bu">نشانی دکمه</label><input class="input input--ltr" id="sl_bu" name="button_url" maxlength="200" placeholder="/catalog یا #apply یا https://…" value="<?= e($v('button_url')) ?>"></div>
            <div class="field"><label for="sl_th">پوسته‌ی رنگی</label><select class="input" id="sl_th" name="theme"><?php foreach ($themes as $k => $l): ?><option value="<?= e($k) ?>"<?= $v('theme', 'indigo') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="sl_so">ترتیب</label><input class="input" id="sl_so" name="sort_order" inputmode="numeric" data-digits value="<?= e((string) ($cur['sort_order'] ?? 100)) ?>"></div>
            <div class="field field--wide"><label for="sl_img">تصویر پس‌زمینه (اختیاری)</label><input class="input" id="sl_img" type="file" name="image" accept="image/png,image/jpeg,image/webp">
                <?php if ($cur && isset($imgs[(int) $cur['id']])): ?><label class="check"><input type="checkbox" name="remove_image" value="1"> حذف تصویر فعلی</label><?php endif; ?></div>
        </div>
        <label class="check"><input type="checkbox" name="is_active" value="1"<?= !$cur || (int) $cur['is_active'] ? ' checked' : '' ?>> فعال (نمایش در سایت)</label>
        <div class="form-actions"><button class="btn btn--primary" type="submit">ذخیره‌ی اسلاید</button></div>
    </form>
</section>
