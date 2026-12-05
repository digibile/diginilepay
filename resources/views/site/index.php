<?php
/** @var string $brand @var list<array> $plans @var list<array> $merchants @var list<array> $products @var ?array $quote @var int $planId @var int $amount @var bool $loggedIn */
$maxMonths = $plans ? max(array_column($plans, 'months')) : 0;
$minRate = $plans ? min(array_map(static fn ($p) => (float) $p['annual_rate_percent'], $plans)) : 0;
$maxAmount = $plans ? max(array_column($plans, 'max_amount')) : 0;
$selPlan = $planId ?: ($plans[0]['id'] ?? 0);
$steps = [
    ['file-text', 'ثبت درخواست', 'فرم کوتاه را پر کنید؛ مبلغ و طرح دلخواه را هم می‌توانید اعلام کنید.'],
    ['shield', 'بررسی و تعیین سقف', 'کارشناسان اطلاعات شما را بررسی و سقف اعتبار را اعلام می‌کنند.'],
    ['cart', 'خرید از فروشگاه', 'از فروشگاه‌های طرف قرارداد خرید کنید؛ مبلغ از اعتبار شما کسر می‌شود.'],
    ['calendar', 'پرداخت اقساط', 'اقساط را در سررسید بپردازید یا با تسویه‌ی زودهنگام سود باقی‌مانده را حذف کنید.'],
];
$features = [
    ['scale', 'شفافیت کامل', 'نرخ سالانه، کارمزد و مبلغ هر قسط پیش از ثبت درخواست در دسترس است؛ هزینه‌ی پنهانی وجود ندارد.'],
    ['zap', 'تصمیم سریع', 'درخواست‌ها به‌صورت متمرکز ثبت و پیگیری می‌شوند و وضعیت آن‌ها در پنل کارشناسان همیشه به‌روز است.'],
    ['refresh', 'تسویه‌ی زودهنگام', 'هر زمان بخواهید می‌توانید باقی‌مانده را تسویه کنید؛ سود اقساط آینده محاسبه نمی‌شود.'],
    ['wallet', 'کیف پول', 'شارژ کیف پول و پرداخت اقساط از آن، با دفتر کامل تراکنش‌ها.'],
    ['lock', 'امنیت اطلاعات', 'دسترسی نقش‌محور، تأیید دومرحله‌ای برای کاربران و ثبت کامل رویدادهای سامانه.'],
    ['store', 'شبکه‌ی فروشگاه‌ها', 'خرید اقساطی از فروشندگان طرف قرارداد با تسویه‌ی منظم و حسابداری دقیق.'],
];
?>
<?php if (site_admin()): ?><div class="admin-strip"><span><?= icon('edit', 15) ?> حالت ویرایش ادمین: روی دکمه‌ی «ویرایش» هر بخش بزنید</span><a href="/site-settings">همه‌ی متن‌ها</a><a href="/pages">صفحه‌ساز</a><a href="/forms">فرم‌ساز</a><a href="/dashboard">پنل</a></div><?php endif; ?>
<section class="hero" id="hero"<?= sec_attr($copy, 'hero') ?>><?= sec_edit('hero') ?>
    <div class="container hero__grid">
        <div class="hero__copy">
            <span class="eyebrow"><?= icon('zap', 16) ?><?= e($copy['eyebrow']) ?></span>
            <h1><?= nl2br(e($copy['hero_title'])) ?></h1>
            <p class="lead"><?= e($copy['hero_lead']) ?></p>
            <div class="hero__actions">
                <a class="btn btn--primary btn--lg" href="#apply">درخواست اعتبار<?= icon('arrow-left', 18) ?></a>
                <a class="btn btn--ghost btn--lg" href="#calc">محاسبه‌ی قسط</a>
            </div>
            <form class="hero__search" role="search" action="/search" method="get">
                <label class="sr-only" for="heroQ">جست‌وجوی کالا یا فروشگاه</label>
                <span class="hero__search-icon"><?= icon('search', 20) ?></span>
                <input class="input" id="heroQ" type="search" name="q" maxlength="80" placeholder="چه چیزی می‌خواهید بخرید؟ مثلاً گوشی، یخچال…" autocomplete="off" enterkeyhint="search">
                <button class="btn btn--primary" type="submit">جست‌وجو</button>
            </form>
            <?php if ($plans): ?>
            <ul class="hero__facts" aria-label="خلاصه‌ی شرایط">
                <li><strong>تا <?= fa((string) $maxMonths) ?> ماه</strong><span>تقسیط</span></li>
                <li><strong>از <?= fa((string) (float) $minRate) ?>٪</strong><span>نرخ سالانه</span></li>
                <li><strong>تا <?= fa(number_format(intdiv((int) $maxAmount, 1000000))) ?> میلیون</strong><span>ریال اعتبار</span></li>
            </ul>
            <?php endif; ?>
        </div>
        <div class="hero__visual" aria-hidden="true">
            <div class="vcard">
                <div class="vcard__top"><span class="brand-mark"><?= icon('logo', 20) ?></span><span class="vcard__tag">نمونه‌ی نمایشی</span></div>
                <div class="vcard__label">اعتبار قابل استفاده</div>
                <div class="vcard__amount">40٬000٬000 <small>ریال</small></div>
                <div class="vcard__bar"><span class="vcard__fill"></span></div>
                <div class="vcard__row"><span>استفاده‌شده 65٪</span><span>سقف 60٬000٬000</span></div>
            </div>
            <div class="vchip vchip--a"><span class="vchip__icon"><?= icon('check', 18) ?></span><div><strong>درخواست تأیید شد</strong><small>طرح 6 ماهه</small></div></div>
            <div class="vchip vchip--b"><span class="vchip__icon vchip__icon--warn"><?= icon('calendar', 18) ?></span><div><strong>قسط بعدی</strong><small>8٬500٬000 ریال</small></div></div>
        </div>
    </div>
