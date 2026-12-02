<?php use App\Core\Auth; $can = Auth::can('accounting.post'); ?>
<section class="card">
    <div class="card__head"><h2>قالب‌های سند</h2><a class="btn btn--secondary btn--sm" href="/recurring"><?= icon('calendar', 16) ?><span>اسناد دوره‌ای</span></a></div>
    <p class="hint">برای ساخت قالب، در صفحه‌ی هر سند دکمه‌ی «ذخیره به‌عنوان قالب» را بزنید. از قالب می‌توان سند موقت تازه ساخت یا سند دوره‌ای تعریف کرد.</p>
    <?php if (!$rows): ?><p class="empty">هنوز قالبی ساخته نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>عنوان</th><th>شرح</th><th class="num">ردیف‌ها</th><th class="num">جمع بدهکار</th><th>اسناد دوره‌ای</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr>
                <td><?php if ($can): ?>
                    <form class="inline-form" method="post" action="/doc-templates/<?= (int) $r['id'] ?>/rename"><?= csrf_field() ?><input class="input input--sm" name="title" value="<?= e($r['title']) ?>" maxlength="150" aria-label="عنوان قالب"><button class="btn btn--ghost btn--sm" type="submit">ذخیره</button></form>
                    <?php else: ?><?= e($r['title']) ?><?php endif; ?></td>
                <td><?= e((string) $r['description']) ?></td>
                <td class="num"><?= (int) $r['n'] ?></td>
                <td class="num"><?= money((int) $r['amount']) ?></td>
                <td><?= (int) $r['used'] ?: '—' ?></td>
                <td class="table__actions"><?php if ($can): ?>
                    <form method="post" action="/doc-templates/<?= (int) $r['id'] ?>/use"><?= csrf_field() ?><button class="btn btn--c-view btn--sm" type="submit"><?= icon('plus', 16) ?><span>ایجاد سند</span></button></form>
                    <form method="post" action="/doc-templates/<?= (int) $r['id'] ?>/delete" data-confirm="قالب حذف شود؟"><?= csrf_field() ?><button class="btn btn--danger btn--sm" type="submit"><?= icon('trash', 16) ?><span>حذف</span></button></form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
