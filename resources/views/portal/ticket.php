<?php /** @var array $t @var list<array> $msgs */ ?>
<h1 class="portal-title">#<?= fa((string) $t['id']) ?> — <?= e($t['subject']) ?></h1>
<section class="card">
    <ul class="pt-thread">
    <?php foreach ($msgs as $m): $mine = $m['author'] === 'customer'; ?><li class="pt-msg<?= $mine ? ' pt-msg--mine' : '' ?>"><header><strong><?= $mine ? 'شما' : 'پشتیبانی' ?></strong> <small class="muted"><?= jdate($m['created_at'], true) ?></small></header><p><?= nl2br(e($m['body'])) ?></p><?php foreach ($files[(int) $m['id']] ?? [] as $f): ?><a class="pt-file" href="/portal/tickets/file?id=<?= (int) $f['id'] ?>"><?= icon('download', 16) ?><?= e($f['original']) ?></a><?php endforeach; ?></li>
    <?php endforeach; ?></ul>
    <?php if ($t['status'] === 'closed'): ?><p class="portal-empty">این درخواست بسته شده است. برای موضوع تازه <a href="/portal/tickets">درخواست جدید ثبت کنید</a>.</p>
    <?php else: ?>
    <form class="form" method="post" enctype="multipart/form-data" action="/portal/tickets/<?= (int) $t['id'] ?>/reply"><?= csrf_field() ?>
        <div class="field"><label for="pr_body">پیام شما</label><textarea class="input" id="pr_body" name="body" rows="3" maxlength="2000" required></textarea></div>
        <div class="field"><label for="pr_files">پیوست (اختیاری؛ حداکثر 3 فایل، هرکدام تا 2 مگابایت؛ تصویر یا PDF)</label><input class="input" id="pr_files" type="file" name="files[]" multiple accept="image/png,image/jpeg,image/webp,application/pdf"></div>
        <button class="btn btn--primary" type="submit">ارسال</button>
    </form><?php endif; ?>
</section>
