<?php /** @var array $pg @var array $blocks @var array $defs @var array $forms @var string $pub @var array $status */
$cfg = ['defs' => $defs, 'init' => $blocks, 'preview' => '/pages/preview', 'upload' => '/pages/image', 'forms' => $forms];
?>
<form class="bld" method="post" action="/pages/<?= (int) $pg['id'] ?>" data-builder="page">
    <?= csrf_field() ?>
    <input type="hidden" name="schema" value="">
    <div hidden data-config="<?= e((string) json_encode($cfg, JSON_UNESCAPED_UNICODE)) ?>"></div>
    <section class="card">
        <div class="card__head"><h2>ویرایش صفحه</h2>
            <div class="bld-top">
                <button class="btn btn--ghost btn--sm" type="button" data-undo disabled>واگرد</button>
                <button class="btn btn--ghost btn--sm" type="button" data-redo disabled>ازنو</button>
                <button class="btn btn--ghost btn--sm" type="button" data-expand>باز/بستن همه</button>
                <button class="btn btn--primary" type="submit">ذخیره</button>
            </div>
        </div>
        <div class="form-grid">
            <label class="field"><span>عنوان صفحه</span><input class="input" name="title" maxlength="150" required value="<?= e($pg['title']) ?>"></label>
            <label class="field"><span>شناسه‌ی آدرس (<code class="ltr">/p/…</code>)</span><input class="input input--ltr" name="slug" maxlength="60" required value="<?= e($pg['slug']) ?>"></label>
            <label class="field"><span>وضعیت</span><select class="input" name="status"><?php foreach ($status as $k => $l): ?><option value="<?= e($k) ?>"<?= $pg['status'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
            <label class="field field--wide"><span>توضیح برای موتورهای جست‌وجو (حداکثر ۳۰۰ نویسه)</span><input class="input" name="description" maxlength="300" value="<?= e((string) ($pg['description'] ?? '')) ?>"></label>
        </div>
        <?php if ($pg['status'] === 'published'): ?><p class="hint">آدرس عمومی: <a class="ltr" href="/p/<?= e($pg['slug']) ?>" target="_blank" rel="noopener"><?= e($pub) ?></a></p><?php endif; ?>
    </section>
    <div class="bld-grid">
        <aside class="card bld-pal">
            <div class="card__head"><h3>افزودن بلوک</h3></div>
            <input class="input bld-pal__q" type="search" placeholder="جست‌وجوی بلوک…" data-pal-q aria-label="جست‌وجوی بلوک">
            <?php foreach (\App\Services\Builder\PageBlocks::GROUPS as [$gl, $gt]): ?>
            <div class="bld-pal__group"><div class="bld-pal__gt"><?= e($gl) ?></div>
                <div class="bld-pal__list"><?php foreach ($gt as $t): if (!isset($defs[$t])) { continue; } ?><button class="btn btn--secondary btn--sm" type="button" data-add="<?= e($t) ?>" data-pal-name="<?= e($defs[$t]['label']) ?>"><?= e($defs[$t]['label']) ?></button><?php endforeach; ?></div></div>
            <?php endforeach; ?>
        </aside>
        <section class="card bld-canvas"><div class="card__head"><h3>بلوک‌ها</h3></div><div data-canvas></div></section>
        <section class="card bld-prev"><div class="card__head"><h3>پیش‌نمایش زنده</h3></div><div class="bld-prev__pane" data-preview-pane></div></section>
    </div>
</form>
<section class="card">
    <div class="card__head"><h3>اقدام‌های دیگر</h3></div>
    <form class="bld-new" method="post" action="/builder-templates"><?= csrf_field() ?>
        <input type="hidden" name="kind" value="page"><input type="hidden" name="id" value="<?= (int) $pg['id'] ?>">
        <label class="field"><span>ذخیره‌ی نسخه‌ی ذخیره‌شده به‌عنوان قالب</span><input class="input" name="name" maxlength="120" value="<?= e($pg['title']) ?>" required></label>
        <button class="btn btn--secondary" type="submit">ذخیره به‌عنوان قالب</button>
    </form>
</section>
