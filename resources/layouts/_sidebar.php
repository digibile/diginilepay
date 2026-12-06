<?php
/** سایدبار گروه‌بندی‌شده. @var array $menu  خروجی: $crumbGroup (نام گروه مسیر فعال) */
$groups = [
    'home' => ['نمای کلی', 'home', ['dashboard', 'alerts', 'portfolio', 'aging']],
    'cust' => ['مشتریان و اعتبار', 'users', ['customers', 'leads', 'credit-requests', 'approvals', 'documents', 'credit-policy', 'tickets', 'agents']],
    'loan' => ['تسهیلات و وصول', 'zap', ['loans', 'installments', 'collections', 'plans', 'payment-links', 'payment-gateways', 'legal']],
    'comm' => ['ارتباطات', 'bell', ['notifications', 'campaigns', 'sms-templates', 'messengers', 'callbacks', 'softphone', 'voice-calls', 'pbx-calls', 'csat']],
    'fin' => ['حسابداری', 'wallet', ['accounts', 'journal', 'journal-book', 'trial', 'statements', 'doc-templates', 'recurring', 'treasury', 'cheques', 'reconcile', 'vat', 'budget', 'fixed-assets', 'fiscal', 'dimensions', 'reports']],
    'shop' => ['فروشگاه', 'store', ['merchants', 'products', 'orders', 'settlements']],
    'site' => ['سایت و قالب‌ها', 'dashboard', ['site-settings', 'builder-forms', 'builder-pages', 'builder-templates', 'contract-templates']],
    'sys' => ['سیستم و امنیت', 'shield', ['integrations', 'api-access', 'companies', 'users', 'roles', 'audit', 'updates', 'go-live', 'legacy-vamcity']],
];
$byKey = [];
foreach ($menu as $it) { $byKey[$it['menu_key']] = $it; }
$bucket = [];
foreach ($groups as $gk => [$gl, $gi, $keys]) {
    foreach ($keys as $k) { if (isset($byKey[$k])) { $bucket[$gk][] = $byKey[$k]; unset($byKey[$k]); } }
}
foreach ($byKey as $it) { $bucket['home'][] = $it; } // ناشناخته‌ها زیر «نمای کلی»
$crumbGroup = '';
foreach ($bucket as $gk => $items) { foreach ($items as $it) { if ($it['active']) { $crumbGroup = $groups[$gk][0]; } } }
?>
<aside class="sidebar" id="sidebar">
    <div class="sidebar__brand">
        <a class="sidebar__home" href="/dashboard" aria-label="صفحه اصلی"><span class="brand-mark"><?= icon('logo', 22) ?></span>
        <div class="sidebar__name">
            <strong>دیجی بایل پی</strong>
            <small>نگار آذین فدک ایران</small>
        </div></a>
        <button class="btn btn--icon sidebar__close" type="button" data-nav-close aria-label="بستن منو"><?= icon('x', 18) ?></button>
    </div>
    <nav class="sidebar__nav" aria-label="منوی اصلی">
        <?php foreach ($groups as $gk => [$gl, $gi]): if (empty($bucket[$gk])) { continue; }
            $open = false; foreach ($bucket[$gk] as $it) { if ($it['active']) { $open = true; } } ?>
            <div class="sidebar__group<?= $open ? ' is-open' : '' ?>" data-sbg="<?= e($gk) ?>">
                <button class="sidebar__toggle" type="button" aria-expanded="<?= $open ? 'true' : 'false' ?>" aria-controls="sbg-<?= e($gk) ?>" title="<?= e($gl) ?>">
                    <span class="sidebar__ico"><?= icon($gi, 18) ?></span><span class="sidebar__label"><?= e($gl) ?></span>
                    <svg class="sidebar__chev sidebar__label" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
                <div class="sidebar__sub" id="sbg-<?= e($gk) ?>" role="group" aria-label="<?= e($gl) ?>">
                    <div class="sidebar__pophead"><?= e($gl) ?></div>
                    <?php foreach ($bucket[$gk] as $item): ?>
                        <a class="sidebar__link<?= $item['active'] ? ' is-active' : '' ?>" href="<?= e($item['url']) ?>" title="<?= e($item['title']) ?>" data-group="<?= e($gl) ?>"<?= $item['active'] ? ' aria-current="page"' : '' ?>>
                            <span class="sidebar__dot" aria-hidden="true"></span><span class="sidebar__label"><?= e($item['title']) ?></span><?php if (!empty($item['recently_updated'])): ?><span class="badge badge--ok" title="در به‌روزرسانی اخیر تغییر کرده است">جدید</span><?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </nav>
    <?php $su = \App\Core\Auth::user() ?? []; ?>
    <div class="sidebar__me"><span class="avatar" aria-hidden="true"><?= e(mb_substr((string) ($su['full_name'] ?? '؟'), 0, 1)) ?></span><span class="sidebar__label sidebar__me-t"><strong><?= e($su['full_name'] ?? '') ?></strong><small><?= e($su['role_name'] ?? '') ?></small></span></div>
    <div class="sidebar__foot">
        <button class="sidebar__collapse" type="button" data-sidebar-collapse aria-pressed="false" title="جمع‌کردن منو">
            <svg class="icon" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="3"/><path d="M9 4v16M15 10l-2 2 2 2"/></svg>
            <span class="sidebar__label">جمع‌کردن منو</span>
        </button>
    </div>
</aside>