</section>

<?php if (!empty($slides)): ?>
<section class="jamtala-slider" data-jamtala-slides aria-label="پیشنهادهای ویژه">
    <div class="container">
        <div class="jamtala-slider__track">
            <?php foreach ($slides as $i => $slide): ?>
            <article class="jamtala-slider__item jamtala-slider__item--<?= e($slide['theme']) ?>"<?= $i ? ' hidden' : '' ?>>
                <?php if (!empty($slide['image'])): ?><img src="<?= e($slide['image']) ?>" alt="" loading="lazy"><?php endif; ?>
                <div><h2><?= e($slide['title']) ?></h2><?php if ($slide['subtitle'] !== ''): ?><p><?= e($slide['subtitle']) ?></p><?php endif; ?>
                <?php if ($slide['text'] !== '' && $slide['url'] !== ''): ?><a class="btn btn--light" href="<?= e($slide['url']) ?>"><?= e($slide['text']) ?></a><?php endif; ?></div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php if (count($slides) > 1): ?><div class="jamtala-slider__controls"><button type="button" data-slide-prev aria-label="قبلی">‹</button><span data-slide-count>۱ / <?= fa((string) count($slides)) ?></span><button type="button" data-slide-next aria-label="بعدی">›</button></div><?php endif; ?>
    </div>
</section>
<script>
(() => {
    const root = document.querySelector('[data-jamtala-slides]');
    if (!root) return;
    const items = [...root.querySelectorAll('.jamtala-slider__item')];
    if (items.length < 2) return;
    let active = 0;
    const count = root.querySelector('[data-slide-count]');
    const show = (n) => {
        active = (n + items.length) % items.length;
        items.forEach((item, i) => item.hidden = i !== active);
        if (count) count.textContent = (active + 1).toLocaleString('fa-IR') + ' / ' + items.length.toLocaleString('fa-IR');
    };
    root.querySelector('[data-slide-prev]')?.addEventListener('click', () => show(active - 1));
    root.querySelector('[data-slide-next]')?.addEventListener('click', () => show(active + 1));
})();
</script>
<?php endif; ?>

<section class="trust" aria-label="آمار پلتفرم"><?= sec_edit('trust') ?>
    <div class="container trust__grid">
        <?php foreach ([['store', fa((string) $stats['merchants']), 'فروشگاه فعال', '/shops'], ['box', fa((string) $stats['products']), 'کالای موجود', '/catalog'], ['scale', fa((string) $stats['plans']), 'طرح اعتباری', '/#plans'], ['tag', fa((string) count($categories)), 'دسته‌بندی کالا', '/catalog']] as [$ic, $v, $l, $h]): ?>
        <a class="trust__item" href="<?= e($h) ?>"><span class="trust__icon"><?= icon($ic, 22) ?></span><strong><?= e($v) ?></strong><small><?= e($l) ?></small></a>
        <?php endforeach; ?>
    </div>
