<section class="card">
    <div class="card__head"><h2>ورودی و خروجی داده (Excel / CSV)</h2></div>
    <p class="hint">برای هر بخش: فایل نمونه را دانلود کنید، پر کنید و بارگذاری کنید. خروجی کامل همان ستون‌های نمونه را دارد، پس می‌توانید آن را ویرایش و دوباره بارگذاری کنید. حداکثر حجم هر فایل ۱۰۰ مگابایت است؛ فایل با آپلود تکه‌ای ارسال می‌شود و به سقف <span class="ltr">upload_max_filesize</span> هاست وابسته نیست (برای ارسال بزرگ، JavaScript مرورگر باید فعال باشد).</p>
    <div class="ex-grid">
    <?php foreach ($ents as $slug => $en): ?>
        <article class="ex-card">
            <h3><?= e($en['label']) ?></h3>
            <p class="hint">ستون‌ها (* اجباری): <?= e(implode('، ', array_map(static fn ($c) => $c[1] . ($c[2] ? '*' : ''), $en['cols']))) ?></p>
            <p class="hint">کلید تشخیص تکراری: <?= e($en['key']) ?></p>
            <div class="ex-actions">
                <span class="ex-lbl">فایل نمونه</span>
                <a class="btn btn--ghost btn--sm" data-keep-label href="/exchange/<?= e($slug) ?>/template"><?= icon('download', 16) ?><span>Excel</span></a>
                <a class="btn btn--ghost btn--sm" data-keep-label href="/exchange/<?= e($slug) ?>/template?format=csv"><?= icon('download', 16) ?><span>CSV</span></a>
            </div>
            <div class="ex-actions">
                <span class="ex-lbl">خروجی کامل</span>
                <a class="btn btn--ghost btn--sm" data-keep-label href="/exchange/<?= e($slug) ?>/export"><?= icon('download', 16) ?><span>Excel</span></a>
                <a class="btn btn--ghost btn--sm" data-keep-label href="/exchange/<?= e($slug) ?>/export?format=csv"><?= icon('download', 16) ?><span>CSV</span></a>
            </div>
        </article>
    <?php endforeach; ?>
    </div>
</section>

<section class="card">
    <div class="card__head"><h2>بارگذاری فایل</h2></div>
    <form method="post" action="/exchange/run" enctype="multipart/form-data" class="form" data-ex-chunk="<?= (int) $chunk ?>" data-ex-max="<?= (int) $maxBytes ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="upload_id" value="">
        <div class="field"><label for="entity">بخش</label>
            <select class="input" id="entity" name="entity"><?php foreach ($ents as $slug => $en): ?><option value="<?= e($slug) ?>"<?= $sel === $slug ? ' selected' : '' ?>><?= e($en['label']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="file">فایل Excel (.xlsx) یا CSV</label><input class="input" type="file" id="file" name="file" accept=".xlsx,.csv,.tsv,.txt" required></div>
        <div class="field"><label for="mode">عملیات</label>
            <select class="input" id="mode" name="mode"><option value="check">فقط بررسی (بدون ثبت)</option><option value="import">بررسی و ثبت سطرهای سالم</option></select></div>
        <progress class="ex-bar" max="100" value="0" hidden data-ex-bar></progress>
        <p class="hint" data-ex-status hidden></p>
        <button class="btn btn--primary" type="submit"><?= icon('upload', 16) ?><span>اجرا</span></button>
    </form>
    <p class="hint">سطرهای خطادار ثبت نمی‌شوند و در گزارش خطا می‌آیند؛ سطرهای سالم ثبت می‌شوند. سطری که کلیدش از قبل در سامانه هست رد می‌شود (بروزرسانی انجام نمی‌شود). پیش از ثبت بزرگ، <a href="/updates">پشتیبان</a> بگیرید. فایل <span class="ltr">.xls</span> قدیمی پشتیبانی نمی‌شود؛ در Excel به .xlsx ذخیره کنید.</p>
</section>

<?php if ($result !== null): ?>
<section class="card">
    <div class="card__head"><h2>نتیجه‌ی <?= e($result['apply'] ? 'ثبت' : 'بررسی') ?> — <?= e($result['label']) ?></h2></div>
<?php if ($result['fatal'] !== null): ?>
    <p class="import-msg import-msg--bad"><?= e($result['fatal']) ?></p>
<?php else: ?>
    <ul class="ex-stats">
        <li>سطر داده‌ی خوانده‌شده: <strong><?= fa(number_format($result['rows'])) ?></strong></li>
        <li>سالم: <strong><?= fa(number_format($result['ok'])) ?></strong></li>
        <li>از قبل موجود (رد شد): <strong><?= fa(number_format($result['existing'])) ?></strong></li>
        <li>دارای خطا: <strong><?= fa(number_format($result['bad'])) ?></strong></li>
        <?php if ($result['apply']): ?><li>ثبت‌شده: <strong><?= fa(number_format($result['inserted'])) ?></strong></li><?php endif; ?>
    </ul>
    <?php if ($result['apply']): ?>
        <p class="import-msg import-msg--ok"><?= fa(number_format($result['inserted'])) ?> رکورد ثبت شد.<?= $result['bad'] ? ' سطرهای خطادار ثبت نشدند؛ گزارش خطا را دانلود، اصلاح و دوباره بارگذاری کنید.' : '' ?></p>
    <?php elseif ($result['ok'] > 0): ?>
        <p class="import-msg import-msg--ok">آماده‌ی ثبت: <?= fa(number_format($result['ok'])) ?> سطر سالم.</p>
        <?php if ($result['upload_id'] !== ''): ?>
        <form method="post" action="/exchange/run" class="form">
            <?= csrf_field() ?>
            <input type="hidden" name="upload_id" value="<?= e($result['upload_id']) ?>"><input type="hidden" name="entity" value="<?= e($result['entity']) ?>"><input type="hidden" name="mode" value="import">
            <button class="btn btn--primary" type="submit"><?= icon('check', 16) ?><span>ثبت <?= fa(number_format($result['ok'])) ?> سطر سالم</span></button>
        </form>
        <?php endif; ?>
    <?php else: ?>
        <p class="import-msg import-msg--bad">سطر سالمی برای ثبت نبود.</p>
    <?php endif; ?>
    <?php if ($errToken !== ''): ?><p><a class="btn btn--ghost btn--sm" href="/exchange/errors?t=<?= e($errToken) ?>"><?= icon('download', 16) ?><span>دانلود گزارش خطا (همه‌ی سطرهای خطادار)</span></a></p><?php endif; ?>
    <?php if ($result['errors']): ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>سطر</th><th>خطا</th></tr></thead>
        <tbody><?php foreach ($result['errors'] as [$ln, $msg]): ?><tr class="is-bad"><td><?= fa((string) $ln) ?></td><td><?= e($msg) ?></td></tr><?php endforeach; ?></tbody>
    </table></div>
    <?php if ($result['bad'] > count($result['errors'])): ?><p class="hint">فقط ۲۰۰ خطای اول نمایش داده شد؛ بقیه در گزارش خطای قابل دانلود است.</p><?php endif; ?>
    <?php endif; ?>
<?php endif; ?>
</section>
<?php endif; ?>
