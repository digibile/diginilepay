<?php /** @var list<array> $rows @var string $status @var int $me */
use App\Services\DocumentService as D;
$tone = ['pending' => 'warn', 'approved' => 'ok', 'rejected' => 'bad']; ?>
<section class="card">
    <div class="card__head"><h2>بررسی مدارک</h2></div>
    <p class="hint">مدارک بارگذاری‌شده‌ی مشتریان را کاربری غیر از بارگذارنده تأیید یا رد می‌کند. در «سیاست اعتباری» می‌توان تأیید تسهیلات را به «کارت ملی» تأییدشده منوط کرد.</p>
    <div class="tabs"><?php foreach (D::STATUS as $k => $l): ?><a class="tabs__link<?= $status === $k ? ' is-active' : '' ?>" href="/documents?status=<?= e($k) ?>"><?= e($l) ?></a><?php endforeach; ?></div>
    <?php if (!$rows): ?><p class="empty">موردی وجود ندارد.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>مشتری</th><th>نوع</th><th>فایل</th><th>بارگذارنده</th><th>تاریخ</th><th><?= $status === 'pending' ? 'تصمیم' : 'نتیجه' ?></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
        <td><a href="/customers/<?= (int) $r['customer_id'] ?>"><?= e($r['full_name']) ?></a></td>
        <td><?= e(D::TYPES[$r['doc_type']] ?? $r['doc_type']) ?></td>
        <td><a href="/documents/file?id=<?= (int) $r['id'] ?>"><?= icon('download', 16) ?> <?= e($r['original']) ?></a></td>
        <td><?= e((string) ($r['uploader'] ?? 'مشتری (پرتال)')) ?></td><td><?= jdate($r['created_at'], true) ?></td>
        <td><?php if ($status === 'pending'): ?>
            <?php if ((int) $r['uploaded_by'] === $me): ?><small class="muted">باید کاربر دیگری بررسی کند</small><?php else: ?>
            <form class="dc-decide" data-confirm="نتیجه‌ی بررسی ثبت شود؟" method="post" action="/documents/<?= (int) $r['id'] ?>/decide"><?= csrf_field() ?>
                <input class="input" name="note" maxlength="250" placeholder="دلیل (برای رد الزامی)" aria-label="دلیل">
                <button class="btn btn--success btn--sm" name="decision" value="approve" type="submit">تأیید</button>
                <button class="btn btn--danger btn--sm" name="decision" value="reject" type="submit">رد</button></form><?php endif; ?>
            <?php else: ?><?= badge(D::STATUS[$r['status']], $tone[$r['status']]) ?> <small class="muted"><?= e((string) ($r['reviewer'] ?? '')) ?><?= $r['reject_reason'] ? ' — ' . e($r['reject_reason']) : '' ?></small><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
