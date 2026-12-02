<?php /** @var array $r @var string $t */
$st = ['new' => ['تازه', 'ok'], 'changed' => ['تغییر', 'warn'], 'same' => ['بدون تغییر', 'muted']];
$m = $r['manifest'];
?>
<section class="card">
    <div class="card__head"><h2><?= e($m['name']) ?> <small class="ltr"><?= e($m['version']) ?></small></h2><a class="btn btn--ghost btn--sm" href="/updates" data-keep-label>انصراف</a></div>
    <?php if ($m['description'] !== ''): ?><p><?= e($m['description']) ?></p><?php endif; ?>
    <p class="hint">SHA-256 بسته: <code class="ltr"><?= e($r['sha256']) ?></code> · <?= $r['signed'] ? 'امضا تأیید شد ✔' : 'بدون امضا ⚠' ?></p>
    <?php foreach ($r['warnings'] as $w): ?><div class="notice notice--warning"><?= e($w) ?></div><?php endforeach; ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>مسیر</th><th>وضعیت</th></tr></thead>
        <tbody>
        <?php foreach ($r['files'] as $f): ?><tr><td class="ltr"><?= e($f['path']) ?></td><td><?= badge($st[$f['status']][0], $st[$f['status']][1]) ?></td></tr><?php endforeach; ?>
        <?php foreach ($m['delete'] as $d): ?><tr><td class="ltr"><?= e($d) ?></td><td><?= badge('حذف', 'bad') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <?php if ($r['migrations']): ?><p>مهاجرت‌های دیتابیس که اجرا می‌شود: <?php foreach ($r['migrations'] as $mg): ?><code class="ltr"><?= e($mg) ?></code> <?php endforeach; ?></p>
    <div class="notice notice--warning">پیش از نصب از دیتابیس پشتیبان بگیرید؛ مهاجرت‌ها برگشت‌پذیر نیستند.</div><?php endif; ?>
    <form class="form" method="post" action="/updates/install" data-confirm="بسته نصب شود؟"><?= csrf_field() ?><input type="hidden" name="t" value="<?= e($t) ?>">
        <div class="field"><label for="upd_pw">رمز عبور فعلی شما (برای تأیید)</label><input class="input input--ltr" id="upd_pw" name="current_password" type="password" autocomplete="current-password" required></div>
        <button class="btn btn--primary" type="submit" data-keep-label>نصب بسته</button>
    </form>
</section>
