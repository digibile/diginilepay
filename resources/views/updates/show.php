<?php /** @var array $u @var array $status @var bool $canRollback */ ?>
<section class="card">
    <div class="card__head"><h2><?= e($u['name']) ?> <small class="ltr"><?= e($u['version']) ?></small></h2><a class="btn btn--ghost btn--sm" href="/updates" data-keep-label>بازگشت</a></div>
    <p>وضعیت: <strong><?= e($status[$u['status']] ?? $u['status']) ?></strong> · شروع: <?= jdate($u['created_at'], true) ?> · پایان: <?= jdate($u['finished_at'], true) ?> · <?= $u['signed'] ? 'امضاشده' : 'بدون امضا' ?></p>
    <?php if ($u['migrations']): ?><p>مهاجرت‌ها: <code class="ltr"><?= e($u['migrations']) ?></code></p><?php endif; ?>
    <p class="hint">SHA-256: <code class="ltr"><?= e($u['package_sha256']) ?></code></p>
    <pre class="upd-log ltr" dir="auto"><?= e((string) $u['log']) ?></pre>
    <?php if ($canRollback): ?>
    <form class="form" method="post" action="/updates/<?= (int) $u['id'] ?>/rollback" data-confirm="فایل‌ها به نسخه‌ی قبل برگردد؟ مهاجرت‌های دیتابیس برنمی‌گردند."><?= csrf_field() ?>
        <div class="field"><label for="rb_pw">رمز عبور فعلی (برای بازگردانی فایل‌ها)</label><input class="input input--ltr" id="rb_pw" name="current_password" type="password" autocomplete="current-password" required></div>
        <button class="btn btn--ghost" type="submit" data-keep-label>بازگردانی فایل‌ها به نسخه‌ی قبل</button>
    </form>
    <?php endif; ?>
</section>
