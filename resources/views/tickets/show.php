<?php use App\Modules\Lending\TicketController as T; use App\Core\Auth; /** @var array $t @var list<array> $msgs @var list<array> $users */
$can = Auth::can('tickets.manage'); ?>
<section class="card">
    <div class="card__head"><h2>#<?= fa((string) $t['id']) ?> — <?= e($t['subject']) ?></h2><?= badge(T::STATUSES[$t['status']] ?? $t['status'], $t['status'] === 'closed' ? 'muted' : ($t['status'] === 'open' ? 'warn' : 'info')) ?></div>
    <dl class="tk-facts">
        <div><dt>مشتری</dt><dd><?= $t['customer_id'] ? '<a href="/customers/' . (int) $t['customer_id'] . '">' . e($t['customer_name']) . '</a>' : '—' ?></dd></div>
        <div><dt>دسته</dt><dd><?= e(T::CATEGORIES[$t['category']] ?? $t['category']) ?></dd></div>
        <div><dt>اولویت</dt><dd><?= e(T::PRIORITIES[$t['priority']] ?? $t['priority']) ?></dd></div>
        <div><dt>مسئول</dt><dd><?= e((string) ($t['assignee'] ?? '—')) ?></dd></div>
        <div><dt>ایجاد</dt><dd><?= jdate($t['created_at'], true) ?></dd></div>
    </dl>
    <?php if ($can): ?>
    <div class="tk-actions">
        <form method="post" action="/tickets/<?= (int) $t['id'] ?>/assign"><?= csrf_field() ?>
            <select class="input" name="user_id" aria-label="مسئول"><option value="0">بدون مسئول</option><?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"<?= (int) $t['assigned_to'] === (int) $u['id'] ? ' selected' : '' ?>><?= e($u['full_name']) ?></option><?php endforeach; ?></select>
            <button class="btn btn--ghost btn--sm" type="submit">تغییر مسئول</button></form>
        <form method="post" action="/tickets/<?= (int) $t['id'] ?>/status"><?= csrf_field() ?>
            <select class="input" name="status" aria-label="وضعیت"><?php foreach (T::STATUSES as $k => $l): ?><option value="<?= e($k) ?>"<?= $t['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
            <button class="btn btn--ghost btn--sm" type="submit">تغییر وضعیت</button></form>
    </div>
    <?php endif; ?>
</section>
<section class="card">
    <div class="card__head"><h2>گفتگو</h2></div>
    <ul class="tk-thread">
    <?php foreach ($msgs as $m): ?><li class="tk-msg<?= $m['is_internal'] ? ' tk-msg--internal' : '' ?>"><header><strong><?= $m['author'] === 'customer' ? e((string) ($t['customer_name'] ?? 'مشتری')) . ' ' . badge('مشتری', 'info') : e((string) $m['author_name']) ?></strong> <?= $m['is_internal'] ? badge('یادداشت داخلی', 'warn') : '' ?> <small class="muted"><?= jdate($m['created_at'], true) ?></small></header><p><?= nl2br(e($m['body'])) ?></p><?php foreach ($files[(int) $m['id']] ?? [] as $f): ?><a class="tk-file" href="/tickets/file?id=<?= (int) $f['id'] ?>"><?= icon('download', 16) ?><?= e($f['original']) ?> <small class="muted">(<?= fa(number_format((int) ceil($f['size'] / 1024))) ?> کیلوبایت)</small></a><?php endforeach; ?></li>
    <?php endforeach; ?></ul>
    <?php if ($can): ?>
    <form class="form" method="post" enctype="multipart/form-data" action="/tickets/<?= (int) $t['id'] ?>/reply"><?= csrf_field() ?>
        <div class="field"><label for="r_body">پاسخ</label><textarea class="input" id="r_body" name="body" rows="4" maxlength="4000" required></textarea></div>
        <?php $ctx = 'موضوع تیکت: ' . $t['subject'] . "\nدسته: " . (T::CATEGORIES[$t['category']] ?? '') . ($msgs ? "\nآخرین پیام ثبت‌شده: " . end($msgs)['body'] : ''); \App\Core\View::partial('ai-assist', ['target' => '#r_body', 'purpose' => 'ticket_reply', 'context' => $ctx, 'label' => 'پاسخ تیکت']); ?>
        <div class="field"><label for="r_files">پیوست (حداکثر 3 فایل، هرکدام تا 2 مگابایت؛ PNG/JPG/WebP/PDF)</label><input class="input" id="r_files" type="file" name="files[]" multiple accept="image/png,image/jpeg,image/webp,application/pdf"></div>
        <label class="check"><input type="checkbox" name="internal" value="1"> یادداشت داخلی (برای مشتری نمایش داده نمی‌شود)</label>
        <button class="btn btn--primary" type="submit">ثبت</button>
    </form>
    <?php endif; ?>
</section>
