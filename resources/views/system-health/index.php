<?php /** @var array $checks @var int $okCount @var int $totalChecks @var array $disk @var array $memory @var string $loadText @var string $phpSapi @var string $timezone @var string $serverTime */ ?>
<section class="card">
  <div class="card__head">
    <div><h2>مرکز سلامت سرور و سامانه</h2><p class="hint">گزارش فقط‌خواندنی از وضعیت اجرای برنامه، وابستگی‌ها و منابع میزبان</p></div>
    <?= badge($okCount . ' از ' . $totalChecks . ' بررسی سالم', $okCount === $totalChecks ? 'ok' : 'warn') ?>
  </div>
  <div class="upd-tools">
    <a class="btn btn--secondary btn--sm" href="/updates">بازگشت به مدیریت به‌روزرسانی</a>
    <a class="btn btn--ghost btn--sm" href="/github-sync">همگام‌سازی GitHub</a>
  </div>
  <div class="health-grid">
    <div class="notice"><strong>فضای دیسک</strong><p><?= e($disk['free']) ?> آزاد از <?= e($disk['total']) ?></p>
      <?php if ($disk['percent'] !== null): ?><progress max="100" value="<?= (int) $disk['percent'] ?>" style="width:100%"></progress><small><?= fa((int) $disk['percent']) ?>٪ مصرف‌شده</small><?php endif; ?>
    </div>
    <div class="notice"><strong>حافظه PHP</strong><p>سقف: <code class="ltr"><?= e($memory['limit']) ?></code></p><small>بیشترین مصرف این درخواست: <?= e($memory['peak']) ?></small></div>
    <div class="notice"><strong>میانگین بار میزبان</strong><p class="ltr"><?= e($loadText) ?></p><small>۱، ۵ و ۱۵ دقیقه؛ در صورت پشتیبانی سیستم‌عامل</small></div>
    <div class="notice"><strong>محیط اجرا</strong><p><code class="ltr"><?= e(PHP_VERSION) ?></code> · <?= e($phpSapi) ?></p><small><?= e($timezone) ?> · <?= e($serverTime) ?></small></div>
  </div>
</section>
<section class="card">
  <div class="card__head"><h2>بررسی‌های سلامت</h2><span class="hint">اطلاعات محرمانه و مقادیر فایل محیطی نمایش داده نمی‌شوند.</span></div>
  <div class="table-wrap"><table class="table">
    <thead><tr><th>مورد بررسی</th><th>وضعیت</th><th>جزئیات</th></tr></thead>
    <tbody>
      <?php foreach ($checks as $check): ?>
      <tr><td><?= e($check['label']) ?></td><td><?= badge($check['ok'] ? 'سالم' : 'نیازمند بررسی', $check['ok'] ? 'ok' : 'warn') ?></td><td><?= e($check['detail']) ?></td></tr>
      <?php endforeach; ?>
    </tbody>
  </table></div>
  <p class="hint">این صفحه فرمان سیستمی اجرا نمی‌کند، سرویس‌ها را راه‌اندازی مجدد نمی‌کند و هیچ تنظیمی را تغییر نمی‌دهد. برای بررسی سرویس‌های سطح سیستم‌عامل، از دسترسی SSH و گزارش‌های میزبان استفاده کنید.</p>
</section>