</section>

<?php if (!empty($categories)): ?>
<section class="section" id="categories"<?= sec_attr($copy, 'categories') ?>><?= sec_edit('categories') ?>
    <div class="container">
        <?= section_head($copy, 'categories', $brand) ?>
        <div class="cat-tiles">
            <?php foreach ($categories as $c): ?>
            <a class="cat-tile" href="/catalog?cat=<?= (int) $c['id'] ?>"><span class="cat-tile__icon"><?= icon($c['icon'], 24) ?></span><strong><?= e($c['name']) ?></strong><small><?= fa((string) (int) $c['products']) ?> کالا</small></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<section class="section<?= !empty($categories) ? ' section--alt' : '' ?>" id="services"<?= sec_attr($copy, 'services') ?>><?= sec_edit('services') ?>
    <div class="container">
        <?= section_head($copy, 'services', $brand) ?>
        <div class="svc-tiles">
            <?php foreach ($services as $slug => $sv): ?>
            <a class="svc-tile" href="/service/<?= e($slug) ?>"><span class="feature__icon"><?= icon($sv['icon'], 22) ?></span><h3><?= e($sv['title']) ?></h3><p><?= e($sv['lead']) ?></p><span class="svc-tile__more">اطلاعات بیشتر<?= icon('arrow-left', 16) ?></span></a>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section section--alt" id="features"<?= sec_attr($copy, 'features') ?>><?= sec_edit('features') ?>
    <div class="container">
        <?= section_head($copy, 'features', $brand) ?>
        <div class="features">
            <?php foreach ($features as [$ic, $t, $d]): ?>
            <article class="feature"><span class="feature__icon"><?= icon($ic, 22) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></article>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="plans"<?= sec_attr($copy, 'plans') ?>><?= sec_edit('plans') ?>
    <div class="container">
        <?= section_head($copy, 'plans', $brand) ?>
        <?php if (!$plans): ?>
            <p class="empty">در حال حاضر طرح فعالی برای نمایش وجود ندارد.</p>
        <?php else: ?>
        <div class="plans">
            <?php foreach (array_slice($plans, 0, 4) as $p): ?>
            <article class="plan">
                <header><h3><?= e($p['name']) ?></h3><span class="plan__months"><?= fa((string) $p['months']) ?> <small>ماهه</small></span></header>
                <dl>
                    <div><dt>نرخ سالانه</dt><dd><?= fa((string) (float) $p['annual_rate_percent']) ?>٪</dd></div>
                    <div><dt>کارمزد</dt><dd><?= (float) $p['fee_percent'] > 0 ? fa((string) (float) $p['fee_percent']) . '٪' : 'ندارد' ?></dd></div>
                    <div><dt>حداقل مبلغ</dt><dd><?= money((int) $p['min_amount']) ?></dd></div>
                    <div><dt>حداکثر مبلغ</dt><dd><?= money((int) $p['max_amount']) ?></dd></div>
                </dl>
                <p class="plan__sample">برای <?= money((int) $p['min_amount']) ?> حدود <strong><?= money((int) $p['sample']) ?></strong> در ماه</p>
                <a class="btn btn--secondary btn--block" data-plan="<?= (int) $p['id'] ?>" data-amount="<?= (int) $p['min_amount'] ?>" href="/?plan=<?= (int) $p['id'] ?>&amp;amount=<?= (int) $p['min_amount'] ?>#calc">محاسبه‌ی این طرح</a>
            </article>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($plans): ?>
