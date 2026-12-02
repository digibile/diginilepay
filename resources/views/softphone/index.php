<?php /** @var bool $ready @var bool $lib @var string $ext @var string $domain */ ?>
<section class="card sp" data-softphone data-ready="<?= $ready && $lib ? '1' : '0' ?>">
    <div class="card__head"><h2>تلفن نرم‌افزاری</h2><span class="sp__state" data-sp-state role="status">غیرفعال</span></div>
    <?php if (!$lib): ?><div class="notice notice--warning">فایل کتابخانه‌ی <code class="ltr">sip.js</code> نصب نیست. روی سرور اجرا کنید: <code class="ltr">php bin/fetch-sipjs.php</code> (یا فایل UMD نسخه‌ی ۰٫۲۱ را دستی در <code class="ltr">public/assets/vendor/sip.min.js</code> بگذارید).</div><?php endif; ?>
    <?php if (!$ready): ?><div class="notice notice--warning">تنظیمات کامل نیست؛ در «تنظیمات ارتباطات ← تلفن و پاسخگوی صوتی ← تلفن نرم‌افزاری» آدرس WSS، دامنه، داخلی و رمز را بگذارید.</div><?php endif; ?>
    <p class="hint">داخلی <span class="ltr"><?= e($ext !== '' ? $ext : '—') ?></span> روی <span class="ltr"><?= e($domain !== '' ? $domain : '—') ?></span>. مرورگر برای میکروفون اجازه می‌خواهد؛ صدا مستقیم بین مرورگر و مرکز تلفن می‌رود و از این سرور عبور نمی‌کند.</p>
    <div class="sp__dial">
        <input class="input input--ltr sp__num" type="text" inputmode="tel" maxlength="30" placeholder="شماره یا داخلی" aria-label="شماره" data-sp-num autocomplete="off">
        <button class="btn btn--primary" type="button" data-sp-call data-keep-label disabled>تماس</button>
        <button class="btn btn--ghost" type="button" data-sp-hang data-keep-label disabled>قطع</button>
        <button class="btn btn--ghost" type="button" data-sp-mute data-keep-label disabled aria-pressed="false">بی‌صدا</button>
    </div>
    <div class="sp__pad" role="group" aria-label="صفحه‌کلید"><?php foreach (['1','2','3','4','5','6','7','8','9','*','0','#'] as $k): ?><button class="sp__key" type="button" data-sp-key="<?= e($k) ?>" data-keep-label><?= e($k) ?></button><?php endforeach; ?></div>
    <div class="sp__incoming" data-sp-incoming hidden><strong>تماس ورودی</strong> <span class="ltr" data-sp-from></span>
        <button class="btn btn--primary btn--sm" type="button" data-sp-accept data-keep-label>پاسخ</button><button class="btn btn--ghost btn--sm" type="button" data-sp-reject data-keep-label>رد</button></div>
    <audio data-sp-audio autoplay></audio>
    <ol class="sp__log" data-sp-log aria-live="polite"></ol>
</section>
