<?php /** @var array $f @var array $fields @var array $settings @var array $defs @var string $pub @var array $status */
$cfg = ['defs' => $defs, 'init' => $fields, 'preview' => '/forms/preview'];
$st = $settings;
?>
<form class="bld" method="post" action="/forms/<?= (int) $f['id'] ?>" data-builder="form">
    <?= csrf_field() ?>
    <input type="hidden" name="schema" value="">
    <div hidden data-config="<?= e((string) json_encode($cfg, JSON_UNESCAPED_UNICODE)) ?>"></div>
    <section class="card">
        <div class="card__head"><h2>ویرایش فرم</h2>
            <div class="bld-top">
                <button class="btn btn--ghost btn--sm" type="button" data-undo disabled>واگرد</button>
                <button class="btn btn--ghost btn--sm" type="button" data-redo disabled>ازنو</button>
                <button class="btn btn--ghost btn--sm" type="button" data-expand>باز/بستن همه</button>
                <a class="btn btn--ghost btn--sm" href="/forms/<?= (int) $f['id'] ?>/submissions">پاسخ‌ها</a>
                <button class="btn btn--primary" type="submit">ذخیره</button>
            </div>
        </div>
        <div class="form-grid">
            <label class="field"><span>عنوان فرم</span><input class="input" name="title" maxlength="150" required value="<?= e($f['title']) ?>"></label>
            <label class="field"><span>شناسه‌ی آدرس (<code class="ltr">/f/…</code>)</span><input class="input input--ltr" name="slug" maxlength="60" required value="<?= e($f['slug']) ?>"></label>
            <label class="field"><span>وضعیت</span><select class="input" name="status"><?php foreach ($status as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
        </div>
        <?php if ($f['status'] === 'published'): ?><p class="hint">آدرس عمومی: <a class="ltr" href="/f/<?= e($f['slug']) ?>" target="_blank" rel="noopener"><?= e($pub) ?></a></p><?php endif; ?>
    </section>
    <div class="bld-grid">
        <aside class="card bld-pal">
            <div class="card__head"><h3>افزودن فیلد</h3></div>
            <input class="input bld-pal__q" type="search" placeholder="جست‌وجوی فیلد…" data-pal-q aria-label="جست‌وجوی فیلد">
            <?php foreach (\App\Services\Builder\FormSchema::GROUPS as [$gl, $gt]): ?>
            <div class="bld-pal__group"><div class="bld-pal__gt"><?= e($gl) ?></div>
                <div class="bld-pal__list"><?php foreach ($gt as $t): if (!isset($defs[$t])) { continue; } ?><button class="btn btn--secondary btn--sm" type="button" data-add="<?= e($t) ?>" data-pal-name="<?= e($defs[$t]['label']) ?>"><?= e($defs[$t]['label']) ?></button><?php endforeach; ?></div></div>
            <?php endforeach; ?>
        </aside>
        <section class="card bld-canvas"><div class="card__head"><h3>فیلدها</h3></div><div data-canvas></div></section>
        <section class="card bld-prev"><div class="card__head"><h3>پیش‌نمایش زنده</h3></div><div class="bld-prev__pane" data-preview-pane></div></section>
    </div>
    <section class="card">
        <div class="card__head"><h3>تنظیمات فرم</h3></div>
        <div class="form-grid">
            <label class="field field--wide"><span>متن بالای فرم</span><input class="input" name="settings[intro]" maxlength="500" value="<?= e($st['intro']) ?>"></label>
            <label class="field"><span>متن دکمه‌ی ارسال</span><input class="input" name="settings[submit_label]" maxlength="40" value="<?= e($st['submit_label']) ?>"></label>
            <label class="field field--wide"><span>پیام پس از ثبت</span><input class="input" name="settings[success_message]" maxlength="300" value="<?= e($st['success_message']) ?>"></label>
            <label class="check"><input type="checkbox" name="settings[make_callback]" value="1"<?= $st['make_callback'] ? ' checked' : '' ?>> هر پاسخ در «صف پیگیری تماس» ثبت شود (نیاز به فیلد موبایل)</label>
            <label class="field"><span>موعد پیگیری</span><select class="input" name="settings[callback_hours]"><?php foreach (['2' => 'دو ساعت', '24' => 'یک روز', '72' => 'سه روز'] as $k => $l): ?><option value="<?= $k ?>"<?= $st['callback_hours'] === (string) $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
            <label class="check"><input type="checkbox" name="settings[sms_reply]" value="1"<?= $st['sms_reply'] ? ' checked' : '' ?>> پیامک تأیید به پاسخ‌دهنده (هزینه‌ی پیامک دارد)</label>
            <label class="field field--wide"><span>متن پیامک تأیید</span><input class="input" name="settings[sms_text]" maxlength="300" value="<?= e($st['sms_text']) ?>"></label>
        </div>
        <p class="hint">هر پاسخ با کپچا، تله‌ی ربات و سقف ۱۰ ارسال در ساعت برای هر شبکه محافظت می‌شود.</p>
    </section>
</form>
<section class="card">
    <div class="card__head"><h3>اقدام‌های دیگر</h3></div>
    <form class="bld-new" method="post" action="/builder-templates"><?= csrf_field() ?>
        <input type="hidden" name="kind" value="form"><input type="hidden" name="id" value="<?= (int) $f['id'] ?>">
        <label class="field"><span>ذخیره‌ی نسخه‌ی ذخیره‌شده به‌عنوان قالب</span><input class="input" name="name" maxlength="120" value="<?= e($f['title']) ?>" required></label>
        <button class="btn btn--secondary" type="submit">ذخیره به‌عنوان قالب</button>
    </form>
    <p class="hint">قالب از آخرین نسخه‌ی <strong>ذخیره‌شده</strong> ساخته می‌شود؛ ابتدا «ذخیره» را بزنید.</p>
</section>