<section class="section section--alt" id="calc"<?= sec_attr($copy, 'calc') ?>><?= sec_edit('calc') ?>
    <div class="container calc">
        <div class="calc__intro">
            <span class="eyebrow">ماشین‌حساب قسط</span>
            <h2>قسط ماهانه‌ی خود را ببینید</h2>
            <p>مبلغ و طرح را انتخاب کنید؛ قسط ماهانه، مجموع سود و کارمزد و جدول کامل اقساط بلافاصله نمایش داده می‌شود.</p>
            <p class="hint">محاسبه به‌صورت نمونه و بر اساس نرخ فعلی طرح است.</p>
        </div>
        <div class="calc__box card">
            <form class="form calc__form" method="get" action="/#calc" id="calcForm">
                <div class="field"><label for="calcPlan">طرح</label>
                    <select class="input" id="calcPlan" name="plan">
                        <?php foreach ($plans as $p): ?><option value="<?= (int) $p['id'] ?>" data-min="<?= (int) $p['min_amount'] ?>" data-max="<?= (int) $p['max_amount'] ?>"<?= (int) $p['id'] === (int) $selPlan ? ' selected' : '' ?>><?= e($p['name']) ?> — <?= fa((string) $p['months']) ?> ماهه</option><?php endforeach; ?>
                    </select></div>
                <div class="field"><label for="calcAmount">مبلغ (ریال)</label>
                    <input class="input input--ltr" id="calcAmount" name="amount" inputmode="numeric" data-money autocomplete="off" value="<?= $amount ? e(number_format($amount)) : '' ?>" placeholder="مثلاً 20,000,000"></div>
                <div class="field"><label for="calcDown">پیش‌پرداخت (ریال) <small>اختیاری</small></label>
                    <input class="input input--ltr" id="calcDown" name="down" inputmode="numeric" data-money autocomplete="off" value="<?= !empty($down) ? e(number_format($down)) : '' ?>" placeholder="0"></div>
                <button class="btn btn--primary" type="submit">محاسبه</button>
            </form>
            <div class="quote" id="quote" aria-live="polite">
                <p class="quote__error" data-q-error<?= ($quote && isset($quote['error'])) ? '' : ' hidden' ?>><?= ($quote && isset($quote['error'])) ? e($quote['error']) : '' ?></p>
                <p class="quote__idle" data-q-idle<?= $quote ? ' hidden' : '' ?>>مبلغ را وارد کنید تا قسط محاسبه شود.</p>
                <div class="quote__result" data-q-result<?= ($quote && !isset($quote['error'])) ? '' : ' hidden' ?>>
                    <div class="quote__main"><span>قسط ماهانه</span><strong data-q="monthly"><?= ($quote && !isset($quote['error'])) ? e($quote['monthly']) : '' ?></strong><small class="quote__sub">تأمین مالی: <span data-q="financed"><?= ($quote && !isset($quote['error'])) ? e($quote['financed']) : '' ?></span> · <span data-q="plan"><?= ($quote && !isset($quote['error'])) ? e($quote['plan']) : '' ?></span></small><small>اولین سررسید: <span data-q="first_due"><?= ($quote && !isset($quote['error'])) ? e($quote['first_due']) : '' ?></span></small></div>
                    <dl class="quote__grid">
                        <div><dt>تعداد اقساط</dt><dd data-q="months"><?= ($quote && !isset($quote['error'])) ? e($quote['months']) : '' ?></dd></div>
                        <div><dt>مجموع سود</dt><dd data-q="interest"><?= ($quote && !isset($quote['error'])) ? e($quote['interest']) : '' ?></dd></div>
                        <div><dt>کارمزد</dt><dd data-q="fee"><?= ($quote && !isset($quote['error'])) ? e($quote['fee']) : '' ?></dd></div>
                        <div><dt>مجموع پرداختی</dt><dd data-q="total"><?= ($quote && !isset($quote['error'])) ? e($quote['total']) : '' ?></dd></div>
                    </dl>
                    <details class="quote__table"><summary>مشاهده‌ی جدول اقساط</summary>
                        <div class="table-wrap"><table class="sch"><thead><tr><th>قسط</th><th>سررسید</th><th>مبلغ</th></tr></thead>
                            <tbody data-q-rows><?php if ($quote && !isset($quote['error'])): foreach ($quote['rows'] as $r): ?><tr><td><?= e($r['seq']) ?></td><td><?= e($r['due']) ?></td><td><?= e($r['amount']) ?></td></tr><?php endforeach; endif; ?></tbody></table></div>
                    </details>
                    <p class="quote__disclaimer"><?= icon('shield', 16) ?><span>این محاسبه بر اساس نرخ فعلی طرح و صرفاً جهت اطلاع است؛ مبلغ نهایی قسط پس از بررسی و در قرارداد درج می‌شود. نرخ‌ها ممکن است تغییر کنند.</span></p>
                    <a class="btn btn--primary btn--block" href="#apply" data-apply-from-quote>ثبت درخواست با این طرح<?= icon('arrow-left', 18) ?></a>
                </div>
            </div>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($merchants): ?>
