<?php
/** @var string $title @var string $page @var string $content @var array $flashes @var string $brand @var array $merchants @var array $contact @var bool $loggedIn */
$year = (new \DateTime())->format('Y');
$yearFa = fa((string) \App\Core\Jalali::toJalali((int) $year, (int) date('n'), (int) date('j'))[0]);
$meta = $meta ?? [];
$categories = $categories ?? [];
$isHome = !empty($meta['home']);
$pageTitle = $isHome ? $brand . ' | خرید اقساطی هوشمند' : ($title ? $title . ' | ' . $brand : $brand);
$desc = $meta['description'] ?? ($brand . ' — اعتبار لحظه‌ای و خرید اقساطی با شرایط شفاف. طرح‌ها را ببینید، قسط خود را محاسبه کنید و درخواست اعتبار ثبت کنید.');
$base = \App\Services\SiteService::baseUrl();
$services = \App\Services\SiteService::SERVICES;
$nav = [['/', 'خانه'], ['/shops', 'فروشگاه‌ها'], ['/instore', 'خرید حضوری'], ['/#calc', 'محاسبه قسط'], ['/about-us', 'درباره ما'], ['/contact-us', 'تماس']];
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="<?= e($desc) ?>">
    <?php if (!empty($meta['noindex'])): ?><meta name="robots" content="noindex, nofollow"><?php endif; ?>
    <?php if ($base !== '' && !empty($meta['canonical'])): ?><link rel="canonical" href="<?= e($base . $meta['canonical']) ?>"><meta property="og:url" content="<?= e($base . $meta['canonical']) ?>"><?php endif; ?>
    <meta property="og:description" content="<?= e($desc) ?>">
    <meta property="og:locale" content="fa_IR">
    <meta name="twitter:card" content="summary">
    <meta name="color-scheme" content="light dark">
    <meta property="og:title" content="<?= e($pageTitle) ?>">
    <meta property="og:type" content="website">
    <meta name="theme-color" content="#4f46e5">
    <title><?= e($pageTitle) ?></title>
    <?php foreach ((array) ($meta['jsonld'] ?? []) as $ld): ?><script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?></script><?php endforeach; ?>
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <link rel="stylesheet" href="<?= e(asset('css/core/variables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/core/reset.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/core/typography.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/core/brand.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/buttons.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/btn-pro.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/forms.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/notifications.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/pages/site.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/pages/site-catalog.css')) ?>">
    <?php foreach ((array) ($meta['css'] ?? []) as $__c): if (preg_match('/^[a-z0-9-]+$/', (string) $__c)): ?><link rel="stylesheet" href="<?= e(asset('css/pages/' . $__c . '.css')) ?>"><?php endif; endforeach; ?>
