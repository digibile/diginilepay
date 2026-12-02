<?php /** @var list<array> $rows @var list<string> $missing */
use App\Services\DocumentService as D;
$tone = ['pending' => ['در انتظار بررسی', 'warn'], 'approved' => ['تأییدشده', 'ok'], 'rejected' => ['ردشده', 'bad']]; ?>
<h1 class="portal-title">مدارک من</h1>
<section class="card">
    <header class="card__head"><h2>بارگذاری مدرک</h2></header>
    <?php if ($missing): ?><p class="hint">برای بررسی تسهیلات، این مدارک باید تأیید شوند: <strong><?= e(implode('، ', $missing)) ?></strong></p><?php endif; ?>
    <form class="form" method="post" enctype="multipart/form-data" action="/portal/documents"><?= csrf_field() ?>
        <div class="field"><label for="pd_type">نوع مدرک</label><select class="input" id="pd_type" name="doc_type"><?php foreach (D::TYPES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="pd_files">فایل (تصویر PNG/JPG/WebP یا PDF، تا 2 مگابایت)</label><input class="input" id="pd_files" type="file" name="files[]" accept="image/png,image/jpeg,image/webp,application/pdf" required></div>
        <button class="btn btn--primary" type="submit">ارسال مدرک</button>
    </form>
</section>
<section class="card">
    <header class="card__head"><h2>مدارک ارسال‌شده</h2></header>
    <?php if (!$rows): ?><p class="portal-empty">هنوز مدرکی ارسال نکرده‌اید.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>نوع</th><th>فایل</th><th>وضعیت</th><th>تاریخ</th></tr></thead><tbody>
    <?php foreach ($rows as $r): [$l, $t] = $tone[$r['status']] ?? [$r['status'], 'muted']; ?><tr><td><?= e(D::TYPES[$r['doc_type']] ?? $r['doc_type']) ?></td><td><?= e($r['original']) ?></td><td><?= badge($l, $t) ?><?= $r['reject_reason'] ? ' <small class="muted">' . e($r['reject_reason']) . '</small>' : '' ?></td><td><?= jdate($r['created_at'], true) ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
