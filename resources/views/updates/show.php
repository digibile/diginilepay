<?php /** @var array $u @var array $status @var bool $canRollback */ ?>
<section class="card">
    <div class="card__head"><h2><?= e($u['name']) ?> <small class="ltr"><?= e($u['version']) ?></small></h2><a class="btn btn--ghost btn--sm" href="/updates" data-keep-label>بازگشت</a></div>
    <p>وضعیت: <strong><?= e($status[$u['status']] ?? $u['status']) ?></strong> · شروع: <?= jdate($u['created_at'], true) ?> · پایان: <?= jdate($u['finished_at'], true) ?> · <?= $u['signed'] ? 'امضاشده' : 'بدون امضا' ?></p>
    <?php $meta = json_decode((string) ($u['release_notes_json'] ?? ''), true) ?: []; $notes = (array) ($meta['notes'] ?? []); $sourceCommit = (string) ($meta['source_commit'] ?? ''); $archiveExists = is_file(\App\Services\UpdateService::releasePackagePath((int) $u['id'])); ?>
    <div class="upd-tools"><?php if ($archiveExists): ?><a class="btn btn--primary btn--sm" href="/updates/<?= (int) $u['id'] ?>/package">دانلود بسته اصلی این انتشار</a><?php else: ?><span class="notice notice--warning">آرشیو ZIP برای این سابقه‌ی قدیمی ذخیره نشده است.</span><?php endif; ?></div>
    <?php if ($sourceCommit !== '' && preg_match('/^[a-f0-9]{40}$/i', $sourceCommit)): ?><p class="hint">کد منبع این انتشار: <a class="ltr" href="https://github.com/digibile/diginilepay/commit/<?= e($sourceCommit) ?>" target="_blank" rel="noopener noreferrer"><?= e($sourceCommit) ?></a></p><?php endif; ?>
    <?php if ($u['migrations']): ?><p>مهاجرت‌ها: <code class="ltr"><?= e($u['migrations']) ?></code></p><?php endif; ?>
    <?php $meta = json_decode((string) ($u['release_notes_json'] ?? ''), true) ?: []; $notes = (array) ($meta['notes'] ?? []); $sourceCommit = (string) ($meta['source_commit'] ?? ''); $archiveExists = is_file(\App\Services\UpdateService::releasePackagePath((int) $u['id'])); ?>
    <?php if ($notes): ?><section class="card"><h3>گزارش تغییرات اعمال‌شده</h3>
        <?php foreach (['summary' => 'خلاصه', 'added' => 'قابلیت‌های اضافه‌شده', 'changed' => 'بهبودها و تغییرات', 'fixed' => 'اشکال‌های رفع‌شده', 'security' => 'اصلاحات امنیتی', 'database' => 'تغییرات پایگاه داده'] as $key => $label): if (!empty($notes[$key])): ?>
            <h4><?= e($label) ?></h4><?php if (is_array($notes[$key])): ?><ul><?php foreach ($notes[$key] as $line): ?><li><?= e((string) $line) ?></li><?php endforeach; ?></ul><?php else: ?><p><?= e((string) $notes[$key]) ?></p><?php endif; ?>
        <?php endif; endforeach; ?>
        <?php if (!empty($notes['areas']) && is_array($notes['areas'])): ?><h4>بخش‌های تحت تأثیر</h4><ul><?php foreach ($notes['areas'] as $area): ?><li><?= e((string) $area) ?></li><?php endforeach; ?></ul><?php endif; ?>
        <?php if (!empty($meta['files']) && is_array($meta['files'])): ?><h4>فهرست فایل‌های ایجادشده و توسعه‌یافته</h4><div class="table-wrap"><table class="table"><thead><tr><th>مسیر فایل</th><th>نوع تغییر</th><th>مشاهده</th></tr></thead><tbody><?php foreach ($meta['files'] as $file): $path = (string) ($file['path'] ?? ''); $fileStatus = (string) ($file['status'] ?? ''); $fileAction = (string) ($file['action'] ?? ''); $fileUrl = preg_match('/^[a-f0-9]{40}$/i', $sourceCommit) && preg_match('#^[A-Za-z0-9._/-]+$#', $path) && !str_contains($path, '..') ? 'https://github.com/digibile/diginilepay/blob/' . rawurlencode($sourceCommit) . '/' . implode('/', array_map('rawurlencode', explode('/', $path))) : ''; ?><tr><td class="ltr"><?= e($path) ?></td><td><?= e($fileStatus === 'new' ? 'ایجادشده' : ($fileStatus === 'changed' ? 'تغییریافته' : ($fileStatus === 'same' ? 'بدون تغییر' : ($fileStatus === 'protected' ? 'محافظت‌شده' : $fileStatus)))) ?></td><td><?php if ($fileUrl !== ''): ?><a href="<?= e($fileUrl) ?>" target="_blank" rel="noopener noreferrer">مشاهده در GitHub</a><?php else: ?><span class="muted">پیوند منبع ثبت نشده</span><?php endif; ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    </section><?php else: ?><div class="notice notice--muted">این بسته گزارش ساختاریافته نداشته است؛ فهرست فایل‌ها و گزارش اجرایی در ادامه آمده است.</div><?php endif; ?>
    <p class="hint">SHA-256: <code class="ltr"><?= e($u['package_sha256']) ?></code></p>
    <pre class="upd-log ltr" dir="auto"><?= e((string) $u['log']) ?></pre>
    <?php if ($canRollback): ?>
    <form class="form" method="post" action="/updates/<?= (int) $u['id'] ?>/rollback" data-confirm="فایل‌ها به نسخه‌ی قبل برگردد؟ مهاجرت‌های دیتابیس برنمی‌گردند."><?= csrf_field() ?>
        <div class="field"><label for="rb_pw">رمز عبور فعلی (برای بازگردانی فایل‌ها)</label><input class="input input--ltr" id="rb_pw" name="current_password" type="password" autocomplete="current-password" required></div>
        <button class="btn btn--ghost" type="submit" data-keep-label>بازگردانی فایل‌ها به نسخه‌ی قبل</button>
    </form>
    <?php endif; ?>
</section>
