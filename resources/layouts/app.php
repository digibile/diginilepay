<?php
/** @var string $title @var string $page @var string $content @var array $menu @var array $flashes */
use App\Core\Auth;

$user = Auth::user();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light dark">
    <script src="<?= e(asset('js/theme.js')) ?>"></script>
    <title><?= e($title) ?> | دیجی بایل پی</title>
    <link rel="stylesheet" href="<?= e(asset('css/core/variables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/core/reset.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/core/typography.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/core/brand.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/core/layout.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/buttons.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/forms.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/tables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/badges.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/notifications.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/pagination.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/stats.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/filters.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/ai.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/ui.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/btn-pro.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/pro.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components/print.css')) ?>" media="print">
    <?php if (in_array($page, ['dashboard', 'reports'], true)): ?>
    <link rel="stylesheet" href="<?= e(asset('css/components/charts.css')) ?>">
    <?php endif; ?>
    <link rel="stylesheet" href="<?= e(asset('css/pages/' . $page . '.css')) ?>">
</head>
<body class="pg-<?= e($page) ?>">
<div class="shell">
    <?php require __DIR__ . '/_sidebar.php'; ?>
    <button class="scrim" type="button" data-nav-close aria-label="بستن منو" tabindex="-1"></button>
    <div class="main">
        <?php require __DIR__ . '/_topbar.php'; ?>
        <main class="content">
            <?php foreach ($flashes as [$type, $msg]): ?>
                <div class="notice notice--<?= e($type) ?>" role="alert"><?= e($msg) ?></div>
            <?php endforeach; ?>
            <?= $content ?>
        </main>
    </div>
</div>
<div class="cmdk" id="cmdk" role="dialog" aria-modal="true" aria-label="جست‌وجوی سریع در منو" hidden>
    <div class="cmdk__box">
        <div class="cmdk__input"><?= icon('search', 18) ?><input type="search" id="cmdkInput" placeholder="نام صفحه را بنویسید…" autocomplete="off" aria-label="جست‌وجو در منو"><kbd class="kbd">Esc</kbd></div>
        <ul class="cmdk__list" id="cmdkList" role="listbox"></ul>
        <p class="cmdk__empty" id="cmdkEmpty" hidden>موردی پیدا نشد.</p>
    </div>
</div>
<?php if (\App\Core\Auth::can('ai.use') && \App\Services\AiService::areaOn('generic', \App\Core\Auth::companyId())): ?>
<template id="ai-auto-tpl"><?php \App\Core\View::partial('ai-assist', ['target' => '#', 'purpose' => 'generic', 'label' => '', 'max' => 400]); ?></template>
<script src="<?= e(asset('js/ai-auto.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
<script src="<?= e(asset('js/tables.js')) ?>" defer></script>
<script src="<?= e(asset('js/forms.js')) ?>" defer></script>
<script src="<?= e(asset('js/inputs.js')) ?>" defer></script>
<script src="<?= e(asset('js/ui.js')) ?>" defer></script>
<?php if (is_file(BASE_PATH . '/public/assets/js/pages/' . $page . '.js')): ?>
<script src="<?= e(asset('js/pages/' . $page . '.js')) ?>" defer></script>
<?php endif; ?>
</body>
</html>
