<?php /** @var list<array> $rows @var string $status @var int $me @var int $threshold */
$tabs = ['pending' => 'در انتظار', 'approved' => 'تأییدشده', 'rejected' => 'ردشده', 'cancelled' => 'جایگزین‌شده']; ?>
<section class="card">
    <div class="card__head"><h2>تأیید سقف اعتبار</h2></div>
    <p class="hint"><?= $threshold > 0 ? 'افزایش سقف بیش از ' . money($threshold) . ' باید کاربر دیگری تأیید کند. ثبت‌کننده نمی‌تواند درخواست خودش را تأیید کند.' : 'آستانه‌ی تأیید در «سیاست اعتباری» تعریف نشده است (0)؛ درخواست جدیدی ساخته نمی‌شود.' ?></p>
    <div class="tabs"><?php foreach ($tabs as $k => $l): ?><a class="tabs__link<?= $status === $k ? ' is-active' : '' ?>" href="/credit-requests?status=<?= e($k) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
    <?php if (!$rows): ?><p class="empty">موردی وجود ندارد.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>مشتری</th><th>سقف فعلی</th><th>سقف درخواستی</th><th>ثبت‌کننده</th><th>تاریخ</th><th><?= $status === 'pending' ? 'تصمیم' : 'نتیجه' ?></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><a href="/customers/<?= (int) $r['cid'] ?>"><?= e($r['full_name']) ?></a></td><td><?= money((int) $r['old_limit']) ?></td><td><?= money((int) $r['new_limit']) ?></td><td><?= e($r['requester']) ?></td><td><?= jdate($r['created_at'], true) ?></td>
        <td><?php if ($status === 'pending'): ?>
            <?php if ((int) $r['requested_by'] === $me): ?><small class="muted">باید کاربر دیگری تصمیم بگیرد</small><?php else: ?>
            <form class="cr-decide" data-confirm="تصمیم شما ثبت شود؟" method="post" action="/credit-requests/<?= (int) $r['id'] ?>/decide"><?= csrf_field() ?>
                <input class="input" name="note" maxlength="250" placeholder="دلیل (برای رد الزامی)" aria-label="دلیل">
                <button class="btn btn--success btn--sm" name="decision" value="approve" type="submit">تأیید</button>
                <button class="btn btn--danger btn--sm" name="decision" value="reject" type="submit">رد</button></form><?php endif; ?>
            <?php else: ?><?= e((string) ($r['decider'] ?? '—')) ?><?= $r['decision_note'] ? ' — ' . e($r['decision_note']) : '' ?><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