</head>
<body class="pg-site">
<a class="skip-link" href="#main">پرش به محتوا</a>
<header class="site-header" id="top">
    <div class="container site-header__inner">
        <a class="site-brand" href="/" aria-label="<?= e($brand) ?> — صفحه اصلی">
            <?php if (!empty($logo)): ?><img class="brand-logo" src="<?= e($logo) ?>" alt="" width="40" height="40"><?php else: ?><span class="brand-mark"><?= icon('logo', 22) ?></span><?php endif; ?>
            <span class="site-brand__text"><strong><?= e($brand) ?></strong><small>تسهیلات و خرید اقساطی</small></span>
        </a>
        <nav class="site-nav" id="siteNav" aria-label="منوی اصلی">
            <?php
            $__portal0 = !empty($_SESSION['portal_cid']);
            $__staff0 = \App\Core\Auth::check() || \App\Core\Auth::pendingStaff() !== null;
            $__name0 = (string) ($_SESSION['display_name'] ?? '');
            $__in = $__portal0 || $__staff0;
            ?>
            <div class="m-acct">
                <?php if ($__in): ?>
                    <a class="m-acct__me" href="<?= $__portal0 ? '/portal' : '/me' ?>"><span class="m-acct__av"><?= e(mb_substr($__name0 !== '' ? $__name0 : 'ح', 0, 1)) ?></span><span><strong><?= e($__name0 !== '' ? $__name0 : 'حساب من') ?></strong><small>مشاهده‌ی پروفایل و درخواست‌ها</small></span></a>
                <?php else: ?>
                    <p class="m-acct__t">به <?= e($brand) ?> خوش آمدید</p>
                    <p class="m-acct__s">برای ثبت درخواست اعتبار و پیگیری اقساط وارد شوید یا ثبت‌نام کنید.</p>
                    <div class="m-acct__btns"><a class="btn btn--primary" href="/login"><?= icon('user', 18) ?><span>ورود</span></a><a class="btn btn--secondary" href="/register"><span>ثبت‌نام</span></a></div>
                <?php endif; ?>
            </div>
            <a href="/">خانه</a>
            <details class="nav-drop"><summary>محصولات</summary>
                <div class="nav-drop__panel">
                    <a class="nav-drop__all" href="/catalog">همه‌ی محصولات<?= icon('arrow-left', 14) ?></a>
                    <?php foreach ($categories as $c): ?><a href="/catalog?cat=<?= (int) $c['id'] ?>"><?= icon($c['icon'], 16) ?><span><?= e($c['name']) ?></span></a><?php endforeach; ?>
                </div></details>
            <a href="/shops">فروشگاه‌ها</a>
            <a href="/instore">خرید حضوری</a>
            <details class="nav-drop"><summary>خدمات</summary>
                <div class="nav-drop__panel">
                    <?php foreach ($services as $slug => $sv): ?><a href="/service/<?= e($slug) ?>"><?= icon($sv['icon'], 16) ?><span><?= e($sv['title']) ?></span></a><?php endforeach; ?>
                </div></details>
            <a href="/#calc">محاسبه قسط</a>
            <a href="/about-us">درباره ما</a>
            <a href="/help-center">راهنما</a>
            <a href="/track">پیگیری</a>
            <a href="/contact-us">تماس</a>
            <?php
            $__portal = !empty($_SESSION['portal_cid']);
            $__staff = \App\Core\Auth::check() || \App\Core\Auth::pendingStaff() !== null; // فقط کسی که نقش مدیریتی دارد
            $__name = (string) ($_SESSION['display_name'] ?? '');
            ?>
            <div class="site-nav__cta">
                <?php if ($__portal || $__staff): ?>
                    <a class="btn btn--ghost site-nav__me" href="<?= $__portal ? '/portal' : '/me' ?>" title="پروفایل من"><?= icon('user', 18) ?><span><?= e($__name !== '' ? $__name : 'حساب من') ?></span></a>
                    <?php if ($__staff): ?><a class="btn btn--secondary" href="<?= \App\Core\Auth::check() ? '/dashboard' : '/manage/login' ?>"><?= icon('lock', 18) ?><span>ورود به پنل</span></a><?php endif; ?>
                    <form method="post" action="/portal/logout"><?= csrf_field() ?><button class="btn btn--ghost" type="submit">خروج</button></form>
                <?php else: ?>
                    <a class="btn btn--ghost" href="/login">ورود</a>
                    <a class="btn btn--ghost" href="/register">ثبت‌نام</a>
                <?php endif; ?>
                <a class="btn btn--primary" href="/#apply">درخواست اعتبار</a>
            </div>
        </nav>
        <div class="site-header__tools">
            <button class="site-icon-btn" type="button" data-theme-toggle aria-label="تغییر پوسته روشن/تیره"><span class="theme-icon--light"><?= icon('sun', 20) ?></span><span class="theme-icon--dark"><?= icon('moon', 20) ?></span></button>
            <a class="site-icon-btn site-header__acct" href="<?= !empty($_SESSION['portal_cid']) ? '/portal' : (\App\Core\Auth::check() || \App\Core\Auth::pendingStaff() !== null ? '/me' : '/login') ?>" aria-label="<?= !empty($_SESSION['portal_cid']) || \App\Core\Auth::check() || \App\Core\Auth::pendingStaff() !== null ? 'حساب من' : 'ورود به حساب' ?>"><?= icon('user', 20) ?></a>
            <button class="site-icon-btn site-header__toggle" type="button" data-site-nav-toggle aria-controls="siteNav" aria-expanded="false" aria-label="باز کردن منو"><?= icon('menu', 22) ?></button>
        </div>
    </div>
    <div class="site-searchbar">
        <div class="container site-searchbar__inner">
            <form class="site-search" role="search" action="/search" method="get">
                <label class="sr-only" for="siteQ">جست‌وجوی کالا یا فروشگاه</label>
                <input class="input" id="siteQ" type="search" name="q" maxlength="80" placeholder="جست‌وجوی کالا یا فروشگاه…" value="<?= e((string) ($_GET['q'] ?? '')) ?>" autocomplete="off" enterkeyhint="search">
                <button class="btn btn--primary" type="submit"><?= icon('search', 18) ?><span>جست‌وجو</span></button>
            </form>
            <?php if ($categories): ?><ul class="site-chips" aria-label="دسته‌های محبوب"><?php foreach (array_slice($categories, 0, 6) as $c): ?><li><a href="/catalog?cat=<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a></li><?php endforeach; ?></ul><?php endif; ?>
        </div>
    </div>
</header>

<main id="main">
    <?php if ($flashes): ?>
    <div class="container site-flash" id="flash">
        <?php foreach ($flashes as [$type, $msg]): ?><div class="notice notice--<?= e($type) ?>" role="alert"><?= e($msg) ?></div><?php endforeach; ?>
    </div>
    <?php endif; ?>
    <?= $content ?>
</main>

