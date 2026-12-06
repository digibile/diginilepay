<?php /** @var array $cfg @var array|null $scan @var array $runs @var array $errors */
?>
<section class="card gsync-hero">
  <div class="card__head"><div><h2>مرکز همگام‌سازی سرور و GitHub</h2><p class="hint">مقایسه فایل‌های واقعی سرور با مخزن و ارسال انتخابی تغییرات، بدون جایگزینی کورکورانه شاخه.</p></div><?= badge(!empty($cfg['enabled']) ? 'فعال' : 'غیرفعال', !empty($cfg['enabled']) ? 'ok' : 'muted') ?></div>
  <div class="gsync-flow"><div><span class="gsync-icon">⌘</span><strong>سرور عملیاتی</strong><small>فایل‌های مجاز پروژه</small></div><span class="gsync-arrow">⇄</span><div><span class="gsync-icon">GitHub</span><strong>مخزن مقصد</strong><small><?= e($cfg['repository'] ?: 'تنظیم نشده') ?> / <?= e($cfg['branch']) ?></small></div></div>
  <div class="gsync-safety"><strong>حفاظت از اطلاعات حساس</strong><span>فایل‌های محیطی، کلیدها، نسخه‌های پشتیبان، گزارش‌ها، فایل‌های ذخیره‌سازی، وابستگی‌ها و پوشه‌های مخفی ارسال نمی‌شوند. حذف فایل از GitHub نیز انجام نمی‌شود.</span></div>
</section>

<?php if ($errors): ?><section class="notice notice--warning"><?php foreach ($errors as $error): ?><p><?= e($error) ?></p><?php endforeach; ?></section><?php endif; ?>

<section class="card">
  <div class="card__head"><h2>تنظیمات اتصال (ویژه مدیر ارشد)</h2></div>
  <form class="form" method="post" action="/github-sync/settings">
    <?= csrf_field() ?>
    <div class="form-grid">
      <div class="field"><label for="gs_repo">مخزن GitHub</label><input class="input input--ltr" id="gs_repo" name="repository" value="<?= e($cfg['repository']) ?>" placeholder="digibile/diginilepay" required><small class="hint">فرمت owner/repository</small></div>
      <div class="field"><label for="gs_branch">شاخه مقصد</label><input class="input input--ltr" id="gs_branch" name="branch" value="<?= e($cfg['branch']) ?>" placeholder="main" required><small class="hint">برای امنیت بهتر، شاخه انتشار یا شاخه کاری اختصاصی را انتخاب کنید.</small></div>
      <div class="field gsync-token"><label for="gs_token">توکن دسترسی GitHub</label><input class="input input--ltr" id="gs_token" name="token" type="password" autocomplete="new-password" placeholder="<?= !empty($cfg['token_set']) ? 'توکن ذخیره شده است؛ برای حفظ آن خالی بگذارید' : 'توکن با مجوز Contents: Read and write' ?>"><small class="hint"><?= !empty($cfg['token_set']) ? 'توکن قبلی رمزنگاری شده و قابل مشاهده نیست.' : 'برای اتصال اولیه، توکن با دسترسی نوشتن محتوا لازم است.' ?></small></div>
      <div class="field"><label for="gs_pw">رمز عبور فعلی مدیر ارشد</label><input class="input" id="gs_pw" name="current_password" type="password" autocomplete="current-password" required></div>
    </div>
    <label class="gsync-toggle"><input type="checkbox" name="enabled" value="1" <?= !empty($cfg['enabled']) ? 'checked' : '' ?>><span><strong>فعال‌سازی همگام‌سازی</strong><small>تا زمانی که اتصال آزمایش و تنظیمات ذخیره نشده باشد، اسکن و ارسال فعال نمی‌شود.</small></span></label>
    <div class="gsync-actions"><button class="btn btn--primary" type="submit" data-keep-label>ذخیره تنظیمات امن</button></div>
  </form>
  <div class="gsync-secondary">
    <form method="post" action="/github-sync/test"><?= csrf_field() ?><button class="btn btn--secondary btn--sm" type="submit" data-keep-label>آزمایش اتصال و مجوز نوشتن</button></form>
    <form method="post" action="/github-sync/scan"><?= csrf_field() ?><button class="btn btn--secondary btn--sm" type="submit" <?= empty($cfg['enabled']) || empty($cfg['token_set']) ? 'disabled' : '' ?> data-keep-label>اسکن و مقایسه فایل‌های سرور</button></form>
    <form method="post" action="/github-sync/fetch-package" class="gsync-fetch-form">
      <?= csrf_field() ?>
      <label for="gs_fetch_pw">دریافت آخرین بسته انتشار از GitHub (بدون نصب خودکار)</label>
      <input class="input" id="gs_fetch_pw" name="current_password" type="password" autocomplete="current-password" placeholder="رمز فعلی مدیر ارشد" required>
      <button class="btn btn--primary btn--sm" type="submit" <?= empty($cfg['enabled']) || empty($cfg['token_set']) ? 'disabled' : '' ?> data-keep-label>دریافت بسته و بررسی قبل از نصب</button>
    </form>
  </div>
