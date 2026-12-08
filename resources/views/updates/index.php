<?php /** @var array $rows @var bool $enabled @var bool $signed @var array $status @var bool $zipOk @var bool $writable @var int $maxMb @var int $phpMb @var int $appMb @var int $chunk @var array $incoming @var array $lim @var string $phpMem @var string $phpExec */
$tone = ['running' => 'warn', 'applied' => 'ok', 'failed' => 'bad', 'rolled_back' => 'muted'];
?>
<section class="card">
    <div class="card__head"><h2>مرکز به‌روزرسانی سامانه</h2><a class="btn btn--secondary btn--sm" href="/github-sync">دریافت نسخه از GitHub</a></div>
    <div class="card__head"><h2>نصب بسته‌ی به‌روزرسانی (ZIP)</h2></div>
    <div class="card__head"><a class="btn btn--primary btn--sm" href="#upload">بارگذاری به‌روزرسانی جدید</a></div>
    <div class="upd-tools">
        <form method="post" action="/maintenance/clear-cache"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit" data-keep-label>پاک‌کردن کش</button></form>
        <form method="post" action="/maintenance/sync-assets"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit" data-keep-label>همگام‌سازی فایل‌های ظاهر</button></form>
        <form method="post" action="/maintenance/verify"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit" data-keep-label>بررسی سلامت فایل‌های نصب‌شده</button></form>
    </div>
    <p class="notice">نسخه‌ی نصب‌شده: <strong class="ltr"><?= e($curVersion ?? '') ?></strong> — بسته پس از بررسی برای ارتقا، تعمیر، نصب مجدد یا بازگشت کنترل‌شده قابل اجراست.</p>
    <div class="notice notice--info">
        <strong>انتشار رسمی و به‌روزرسانی پایگاه داده</strong>
        <p>آخرین انتشار پایدار مخزن رسمی دریافت می‌شود؛ امضای دیجیتال، SHA-256، نسخه و فایل‌های بسته بررسی می‌شوند. سپس فهرست فایل‌ها و مهاجرت‌های ثبت‌نشده پایگاه داده نمایش داده می‌شود. هیچ تغییری تا تأیید نهایی شما اعمال نخواهد شد.</p>
        <form method="post" action="/updates/latest">
            <?= csrf_field() ?>
            <button class="btn btn--primary" type="submit"<?= $enabled && $zipOk && $signed ? '' : ' disabled' ?> data-keep-label>به‌روزرسانی پایگاه داده و اعمال آخرین نسخه</button>
        </form>
        <?php if (!$signed): ?><p class="hint">برای فعال‌شدن این عملیات، UPDATE_SIGNING_KEY معتبر با حداقل ۳۲ نویسه باید در تنظیمات امن سرور تنظیم شود؛ دریافت بسته بدون امضای معتبر مجاز نیست.</p><?php endif; ?>
        <?php if (!$enabled): ?><p class="hint">قابلیت به‌روزرسانی پنل خاموش است؛ UPDATE_ENABLED=1 لازم است.</p><?php endif; ?>
        <?php if (!$zipOk): ?><p class="hint">افزونه ZIP در PHP فعال نیست.</p><?php endif; ?>
    </div>
    <p>هر قابلیت یا اصلاح تازه‌ای که ساخته شود به‌صورت یک فایل ZIP تحویل می‌شود. آن را اینجا آپلود می‌کنید؛ سامانه ابتدا بسته را بررسی می‌کند (امضا، هش، نحو PHP، مسیرهای مجاز)، فهرست تغییرات را نشان می‌دهد و نوع عملیات را از شما می‌گیرد. پیش از تغییر، از فایل‌ها و دیتابیس پشتیبان گرفته می‌شود؛ مهاجرت‌های جدید اجرا می‌شوند و در صورت خطا فایل‌های برنامه خودکار بازگردانی می‌شوند. لاگ کامل هر نصب پایین همین صفحه می‌ماند.</p>
    <ul class="upd-check">
        <li><?= $enabled ? '✔' : '✖' ?> فعال‌سازی: <code class="ltr">UPDATE_ENABLED=1</code> در فایل <code class="ltr">.env</code></li>
        <li><?= $signed ? '✔ امضای بسته الزامی است' : '⚠ امضا الزامی نیست' ?> — توصیه: <code class="ltr">UPDATE_SIGNING_KEY</code> (حداقل ۳۲ نویسه‌ی تصادفی) در <code class="ltr">.env</code>؛ بسته‌ها را با <code class="ltr">php bin/make-update.php</code> امضا کنید.</li>
        <li><?= $zipOk ? '✔' : '✖' ?> افزونه‌ی zip در PHP</li>
        <li><?= $writable ? '✔' : '✖' ?> دسترسی نوشتن روی پوشه‌ی <code class="ltr">app</code> و <code class="ltr">storage/updates</code> برای کاربر وب‌سرور</li>
    </ul>
    <form class="form" id="upload" method="post" action="/updates/upload" enctype="multipart/form-data" data-upd-chunk="<?= (int) $chunk ?>" data-upd-max="<?= (int) $appMb ?>"><?= csrf_field() ?>
        <div class="field"><label for="upd_zip">فایل بسته (حداکثر <?= fa($maxMb) ?> مگابایت)</label><input class="input" id="upd_zip" type="file" name="package" accept=".zip,application/zip" required></div>
        <button class="btn btn--primary" type="submit"<?= $enabled && $zipOk ? '' : ' disabled' ?> data-keep-label>بررسی بسته</button>
        <?php if (!$enabled || !$zipOk): ?><p class="notice notice--warning">دکمه غیرفعال است چون: <?= !$enabled ? 'قابلیت به‌روزرسانی روشن نیست — در فایل <code class="ltr">.env</code> (ریشه‌ی پروژه، با File Manager) خط <code class="ltr">UPDATE_ENABLED=1</code> را بگذارید و ذخیره کنید. ' : '' ?><?= !$zipOk ? 'افزونه‌ی zip در PHP فعال نیست (cPanel ← Select PHP Version). ' : '' ?></p><?php endif; ?>
        <progress class="upd-progress" value="0" max="100" hidden data-upd-bar></progress>
        <p class="hint" data-upd-status aria-live="polite" hidden></p>
        <p class="hint">آپلود با مرورگر به‌صورت «تکه‌تکه» (هر تکه حداکثر <?= fa(round($chunk / 1048576, 1)) ?> مگابایت) انجام می‌شود؛ پس سقف PHP هاست مانعی نیست و حجم تا <?= fa($appMb) ?> مگابایت ممکن است. اگر جاوااسکریپت کار نکند، آپلود معمولی تا سقف مؤثر پایین انجام می‌شود.</p>
        <p class="hint">سقف مؤثر آپلود معمولی: <?= fa($maxMb) ?> مگابایت (سقف PHP سرور: <?= fa($phpMb) ?> مگابایت، سقف برنامه: <?= fa($appMb) ?> مگابایت — با <code class="ltr">UPDATE_MAX_MB</code> در <code class="ltr">.env</code> تغییر می‌کند).<?= $phpMb < 32 ? ' سقف PHP کم است: در cPanel ← «MultiPHP INI Editor» مقدار upload_max_filesize و post_max_size را روی 64M یا بیشتر بگذارید.' : '' ?></p>
    </form>
    <div class="notice notice--warning"><strong>هشدار امنیتی:</strong> بسته‌ی به‌روزرسانی کد PHP روی سرور شما اجرا می‌کند. فقط بسته‌ای را نصب کنید که از منبع مطمئن گرفته‌اید و پیش از نصب از دیتابیس پشتیبان بگیرید. مهاجرت‌های دیتابیس قابل بازگردانی نیستند.</div>

    <?php if ($enabled): ?>
    <div class="upd-incoming">
        <h3>روش جایگزین: فایل را با FTP یا File Manager بگذارید</h3>
        <p class="hint">فایل ZIP را در پوشه‌ی <code class="ltr">storage/updates/incoming</code> (کنار پروژه؛ اگر نبود بسازید) آپلود کنید؛ اینجا فهرست می‌شود و بدون هیچ محدودیت آپلود مرورگر بررسی می‌شود.</p>
        <?php if (!$incoming): ?><p class="empty">فایلی در پوشه‌ی incoming نیست.</p><?php else: ?><ul class="upd-incoming__list"><?php foreach ($incoming as $f): ?>
            <li><span><code class="ltr"><?= e($f['name']) ?></code> — <?= fa(round($f['size'] / 1048576, 1)) ?> مگابایت</span>
                <form method="post" action="/updates/local"><?= csrf_field() ?><input type="hidden" name="name" value="<?= e($f['name']) ?>"><button class="btn btn--secondary btn--sm" type="submit" data-keep-label>بررسی این فایل</button></form></li>
        <?php endforeach; ?></ul><?php endif; ?>
    </div>
    <?php endif; ?>
