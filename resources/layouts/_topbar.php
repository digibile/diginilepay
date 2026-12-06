<?php
/** @var array $user @var string $title @var string $crumbGroup */
$alertCount = \App\Services\AlertService::count(\App\Core\Auth::companyId());
$initial = e(mb_substr((string) ($user['full_name'] ?? '؟'), 0, 1));
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$isTemplateManager = $requestPath === '/builder-templates';
?>
<header class="topbar">
    <button class="btn btn--icon topbar__toggle" type="button" id="sidebarToggle" aria-label="باز کردن منو" aria-controls="sidebar" aria-expanded="false"><?= icon('menu') ?></button>
    <a class="btn btn--ghost btn--sm topbar__back" href="/dashboard" data-back title="بازگشت به صفحه‌ی قبل"><?= icon('arrow-right', 18) ?><span>بازگشت</span></a>
    <?php if ($isTemplateManager && \App\Core\Auth::can('builder.manage')): ?><a class="btn btn--primary btn--sm topbar__template" href="/builder-templates#new-template" title="ساخت قالب جدید"><?= icon('plus', 16) ?><span>قالب جدید</span></a><?php endif; ?>
    <?php if (\App\Core\Auth::can('system.update')): ?><a class="btn btn--primary btn--sm topbar__update" href="/updates#upload" title="بارگذاری و بررسی بسته‌ی به‌روزرسانی"><?= icon('upload', 16) ?><span>به‌روزرسانی جدید</span></a><?php endif; ?>
    <nav class="crumbs" aria-label="مسیر صفحه">
        <a class="crumbs__home" href="/dashboard"><?= icon('home', 16) ?><span class="sr-only">خانه</span></a>
        <?php if ($crumbGroup !== ''): ?><span class="crumbs__sep" aria-hidden="true">/</span><span class="crumbs__group"><?= e($crumbGroup) ?></span><?php endif; ?>
        <span class="crumbs__sep" aria-hidden="true">/</span>
        <h1 class="topbar__title crumbs__here"><?= e($title) ?></h1>
    </nav>
    <button class="topbar__search" type="button" data-cmdk-open aria-label="جست‌وجوی سریع در منو" aria-haspopup="dialog">
        <?= icon('search', 18) ?><span class="topbar__search-text">جست‌وجو در منو…</span><kbd class="kbd ltr">Ctrl K</kbd>
    </button>
    <a class="btn btn--ghost btn--sm topbar__home" href="/" target="_blank" rel="noopener" title="مشاهده سایت عمومی (در زبانه‌ی جدید)"><?= icon('home', 18) ?><span>مشاهده سایت</span></a>
    <button class="btn btn--ghost btn--sm topbar__print" type="button" data-print-page title="چاپ این صفحه"><?= icon('printer', 18) ?><span>چاپ</span></button>
    <button class="topbar__theme" type="button" data-theme-toggle aria-label="تغییر پوسته روشن/تیره" title="پوسته روشن/تیره"><span class="theme-icon--light"><?= icon('sun', 20) ?></span><span class="theme-icon--dark"><?= icon('moon', 20) ?></span></button>
    <a class="topbar__bell" href="/alerts" title="هشدارها" aria-label="هشدارها"><?= icon('bell', 20) ?><?php if ($alertCount > 0): ?><span class="topbar__badge"><?= fa((string) min($alertCount, 99)) ?></span><?php endif; ?></a>
    <div class="umenu" data-umenu>
        <button class="topbar__user" type="button" data-umenu-btn aria-haspopup="menu" aria-expanded="false" title="منوی کاربر">
            <span class="avatar" aria-hidden="true"><?= $initial ?></span>
            <span class="topbar__who">
                <span class="topbar__name"><?= e($user['full_name'] ?? '') ?></span>
                <small><?= e(($user['role_name'] ?? '') . ' · ' . ($user['company_name'] ?? '')) ?></small>
            </span>
            <svg class="icon topbar__caret" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
        </button>
        <div class="umenu__panel" role="menu" hidden>
            <div class="umenu__head"><span class="avatar avatar--lg" aria-hidden="true"><?= $initial ?></span>
                <div><strong><?= e($user['full_name'] ?? '') ?></strong><small><?= e($user['role_name'] ?? '') ?></small></div></div>
            <a class="umenu__item" role="menuitem" href="/account"><?= icon('user', 18) ?><span>حساب کاربری</span></a>
            <a class="umenu__item" role="menuitem" href="/alerts"><?= icon('bell', 18) ?><span>هشدارها</span></a>
            <button class="umenu__item" role="menuitem" type="button" data-theme-toggle><span class="theme-icon--light"><?= icon('moon', 18) ?></span><span class="theme-icon--dark"><?= icon('sun', 18) ?></span><span>تغییر پوسته</span></button>
            <form method="post" action="/logout"><?= csrf_field() ?>
                <button class="umenu__item umenu__item--danger" role="menuitem" type="submit"><?= icon('logout', 18) ?><span>خروج</span></button>
            </form>
        </div>
    </div>
</header>
