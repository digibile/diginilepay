<?php /** @var list<array> $rows @var array $cats @var list<array> $cb @var array $cbWin */
$st = ['open' => ['در حال بررسی', 'warn'], 'pending' => ['منتظر پاسخ شما', 'info'], 'closed' => ['بسته‌شده', 'muted']]; ?>
<h1 class="portal-title">پشتیبانی</h1>
<section class="card">
    <header class="card__head"><h2>درخواست جدید</h2></header>
    <form class="form" method="post" enctype="multipart/form-data" action="/portal/tickets"><?= csrf_field() ?>
        <div class="field"><label for="pt_cat">موضوع کلی</label><select class="input" id="pt_cat" name="category"><?php foreach ($cats as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="pt_sub">عنوان</label><input class="input" id="pt_sub" name="subject" maxlength="160" value="<?= e(old('subject')) ?>" required></div>
        <div class="field"><label for="pt_body">شرح</label><textarea class="input" id="pt_body" name="body" rows="4" maxlength="2000" required><?= e(old('body')) ?></textarea></div>
        <div class="field"><label for="pt_files">پیوست (اختیاری؛ حداکثر 3 فایل، هرکدام تا 2 مگابایت؛ تصویر یا PDF)</label><input class="input" id="pt_files" type="file" name="files[]" multiple accept="image/png,image/jpeg,image/webp,application/pdf"></div>
        <p class="hint">لطفاً رمز، کد پیامک یا شماره‌ی کارت را در متن ننویسید.</p>
        <button class="btn btn--primary" type="submit">ثبت درخواست</button>
    </form>
</section>
<section class="card">
    <header class="card__head"><h2>درخواست تماس</h2></header>
    <form class="form" method="post" action="/portal/callback"><?= csrf_field() ?>
        <div class="field"><label for="cb_win">زمان تماس</label><select class="input" id="cb_win" name="window"><?php foreach ($cbWin as $k => $l): ?><option value="<?= e((string) $k) ?>"<?= $k === '24' ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="cb_note">توضیح (اختیاری)</label><input class="input" id="cb_note" name="note" maxlength="300"></div>
        <p class="hint">با شماره‌ی موبایل ثبت‌شده‌ی شما تماس گرفته می‌شود.</p>
        <button class="btn btn--primary" type="submit">درخواست تماس</button>
    </form>
    <?php if ($cb): ?><ul class="portal-cb"><?php foreach ($cb as $x): ?><li><?= jdate($x['created_at'], true) ?> — <?= $x['status'] === 'open' ? badge('در انتظار تماس', 'warn') : ($x['status'] === 'done' ? badge('تماس گرفته شد', 'ok') : badge('لغو', 'muted')) ?></li><?php endforeach; ?></ul><?php endif; ?>
</section>
<section class="card">
    <header class="card__head"><h2>درخواست‌های من</h2></header>
    <?php if (!$rows): ?><p class="portal-empty">هنوز درخواستی ثبت نکرده‌اید.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>شماره</th><th>عنوان</th><th>وضعیت</th><th>آخرین فعالیت</th></tr></thead><tbody>
    <?php foreach ($rows as $r): [$l, $tone] = $st[$r['status']] ?? [$r['status'], 'muted']; ?><tr><td><a href="/portal/tickets/<?= (int) $r['id'] ?>">#<?= fa((string) $r['id']) ?></a></td><td><a href="/portal/tickets/<?= (int) $r['id'] ?>"><?= e($r['subject']) ?></a></td><td><?= badge($l, $tone) ?></td><td><?= jdate($r['updated_at'], true) ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
