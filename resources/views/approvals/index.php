<?php /** @var list<array> $rows @var string $status @var int $me */
use App\Services\ApprovalService as A; ?>
<section class="card">
    <div class="card__head"><h2>تأییدهای دومرحله‌ای</h2></div>
    <p class="hint">مسدودسازی مشتری و تسویه‌های بزرگ فروشنده پیش از اجرا باید کاربر دیگری تأیید کند. ثبت‌کننده نمی‌تواند خودش تصمیم بگیرد. آستانه‌ها در «پیامک و درگاه‌ها» تنظیم می‌شوند.</p>
    <div class="tabs"><?php foreach (A::STATUS as $k => $l): ?><a class="tabs__link<?= $status === $k ? ' is-active' : '' ?>" href="/approvals?status=<?= e($k) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
    <?php if (!$rows): ?><p class="empty">موردی وجود ندارد.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>نوع</th><th>مورد</th><th>مبلغ</th><th>دلیل</th><th>ثبت‌کننده</th><th>تاریخ</th><th><?= $status === 'pending' ? 'تصمیم' : 'نتیجه' ?></th></tr></thead><tbody>
    <?php foreach ($rows as $r): $isC = $r['kind'] === 'customer_block'; ?><tr>
        <td><?= e(A::KINDS[$r['kind']] ?? $r['kind']) ?></td>
        <td><?php $link = ['customer_block' => '/customers/', 'settlement' => '/merchants/', 'order_refund' => '/orders/', 'journal_reverse' => '/journal/'][$r['kind']] ?? '/'; $tn = (string) ($r['target_name'] ?? ''); if ($tn === '') { $tn = ($r['kind'] === 'order_refund' ? 'سفارش #' : 'سند #') . fa((string) $r['target_id']); } ?><a href="<?= $link . (int) $r['target_id'] ?>"><?= e($tn) ?></a></td>
        <td><?= (int) $r['amount'] > 0 ? money((int) $r['amount']) : '—' ?></td><td><?= e((string) $r['reason']) ?></td><td><?= e($r['requester']) ?></td><td><?= jdate($r['created_at'], true) ?></td>
        <td><?php if ($status === 'pending'): ?>
            <?php if ((int) $r['requested_by'] === $me): ?><small class="muted">باید کاربر دیگری تصمیم بگیرد</small><?php else: ?>
            <form class="ap-decide" data-confirm="تصمیم شما ثبت و در صورت تأیید همین حالا اجرا شود؟" method="post" action="/approvals/<?= (int) $r['id'] ?>/decide"><?= csrf_field() ?>
                <input class="input" name="note" maxlength="250" placeholder="توضیح (برای رد الزامی)" aria-label="توضیح">
                <button class="btn btn--success btn--sm" name="decision" value="approve" type="submit">تأیید و اجرا</button>
                <button class="btn btn--danger btn--sm" name="decision" value="reject" type="submit">رد</button></form><?php endif; ?>
            <?php else: ?><?= e((string) ($r['decider'] ?? '—')) ?><?= $r['decision_note'] ? ' — ' . e($r['decision_note']) : '' ?><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