<section class="section" id="market"<?= sec_attr($copy, 'market') ?>><?= sec_edit('market') ?>
    <div class="container">
        <?= section_head($copy, 'market', $brand) ?>
        <ul class="merchants">
            <?php foreach ($merchants as $m): ?>
            <li class="merchant"><span class="merchant__avatar"><?= e(mb_substr($m['name'], 0, 1)) ?></span><div><strong><?= e($m['name']) ?></strong><small><?= (int) $m['products'] > 0 ? fa((string) $m['products']) . ' کالای موجود' : 'فروشگاه فعال' ?></small></div></li>
            <?php endforeach; ?>
        </ul>
        <?php if ($products): ?>
        <div class="section__row products-head"><h3>جدیدترین کالاها</h3><a href="/catalog">مشاهده‌ی همه‌ی محصولات</a></div>
        <div class="grid grid--products">
            <?php foreach ($products as $pr): \App\Core\View::partial('site-product-card', ['pr' => $pr]); endforeach; ?>
        </div>
        <?php endif; ?>
        <p class="section__more"><a class="btn btn--secondary" href="/shops">مشاهده‌ی همه‌ی فروشگاه‌ها</a> <a class="btn btn--ghost" href="/merchant-register">فروشنده هستید؟ ثبت پذیرنده</a></p>
    </div>
</section>
<?php endif; ?>

<section class="section" id="lifecycle"<?= sec_attr($copy, 'lifecycle') ?>><?= sec_edit('lifecycle') ?>
    <div class="container">
        <?= section_head($copy, 'lifecycle', $brand) ?>
        <ol class="life">
            <?php foreach ([['file-text', 'ثبت درخواست', 'مبلغ و طرح'], ['user', 'ورود با کد یکبارمصرف', 'بدون رمز'], ['shield', 'احراز هویت', 'اطلاعات و رضایت‌نامه'], ['clipboard', 'بررسی اعتبار', 'در انتظار · تأیید · رد · نیاز به تکمیل'], ['file-text', 'قرارداد', 'نسخه نهایی شرایط'], ['cart', 'خرید و پرداخت', 'فروشگاه طرف قرارداد'], ['calendar', 'پیگیری و اقساط', 'سررسید و رسید']] as $i => [$ic, $t, $d]): ?>
            <li class="life__item"><span class="life__dot"><?= icon($ic, 18) ?></span><strong><?= fa((string) ($i + 1)) ?>. <?= e($t) ?></strong><small><?= e($d) ?></small></li>
            <?php endforeach; ?>
        </ol>
        <p class="section__more"><a class="btn btn--primary" href="/portal"><?= icon('user', 18) ?>ورود به پنل مشتریان</a> <a class="btn btn--ghost" href="/track">پیگیری درخواست با کد</a> <a class="btn btn--ghost" href="/help-center">راهنما و پرسش‌ها</a></p>
    </div>
</section>

<section class="section section--alt" id="partners"<?= sec_attr($copy, 'partners') ?>><?= sec_edit('partners') ?>
    <div class="container cta-pair">
        <article class="cta-card cta-card--merchant">
            <span class="cta-card__icon"><?= icon('store', 26) ?></span>
            <h3>فروشنده‌اید؟ به شبکهٔ فروشگاه‌ها بپیوندید</h3>
            <p>پیشنهاد فروش اقساطی به مشتریان، تسویه منظم و حسابداری شفاف. فرم ثبت پذیرنده را پر کنید تا کارشناس تماس بگیرد.</p>
            <a class="btn btn--primary" href="/merchant-register">ثبت پذیرنده<?= icon('arrow-left', 18) ?></a>
        </article>
        <article class="cta-card cta-card--app">
            <span class="cta-card__icon"><?= icon('wallet', 26) ?></span>
            <h3>اقساط و اعتبار شما، همیشه در دسترس</h3>
            <p>پنل مشتریان روی موبایل هم کامل کار می‌کند: موجودی کیف پول، قسط بعدی و پرداخت آنلاین.</p>
            <a class="btn btn--secondary" href="/download-app">دریافت اپلیکیشن</a>
        </article>
    </div>
</section>