</section>
<section class="card">
    <div class="card__head"><h2>تاریخچه</h2></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th>نام</th><th>نسخه</th><th>خلاصه تغییرات</th><th>وضعیت</th><th>فایل‌ها</th><th>امضا</th><th>زمان</th><th>بسته اصلی</th><th>جزئیات</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= fa((int) $r['id']) ?></td><td><?= e($r['name']) ?></td><td class="ltr"><?= e($r['version']) ?></td><td><?php $meta = json_decode((string) ($r['release_notes_json'] ?? ''), true) ?: []; $summary = (string) ($meta['notes']['summary'] ?? $r['description'] ?? ''); ?><?= e($summary !== '' ? $summary : 'گزارش ساختاریافته ثبت نشده') ?></td><td><?= badge($status[$r['status']] ?? $r['status'], $tone[$r['status']] ?? 'muted') ?></td>
                <td><?= fa((int) $r['files_count']) ?></td><td><?= (int) $r['signed'] === 1 ? 'دارد' : '—' ?></td><td><?= jdate($r['created_at'], true) ?></td>
                <td><?php if (is_file(\App\Services\UpdateService::releasePackagePath((int) $r['id']))): ?><a class="btn btn--secondary btn--sm" href="/updates/<?= (int) $r['id'] ?>/package">دانلود ZIP</a><?php else: ?><span class="muted">آرشیو قدیمی موجود نیست</span><?php endif; ?></td>
                <td><a class="btn btn--ghost btn--sm" href="/updates/<?= (int) $r['id'] ?>">جزئیات و فایل‌ها</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="10" class="muted">هنوز بسته‌ای نصب نشده است.</td></tr><?php endif; ?>
        </tbody></table></div>
