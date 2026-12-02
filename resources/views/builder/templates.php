<?php /** @var array $fb @var array $pb @var array $fs @var array $ps */ ?>
<section class="card">
    <div class="card__head"><h2>قالب‌ساز</h2></div>
    <p class="muted">قالب‌های آماده و قالب‌های ذخیره‌شده‌ی شما. برای ذخیره‌ی فرم یا صفحه‌ی خودتان به‌عنوان قالب، از پایین صفحه‌ی ویرایش همان فرم/صفحه استفاده کنید.</p>
    <h3>فرم‌ها</h3>
    <div class="bld-gal">
        <?php foreach ($fb as $k => $b): ?><form class="bld-tile" method="post" action="/forms"><?= csrf_field() ?><input type="hidden" name="template" value="b:<?= e($k) ?>"><strong><?= e($b[0]) ?></strong><small class="muted"><?= e($b[1]) ?></small><button class="btn btn--primary btn--sm" type="submit">استفاده</button></form><?php endforeach; ?>
        <?php foreach ($fs as $s): ?><div class="bld-tile"><strong><?= e($s['name']) ?></strong><small class="muted">قالب من · <?= jdate($s['created_at']) ?></small>
            <form method="post" action="/forms"><?= csrf_field() ?><input type="hidden" name="template" value="s:<?= (int) $s['id'] ?>"><button class="btn btn--primary btn--sm" type="submit">استفاده</button></form>
            <form method="post" action="/builder-templates/<?= (int) $s['id'] ?>/delete" data-confirm="قالب حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form></div><?php endforeach; ?>
    </div>
    <h3>صفحه‌ها</h3>
    <div class="bld-gal">
        <?php foreach ($pb as $k => $b): ?><form class="bld-tile" method="post" action="/pages"><?= csrf_field() ?><input type="hidden" name="template" value="b:<?= e($k) ?>"><strong><?= e($b[0]) ?></strong><small class="muted"><?= e($b[1]) ?></small><button class="btn btn--primary btn--sm" type="submit">استفاده</button></form><?php endforeach; ?>
        <?php foreach ($ps as $s): ?><div class="bld-tile"><strong><?= e($s['name']) ?></strong><small class="muted">قالب من · <?= jdate($s['created_at']) ?></small>
            <form method="post" action="/pages"><?= csrf_field() ?><input type="hidden" name="template" value="s:<?= (int) $s['id'] ?>"><button class="btn btn--primary btn--sm" type="submit">استفاده</button></form>
            <form method="post" action="/builder-templates/<?= (int) $s['id'] ?>/delete" data-confirm="قالب حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form></div><?php endforeach; ?>
    </div>
</section>