<nav class="m-tabbar" aria-label="دسترسی سریع">
    <?php $__u = $_SERVER['REQUEST_URI'] ?? '/'; $__p = parse_url($__u, PHP_URL_PATH) ?: '/'; $__acct = !empty($_SESSION['portal_cid']) ? '/portal' : (\App\Core\Auth::check() || \App\Core\Auth::pendingStaff() !== null ? '/me' : '/login'); ?>
    <a href="/"<?= $__p === '/' ? ' class="is-on" aria-current="page"' : '' ?>><?= icon('home', 22) ?><span>خانه</span></a>
    <a href="/shops"<?= str_starts_with($__p, '/shops') || str_starts_with($__p, '/catalog') ? ' class="is-on"' : '' ?>><?= icon('store', 22) ?><span>فروشگاه</span></a>
    <a class="m-tabbar__fab" href="/#apply" aria-label="درخواست اعتبار"><?= icon('zap', 24) ?><span>درخواست اعتبار</span></a>
    <a href="/track"<?= str_starts_with($__p, '/track') ? ' class="is-on"' : '' ?>><?= icon('search', 22) ?><span>پیگیری</span></a>
    <a href="<?= e($__acct) ?>"<?= in_array($__p, ['/login', '/register', '/portal'], true) || str_starts_with($__p, '/portal') ? ' class="is-on"' : '' ?>><?= icon('user', 22) ?><span><?= $__acct === '/login' ? 'ورود' : 'حساب من' ?></span></a>
</nav>

<footer class="site-footer">
    <div class="container site-footer__grid">
        <div class="site-footer__about">
            <a class="site-brand site-brand--footer" href="/"><?php if (!empty($logo)): ?><img class="brand-logo" src="<?= e($logo) ?>" alt="" width="40" height="40"><?php else: ?><span class="brand-mark"><?= icon('logo', 22) ?></span><?php endif; ?><span class="site-brand__text"><strong><?= e($brand) ?></strong><small>تسهیلات و خرید اقساطی</small></span></a>
            <p><?= e($contact['footer_note'] ?? '') ?></p>
        </div>
        <nav class="site-footer__col" aria-label="دسترسی سریع">
            <h2>دسترسی سریع</h2>
            <a href="/shops">فروشگاه‌ها</a>
            <a href="/catalog">محصولات</a>
            <a href="/instore">خرید حضوری</a>
            <a href="/about-us">درباره ما</a>
            <a href="/help-center">مرکز راهنما</a>
            <a href="/track">پیگیری درخواست</a>
            <a href="/contact-us">تماس با ما</a>
            <a href="/merchant-register">ثبت پذیرنده (فروشندگان)</a>
            <a href="/download-app">دریافت اپلیکیشن</a>
        </nav>
        <nav class="site-footer__col" aria-label="خدمات و حساب">
            <h2>خدمات و حساب</h2>
            <?php foreach ($services as $slug => $sv): ?><a href="/service/<?= e($slug) ?>"><?= e($sv['title']) ?></a><?php endforeach; ?>
            <?php if (!empty($_SESSION['portal_cid'])): ?><a href="/portal">حساب من</a><?php else: ?><a href="/login">ورود</a><a href="/register">ثبت‌نام</a><?php endif; ?>
            <?php if ($loggedIn): ?><a href="/dashboard">پنل مدیریت</a><?php endif; ?>
        </nav>
        <?php if ($categories): ?>
        <nav class="site-footer__col" aria-label="دسته‌های محبوب">
            <h2>دسته‌های محبوب</h2>
            <?php foreach (array_slice($categories, 0, 6) as $c): ?><a href="/catalog?cat=<?= (int) $c['id'] ?>"><?= e($c['name']) ?></a><?php endforeach; ?>
        </nav>
        <?php endif; ?>
        <div class="site-footer__col">
            <h2>تماس با ما</h2>
            <?php if (!empty($contact['phone'])): ?><span class="site-footer__item"><?= icon('phone', 16) ?><bdi><?= e($contact['phone']) ?></bdi></span><?php endif; ?>
            <?php if (!empty($contact['email'])): ?><span class="site-footer__item"><?= icon('mail', 16) ?><bdi><?= e($contact['email']) ?></bdi></span><?php endif; ?>
            <?php if (!empty($contact['address'])): ?><span class="site-footer__item"><?= icon('pin', 16) ?><span><?= e($contact['address']) ?></span></span><?php endif; ?>
            <?php if (empty($contact['phone']) && empty($contact['email']) && empty($contact['address'])): ?><a href="/#apply">ثبت درخواست و تماس کارشناس</a><?php endif; ?>
        </div>
    </div>
    <div class="container site-footer__bottom">
        <span>© <?= $yearFa ?> <?= e($brand) ?>. همه‌ی حقوق محفوظ است.</span>
        <span>اطلاعات نرخ و اقساط جنبه‌ی اطلاع‌رسانی دارد؛ شرایط نهایی در قرارداد درج می‌شود.</span>
        <a href="#top" class="site-footer__up" data-top><?= icon('arrow-left', 16) ?><span>بازگشت به بالا</span></a>
    </div>
</footer>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/guard.js')) ?>" defer></script>
<script src="<?= e(asset('js/inputs.js')) ?>" defer></script>
<script src="<?= e(asset('js/pages/site.js')) ?>" defer></script>
<?php foreach ((array) ($meta['js'] ?? []) as $__j): if (preg_match('/^[a-z0-9-]+$/', (string) $__j)): ?><script src="<?= e(asset('js/pages/' . $__j . '.js')) ?>" defer></script><?php endif; endforeach; ?>
</body>
</html>
