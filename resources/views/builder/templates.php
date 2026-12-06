<?php /** @var array $fb @var array $pb @var array $fs @var array $ps */ ?>
<section class="tpl-manager">
    <div class="tpl-hero">
        <div>
            <span class="tpl-eyebrow">کتابخانه‌ی طراحی سایت</span>
            <h2>مدیریت قالب‌ها</h2>
            <p>قالب‌های آماده را به کتابخانه‌ی اختصاصی شرکت اضافه کنید، سپس از آن‌ها برای ساخت صفحه‌های عمومی استفاده کنید.</p>
        </div>
        <div class="tpl-hero__actions">
            <a class="btn btn--ghost" href="/pages"><?= icon('file-text', 17) ?><span>مدیریت صفحه‌ها</span></a>
            <a class="btn btn--primary" href="#new-template"><?= icon('plus', 17) ?><span>قالب جدید</span></a>
        </div>
    </div>

    <div class="tpl-metrics">
        <div><strong><?= fa((string) count($pb)) ?></strong><span>قالب صفحه‌ی آماده</span></div>
        <div><strong><?= fa((string) count($ps)) ?></strong><span>قالب صفحه‌ی ذخیره‌شده</span></div>
        <div><strong><?= fa((string) count($fb)) ?></strong><span>قالب فرم آماده</span></div>
        <div><strong><?= fa((string) count($fs)) ?></strong><span>قالب فرم اختصاصی</span></div>
    </div>

    <section class="card tpl-create" id="new-template">
        <div class="card__head">
            <div><h2>ساخت قالب جدید</h2><p class="muted">یک قالب پایه انتخاب کنید و با نام دلخواه در کتابخانه‌ی شرکت ذخیره کنید.</p></div>
            <span class="badge badge--info">قابل استفاده‌ی مجدد</span>
        </div>
        <form class="tpl-create__form" method="post" action="/builder-templates/create">
            <?= csrf_field() ?>
            <label class="field"><span>نام قالب</span><input class="input" name="name" maxlength="120" placeholder="مثلاً قالب فروش اقساطی سازمانی" required></label>
            <label class="field"><span>نوع قالب</span><select class="input" name="kind"><option value="page">قالب صفحه‌ی سایت</option><option value="form">قالب فرم</option></select></label>
            <label class="field"><span>قالب پایه</span><select class="input" name="template" required>
                <optgroup label="صفحه‌های آماده"><?php foreach ($pb as $k => $b): ?><option value="b:<?= e($k) ?>"><?= e($b[0]) ?> — <?= e($b[1]) ?></option><?php endforeach; ?></optgroup>
                <?php if ($fb): ?><optgroup label="فرم‌های آماده"><?php foreach ($fb as $k => $b): ?><option value="form:b:<?= e($k) ?>"><?= e($b[0]) ?> — <?= e($b[1]) ?></option><?php endforeach; ?></optgroup><?php endif; ?>
            </select></label>
            <button class="btn btn--primary" type="submit"><?= icon('plus', 16) ?><span>ذخیره در قالب‌های من</span></button>
        </form>
        <p class="hint">این کار یک نسخه‌ی مستقل در کتابخانه‌ی قالب‌ها می‌سازد؛ تغییرات بعدی صفحه‌ی اصلی، نسخه‌ی ذخیره‌شده را بازنویسی نمی‌کند.</p>
    </section>

    <section class="tpl-section" id="templates">
        <div class="tpl-section__head"><div><h2>قالب‌های صفحه‌ی سایت</h2><p class="muted">برای شروع سریع صفحه‌های عمومی، معرفی خدمات و فروش اعتباری</p></div><span class="tpl-count"><?= fa((string) (count($pb) + count($ps))) ?> قالب</span></div>
        <div class="tpl-gallery">
            <?php foreach ($pb as $k => $b): ?>
                <article class="tpl-card<?= $k === 'keepa-credit' ? ' tpl-card--featured' : '' ?>">
                    <div class="tpl-card__preview tpl-preview--<?= e($k === 'keepa-credit' ? 'credit' : 'general') ?>">
                        <div class="tpl-preview__nav"><i></i><i></i><i></i><span></span></div>
                        <?php if ($k === 'keepa-credit'): ?>
                            <div class="tpl-preview__content"><small>اعتبار و خرید اقساطی</small><b>الان خرید کن؛</b><b>هوشمندانه پرداخت کن</b><em>مشاهده‌ی فروشگاه‌ها</em><div class="tpl-preview__chips"><i></i><i></i><i></i></div></div>
                        <?php else: ?>
                            <div class="tpl-preview__content"><small>قالب آماده‌ی صفحه</small><b><?= e($b[0]) ?></b><div class="tpl-preview__bars"><i></i><i></i><i></i></div><em>مشاهده‌ی ساختار</em></div>
                        <?php endif; ?>
                    </div>
                    <div class="tpl-card__body"><div class="tpl-card__title"><h3><?= e($b[0]) ?></h3><?php if ($k === 'keepa-credit'): ?><span class="badge badge--ok">ویژه</span><?php else: ?><span class="badge">آماده</span><?php endif; ?></div><p><?= e($b[1]) ?></p>
                        <form method="post" action="/pages"><?= csrf_field() ?><input type="hidden" name="template" value="b:<?= e($k) ?>"><button class="btn btn--primary btn--sm" type="submit">ساخت صفحه از این قالب</button></form>
                    </div>
                </article>
            <?php endforeach; ?>
            <?php foreach ($ps as $s): ?>
                <article class="tpl-card tpl-card--saved"><div class="tpl-card__preview tpl-preview--saved"><div class="tpl-preview__nav"><i></i><i></i><i></i><span></span></div><div class="tpl-preview__content"><small>قالب اختصاصی شرکت</small><b><?= e($s['name']) ?></b><div class="tpl-preview__bars"><i></i><i></i><i></i></div><em>ذخیره‌شده</em></div></div>
                    <div class="tpl-card__body"><div class="tpl-card__title"><h3><?= e($s['name']) ?></h3><span class="badge badge--info">قالب من</span></div><p>ذخیره‌شده در <?= jdate($s['created_at']) ?></p><form method="post" action="/pages"><?= csrf_field() ?><input type="hidden" name="template" value="s:<?= (int) $s['id'] ?>"><button class="btn btn--primary btn--sm" type="submit">ساخت صفحه از این قالب</button></form><form method="post" action="/builder-templates/<?= (int) $s['id'] ?>/delete" data-confirm="قالب حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف قالب</button></form></div>
                </article>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="tpl-section">
        <div class="tpl-section__head"><div><h2>قالب‌های فرم</h2><p class="muted">فرم‌های آماده برای درخواست اعتبار، همکاری و ارتباط با مشتری</p></div><span class="tpl-count"><?= fa((string) (count($fb) + count($fs))) ?> قالب</span></div>
        <div class="tpl-gallery tpl-gallery--forms">
            <?php foreach ($fb as $k => $b): ?><article class="tpl-card tpl-card--form"><div class="tpl-form-preview"><span><?= icon('file-text', 24) ?></span><div><i></i><i></i><i></i></div></div><div class="tpl-card__body"><h3><?= e($b[0]) ?></h3><p><?= e($b[1]) ?></p><form method="post" action="/forms"><?= csrf_field() ?><input type="hidden" name="template" value="b:<?= e($k) ?>"><button class="btn btn--secondary btn--sm" type="submit">استفاده از قالب</button></form></div></article><?php endforeach; ?>
            <?php foreach ($fs as $s): ?><article class="tpl-card tpl-card--form"><div class="tpl-form-preview"><span><?= icon('file-text', 24) ?></span><div><i></i><i></i><i></i></div></div><div class="tpl-card__body"><h3><?= e($s['name']) ?></h3><p>قالب اختصاصی · <?= jdate($s['created_at']) ?></p><form method="post" action="/forms"><?= csrf_field() ?><input type="hidden" name="template" value="s:<?= (int) $s['id'] ?>"><button class="btn btn--secondary btn--sm" type="submit">استفاده از قالب</button></form><form method="post" action="/builder-templates/<?= (int) $s['id'] ?>/delete" data-confirm="قالب حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف قالب</button></form></div></article><?php endforeach; ?>
        </div>
    </section>
</section>
