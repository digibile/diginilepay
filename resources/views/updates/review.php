<?php /** @var array $r @var string $t */
$st = ['new' => ['تازه، نصب می‌شود', 'ok'], 'changed' => ['به‌روزرسانی می‌شود', 'warn'], 'same' => ['قبلاً نصب شده', 'muted'], 'protected' => ['نسخه فعلی حفظ می‌شود', 'muted']];
$m = $r['manifest'];
$notes = is_array($m['release_notes'] ?? null) ? $m['release_notes'] : [];
?>
<div class="upd-review-backdrop" role="presentation">
  <section class="upd-review-modal" role="dialog" aria-modal="true" aria-labelledby="upd-review-title">
    <header class="upd-review-head">
      <div><span class="upd-review-eyebrow">بررسی پیش از نصب</span><h2 id="upd-review-title"><?= e($m['name']) ?> <small class="ltr"><?= e($m['version']) ?></small></h2></div>
      <a class="btn btn--ghost btn--sm" href="/updates" data-keep-label aria-label="بستن پنجره">بستن</a>
    </header>
    <div class="upd-review-body">
      <div class="upd-review-version"><span>نسخه فعلی <strong class="ltr"><?= e($curVersion ?? '') ?></strong></span><span>نسخه جدید <strong class="ltr"><?= e($m['version']) ?></strong></span><span><?= $r['signed'] ? 'امضای بسته تأیید شد' : 'بسته بدون امضای دیجیتال است' ?></span></div>
      <?php if ($notes): ?>
        <section class="upd-review-changes"><h3>تغییرات این نسخه</h3>
        <?php foreach (['summary' => 'خلاصه', 'added' => 'امکانات جدید', 'changed' => 'بهبودها', 'fixed' => 'رفع اشکال‌ها', 'security' => 'امنیت', 'database' => 'تغییرات پایگاه داده'] as $key => $label): if (!empty($notes[$key])): ?>
          <div class="upd-review-change"><strong><?= e($label) ?></strong><?php if (is_array($notes[$key])): ?><ul><?php foreach ($notes[$key] as $line): ?><li><?= e((string) $line) ?></li><?php endforeach; ?></ul><?php else: ?><p><?= e((string) $notes[$key]) ?></p><?php endif; ?></div>
        <?php endif; endforeach; ?>
        <?php if (!empty($notes['areas']) && is_array($notes['areas'])): ?><div class="upd-review-change"><strong>بخش‌های تحت تأثیر</strong><ul><?php foreach ($notes['areas'] as $area): ?><li><?= e((string) $area) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        </section>
      <?php else: ?><div class="notice notice--warning">برای این بسته توضیحات تغییرات ساختاریافته ثبت نشده است؛ فهرست فایل‌های تغییرکرده در ادامه قابل مشاهده است.</div><?php endif; ?>
      <?php foreach ($r['warnings'] as $w): ?><div class="notice notice--warning"><?= e($w) ?></div><?php endforeach; ?>
      <details class="upd-review-files"><summary>جزئیات فنی فایل‌ها (<?= fa(count($r['files']) + count($m['delete'])) ?>)</summary><div class="table-wrap"><table class="table"><thead><tr><th>مسیر</th><th>وضعیت</th></tr></thead><tbody>
      <?php foreach ($r['files'] as $f): ?><tr><td class="ltr"><?= e($f['path']) ?></td><td><?= badge($st[$f['status']][0], $st[$f['status']][1]) ?></td></tr><?php endforeach; ?>
      <?php foreach ($m['delete'] as $d): ?><tr><td class="ltr"><?= e($d) ?></td><td><?= badge('حذف', 'bad') ?></td></tr><?php endforeach; ?>
      </tbody></table></div></details>
      <?php if ($r['migrations']): ?><div class="notice notice--warning">مهاجرت‌های پایگاه داده: <?php foreach ($r['migrations'] as $mg): ?><code class="ltr"><?= e($mg) ?></code> <?php endforeach; ?>. پیش از نصب پشتیبان تهیه کنید؛ تغییرات ساختار پایگاه داده لزوماً برگشت‌پذیر نیستند.</div><?php endif; ?>
      <p class="upd-review-integrity">SHA-256: <code class="ltr"><?= e($r['sha256']) ?></code></p>
    </div>
    <form class="upd-review-footer" method="post" action="/updates/install" data-confirm="پس از بررسی تغییرات، عملیات نصب اجرا شود؟"><?= csrf_field() ?><input type="hidden" name="t" value="<?= e($t) ?>">
      <div class="upd-review-confirm">
        <label for="upd_mode">نوع عملیات</label><select class="input" id="upd_mode" name="mode" required>
        <?php if (version_compare($m['version'], $curVersion ?? '0.0.0') > 0): ?><option value="upgrade" selected>ارتقا به نسخه جدید</option>
        <?php elseif (version_compare($m['version'], $curVersion ?? '0.0.0') === 0): ?><option value="repair" selected>تعمیر نصب ناقص</option>
        <?php else: ?><option value="reconcile" selected>تکمیل فایل‌های نصب‌نشده بدون بازنویسی نسخه فعلی</option><?php endif; ?>
        <?php if (version_compare($m['version'], $curVersion ?? '0.0.0') === 0): ?><option value="reinstall">نصب مجدد صریح همین نسخه</option><?php endif; ?>
        </select>
        <label for="upd_pw">رمز عبور فعلی برای تأیید</label><input class="input input--ltr" id="upd_pw" name="current_password" type="password" autocomplete="current-password" required>
      </div>
      <div class="upd-review-actions"><a class="btn btn--ghost" href="/updates">انصراف</a><button class="btn btn--primary" type="submit" data-keep-label>تأیید و نصب به‌روزرسانی</button></div>
    </form>
  </section>
</div>