</section>

<?php if ($scan): ?>
<section class="card" id="gsync-results">
  <div class="card__head"><div><h2>گزارش اختلاف فایل‌ها</h2><p class="hint"><?= e($scan['repository']) ?> · شاخه <code class="ltr"><?= e($scan['branch']) ?></code></p></div><?= badge(count($scan['items']) . ' فایل نیازمند بررسی', count($scan['items']) ? 'warn' : 'ok') ?></div>
  <div class="gsync-stats"><div><strong><?= fa(count($scan['items'])) ?></strong><span>جدید یا تغییرکرده روی سرور</span></div><div><strong><?= fa(count($scan['remote_only'] ?? [])) ?></strong><span>فقط در GitHub، بدون حذف</span></div><div><strong><?= fa((int) $scan['local_count']) ?></strong><span>فایل مجاز روی سرور</span></div><div><strong><?= fa((int) $scan['remote_count']) ?></strong><span>فایل در GitHub</span></div></div>
  <?php if (!$scan['items']): ?><div class="notice">اختلافی برای ارسال پیدا نشد؛ فایل‌های مجاز سرور با GitHub یکسان هستند.</div><?php else: ?>
  <form class="form" method="post" action="/github-sync/publish" id="gsync-publish">
    <?= csrf_field() ?><input type="hidden" name="base_sha" value="<?= e($scan['base_sha']) ?>">
    <div class="gsync-selectbar"><strong>انتخاب فایل‌های موردنیاز</strong><span class="hint">فقط فایل‌های تیک‌خورده ارسال می‌شوند؛ حداکثر ۱۰۰ فایل و ۱۰ مگابایت در هر Commit.</span></div>
    <div class="table-wrap"><table class="table gsync-table"><thead><tr><th></th><th>مسیر فایل</th><th>وضعیت</th><th>حجم</th></tr></thead><tbody>
    <?php foreach ($scan['items'] as $i => $f): ?><tr><td><input type="checkbox" name="paths[]" value="<?= e($f['path']) ?>" checked></td><td class="ltr"><?= e($f['path']) ?></td><td><?= badge($f['status'] === 'new' ? 'جدید' : 'تغییرکرده', $f['status'] === 'new' ? 'ok' : 'warn') ?></td><td><?= fa((int) $f['bytes']) ?> بایت</td></tr><?php endforeach; ?>
    </tbody></table></div>
    <div class="gsync-publish-box">
      <div class="field"><label for="gs_message">پیام Commit</label><input class="input" id="gs_message" name="message" maxlength="120" value="Sync selected server changes" required></div>
      <div class="field"><label for="gs_publish_pw">تأیید نهایی با رمز مدیر ارشد</label><input class="input" id="gs_publish_pw" name="current_password" type="password" autocomplete="current-password" required></div>
      <p class="hint">ارسال به‌صورت یک Commit اتمیک انجام می‌شود. اگر شاخه مقصد بعد از این اسکن تغییر کرده باشد، ارسال متوقف می‌شود. فایل‌های حذف‌شده از سرور یا فایل‌های اضافه در GitHub دست‌کاری نمی‌شوند.</p>
      <button class="btn btn--primary" type="submit" data-keep-label>ارسال فایل‌های انتخاب‌شده به GitHub</button>
    </div>
  </form>
  <?php endif; ?>
  <?php if (!empty($scan['remote_only'])): ?>
    <details class="gsync-remote-only"><summary>فایل‌های موجود در GitHub که در خروجی امن سرور نیستند (<?= fa(count($scan['remote_only'])) ?>)؛ بدون تغییر باقی می‌مانند</summary><ul><?php foreach ($scan['remote_only'] as $remotePath): ?><li class="ltr"><?= e($remotePath) ?></li><?php endforeach; ?></ul></details>
  <?php endif; ?>
</section>
<?php endif; ?>

<section class="card">
  <div class="card__head"><h2>سوابق همگام‌سازی</h2></div>
  <div class="table-wrap"><table class="table"><thead><tr><th>زمان</th><th>مخزن / شاخه</th><th>فایل‌ها</th><th>وضعیت</th><th>Commit</th><th>شرح</th></tr></thead><tbody>
  <?php foreach ($runs as $run): ?><tr><td><?= jdate($run['created_at'], true) ?></td><td class="ltr"><?= e($run['repository']) ?> / <?= e($run['branch_name']) ?></td><td><?= fa((int) $run['files_count']) ?></td><td><?= badge($run['status'] === 'success' ? 'موفق' : 'ناموفق', $run['status'] === 'success' ? 'ok' : 'bad') ?></td><td class="ltr"><?= e($run['commit_sha'] ? substr($run['commit_sha'], 0, 12) : '—') ?></td><td><?= e($run['summary']) ?></td></tr><?php endforeach; ?>
  <?php if (!$runs): ?><tr><td colspan="6" class="muted">هنوز عملیاتی ثبت نشده است.</td></tr><?php endif; ?>
  </tbody></table></div>
</section>