</section>
<section class="card" id="limits">
    <div class="card__head"><h2>تنظیمات حجم آپلود</h2></div>
    <p class="hint">مقادیر فعلی PHP روی این سرور: upload_max_filesize = <strong class="ltr"><?= e((string) ini_get('upload_max_filesize')) ?></strong>، post_max_size = <strong class="ltr"><?= e((string) ini_get('post_max_size')) ?></strong>، memory_limit = <strong class="ltr"><?= e($phpMem) ?></strong>، max_execution_time = <strong class="ltr"><?= e($phpExec) ?></strong>.</p>
    <form class="form" method="post" action="/updates/limits" novalidate>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label for="lim_max">سقف بسته‌ی بروزرسانی (مگابایت، حداکثر ۳۰۰۰)</label><input class="input input--ltr" id="lim_max" name="max_mb" inputmode="numeric" value="<?= (int) $lim['max_mb'] ?>" data-digits><small class="hint">با آپلود تکه‌ای فوراً اعمال می‌شود.</small></div>
            <div class="field"><label for="lim_up">سقف آپلود PHP (مگابایت)</label><input class="input input--ltr" id="lim_up" name="php_upload_mb" inputmode="numeric" value="<?= (int) $lim['php_upload_mb'] ?>" data-digits><small class="hint">upload_max_filesize؛ post_max_size خودکار ۸ مگابایت بیشتر می‌شود.</small></div>
            <div class="field"><label for="lim_mem">حافظه‌ی PHP (مگابایت)</label><input class="input input--ltr" id="lim_mem" name="memory_mb" inputmode="numeric" value="<?= (int) $lim['memory_mb'] ?>" data-digits></div>
            <div class="field"><label for="lim_exec">حداکثر زمان اجرا (ثانیه)</label><input class="input input--ltr" id="lim_exec" name="exec_s" inputmode="numeric" value="<?= (int) $lim['exec_s'] ?>" data-digits></div>
            <div class="field"><label for="lim_pw">رمز عبور فعلی شما</label><input class="input" id="lim_pw" name="current_password" type="password" autocomplete="current-password" required></div>
        </div>
        <button class="btn btn--primary btn--sm" type="submit" data-keep-label>ذخیره‌ی تنظیمات</button>
    </form>
    <p class="hint">مقادیر PHP در فایل‌های <code class="ltr">public/.user.ini</code> و <code class="ltr">.user.ini</code> نوشته می‌شود (PHP-FPM/CGI؛ تا ۵ دقیقه تا اعمال). اگر هاست این فایل را نادیده بگیرد (مثلاً mod_php) یا سقف سخت‌تری داشته باشد، فقط پشتیبانی هاست یا MultiPHP INI Editor می‌تواند آن را عوض کند؛ آپلود تکه‌ای بسته‌ی بروزرسانی در هر حال از این سقف مستقل است.</p>
</section>