<section class="section section--alt" id="faq"<?= sec_attr($copy, 'faq') ?>><?= sec_edit('faq') ?>
    <div class="container faq-wrap">
        <?= section_head($copy, 'faq', $brand) ?>
        <div class="faq">
            <?php foreach ($faq as [$q, $a]): ?>
            <details class="faq__item"><summary><?= e($q) ?></summary><p><?= e($a) ?></p></details>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section class="section" id="apply"<?= sec_attr($copy, 'apply') ?>><?= sec_edit('apply') ?>
    <div class="container apply">
        <div class="apply__intro">
            <span class="eyebrow">درخواست اعتبار</span>
            <h2>همین حالا درخواست خود را ثبت کنید</h2>
            <p>اطلاعات خود را وارد کنید تا یکی از کارشناسان با شما تماس بگیرد. ثبت درخواست هیچ تعهدی ایجاد نمی‌کند.</p>
            <ul class="apply__points">
                <li><?= icon('check', 18) ?>پاسخ‌گویی توسط کارشناس</li>
                <li><?= icon('check', 18) ?>بدون هزینه‌ی ثبت درخواست</li>
                <li><?= icon('check', 18) ?>اطلاعات شما نزد ما محفوظ است</li>
            </ul>
        </div>
        <?php $ap = \App\Services\RegistrationService::applyState(); ?>
<?php if ($ap['state'] === 'guest'): ?>
        <div class="card apply__form apply__gate" id="applyForm">
            <h3>برای ثبت درخواست، ابتدا ثبت‌نام کنید</h3>
            <p>درخواست اعتبار فقط برای مشتریان ثبت‌نام‌شده با پروفایل کامل پذیرفته می‌شود تا بررسی سریع‌تر و دقیق‌تر انجام شود.</p>
            <div class="apply__gate-actions"><a class="btn btn--primary" href="/register">ثبت‌نام</a><a class="btn btn--ghost" href="/login"><span>قبلاً ثبت‌نام کرده‌ام؛ ورود</span></a></div>
        </div>
<?php elseif ($ap['state'] === 'incomplete'): ?>
        <div class="card apply__form apply__gate" id="applyForm">
            <h3>پروفایل شما کامل نیست</h3>
            <p>برای ثبت درخواست، این موارد را در پروفایل کامل کنید:</p>
            <ul class="apply__missing"><?php foreach ($ap['missing'] as $m): ?><li><?= e($m) ?></li><?php endforeach; ?></ul>
            <div class="apply__gate-actions"><a class="btn btn--primary" href="/portal/profile?next=apply">تکمیل پروفایل</a></div>
        </div>
<?php else: ?>
        <form class="card form apply__form" method="post" action="/apply" id="applyForm" novalidate data-guard>
            <?= csrf_field() ?>
            <p class="hint">درخواست به نام <b><?= e($ap['customer']['full_name']) ?></b> (موبایل <bdi><?= e(fa((string) $ap['customer']['mobile'])) ?></bdi>) ثبت می‌شود.</p>
            <div class="form-grid">
                <div class="field"><label for="a_amount">مبلغ درخواستی (ریال) <small>(اختیاری)</small></label><input class="input input--ltr" id="a_amount" name="requested_amount" inputmode="numeric" data-money value="<?= e(old('requested_amount')) ?>"></div>
                <div class="field"><label for="a_plan">طرح موردنظر <small>(اختیاری)</small></label>
                    <select class="input" id="a_plan" name="plan_id"><option value="">هنوز مطمئن نیستم</option>
                        <?php foreach ($plans as $p): ?><option value="<?= (int) $p['id'] ?>"<?= (string) old('plan_id') === (string) $p['id'] ? ' selected' : '' ?>><?= e($p['name']) ?> — <?= fa((string) $p['months']) ?> ماهه</option><?php endforeach; ?>
                    </select></div>
                <div class="field field--wide"><label for="a_msg">توضیحات <small>(اختیاری)</small></label><textarea class="input" id="a_msg" name="message" maxlength="500" rows="3"><?= e(old('message')) ?></textarea></div>
            </div>
            <div class="hp" aria-hidden="true"><label for="a_web">وب‌سایت</label><input id="a_web" name="website" tabindex="-1" autocomplete="off"></div>
            <?php \App\Core\View::partial('captcha', ['scope' => 'apply']); ?>
            <button class="btn btn--primary btn--lg" type="submit">ثبت درخواست اعتبار</button>
        </form>
<?php endif; ?>
    </div>
</section>
