<section class="card">
    <div class="card__head"><h2>نمایندگان و بازاریابان</h2></div>
    <form class="acc-add" method="post" action="/agents">
        <?= csrf_field() ?>
        <input class="input" name="name" placeholder="نام نماینده" maxlength="120" required aria-label="نام">
        <input class="input input--ltr" name="mobile" placeholder="موبایل (اختیاری)" inputmode="numeric" maxlength="11" aria-label="موبایل">
        <button class="btn btn--primary btn--sm" type="submit"><?= icon('plus', 16) ?><span>افزودن</span></button>
    </form>
    <?php if (!$rows): ?><p class="empty">نمایندگی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>نام</th><th>موبایل</th><th class="num">مشتریان</th><th>وضعیت</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
        <td><?= e($r['name']) ?></td><td class="code"><?= fa((string) $r['mobile']) ?></td><td class="num"><?= fa((int) $r['customers']) ?></td>
        <td><?= (int) $r['is_active'] ? '<span class="badge badge--ok">فعال</span>' : '<span class="badge badge--muted">غیرفعال</span>' ?></td>
        <td><form method="post" action="/agents/<?= (int) $r['id'] ?>/toggle"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">تغییر وضعیت</button></form></td>
    </tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
</section>
