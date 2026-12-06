<?php /** @var array $r @var string $t */
$st = ['new' => ['تازه، نصب می‌شود', 'ok'], 'changed' => ['به‌روزرسانی می‌شود', 'warn'], 'same' => ['قبلاً نصب شده', 'muted'], 'protected' => ['نسخه فعلی حفظ می‌شود', 'muted']];
$m = $r['manifest'];
?>
<section class="card">
    <div class="card__head"><h2><?= e($m['name']) ?> <small class="ltr"><?= e($m['version']) ?></small></h2><a class="btn btn--ghost btn--sm" href="/updates" data-keep-label>انصراف</a></div>
    <?php if ($m['description'] !== ''): ?><p><?= e($m['description']) ?></p><?php endif; ?>
    <p class="hint">نسخه‌ی نصب‌شده: <strong class="ltr"><?= e($curVersion ?? '') ?></strong> · نسخه‌ی بسته: <strong class="ltr"><?= e($m['version']) ?></strong></p>
    <p class="hint">SHA-256 بسته: <code class="ltr"><?= e($r['sha256']) ?></code> · <?= $r['signed'] ? 'امضا تأیید شد ✔' : 'بدون امضا ⚠' ?></p>
    <?php $notes = is_array($m['release_notes'] ?? null) ? $m['release_notes'] : []; ?>
    <?php if ($notes): ?><section class="notice"><strong>شرح تغییرات این بسته</strong>
        <?php foreach (['summary' => 'خلاصه', 'added' => 'قابلیت‌های جدید', 'changed' => 'بهبودها و اصلاحات', 'fixed' => 'رفع اشکال‌ها', 'security' => 'امنیت', 'database' => 'تغییرات داده و ساختار'] as $key => $label): if (!empty($notes[$key])): ?>
            <h3><?= e($label) ?></h3><?php if (is_array($notes[$key])): ?><ul><?php foreach ($notes[$key] as $line): ?><li><?= e((string) $line) ?></li><?php endforeach; ?></ul><?php else: ?><p><?= e((string) $notes[$key]) ?></p><?php endif; ?>
        <?php endif; endforeach; ?>
        <?php if (!empty($notes['areas']) && is_array($notes['areas'])): ?><h3>بخش‌های تحت تأثیر</h3><ul><?php foreach ($notes['areas'] as $area): ?><li><?= e((string) $area) ?></li><?php endforeach; ?></ul><?php endif; ?>
    </section><?php endif; ?>
    <?php foreach ($r['warnings'] as $w): ?><div class="notice notice--warning"><?= e($w) ?></div><?php endforeach; ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>مسیر</th><th>وضعیت</th></tr></thead>
        <tbody>
        <?php foreach ($r['files'] as $f): ?><tr><td class="ltr"><?= e($f['path']) ?></td><td><?= badge($st[$f['status']][0], $st[$f['status']][1]) ?></td></tr><?php endforeach; ?>
        <?php foreach ($m['delete'] as $d): ?><tr><td class="ltr"><?= e($d) ?></td><td><?= badge('حذف', 'bad') ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    <?php if ($r['migrations']): ?><p>مهاجرت‌های دیتابیس که اجرا می‌شود: <?php foreach ($r['migrations'] as $mg): ?><code class="ltr"><?= e($mg) ?></code> <?php endforeach; ?></p>
    <div class="notice notice--warning">پیش از نصب از دیتابیس پشتیبان بگیرید؛ مهاجرت‌ها برگشت‌پذیر نیستند.</div><?php endif; ?>
    <form class="form" method="post" action="/updates/install" data-confirm="عملیات انتخاب‌شده اجرا شود؟"><?= csrf_field() ?><input type="hidden" name="t" value="<?= e($t) ?>">
        <div class="field"><label for="upd_mode">نوع عملیات</label><select class="input" id="upd_mode" name="mode" required>
            <?php if (version_compare($m['version'], $curVersion ?? '0.0.0') > 0): ?><option value="upgrade" selected>ارتقا به نسخه‌ی جدیدتر</option>
            <?php elseif (version_compare($m['version'], $curVersion ?? '0.0.0') === 0): ?><option value="repair" selected>تعمیر نصب ناقص</option>
            <?php else: ?><option value="reconcile" selected>تکمیل موارد نصب‌نشده بدون بازنویسی نسخه فعلی</option><?php endif; ?>
            <?php if (version_compare($m['version'], $curVersion ?? '0.0.0') === 0): ?><option value="reinstall">نصب مجدد صریح همین نسخه</option><?php endif; ?>
        </select></div>
        <?php if (version_compare($m['version'], $curVersion ?? '0.0.0') < 0): ?><div class="notice notice--warning">این بسته قدیمی است: فقط فایل‌های غایب و مهاجرت‌های ثبت‌نشده‌ی موجود در همین بسته بررسی و اعمال می‌شوند. فایل‌های فعلی، نسخه برنامه و فایل‌های حذف‌شده توسط بسته حفظ می‌شوند؛ هیچ بازگشت نسخه‌ای انجام نمی‌شود.</div><?php else: ?><div class="notice notice--warning">فقط فایل‌های تغییرکرده و مهاجرت‌های ثبت‌نشده‌ی همین بسته اعمال می‌شوند. پیش از نصب از دیتابیس و فایل‌ها پشتیبان تهیه می‌شود.</div><?php endif; ?>
        <div class="field"><label for="upd_pw">رمز عبور فعلی شما (برای تأیید)</label><input class="input input--ltr" id="upd_pw" name="current_password" type="password" autocomplete="current-password" required></div>
        <button class="btn btn--primary" type="submit" data-keep-label>اجرای عملیات انتخاب‌شده</button>
    </form>
</section>
