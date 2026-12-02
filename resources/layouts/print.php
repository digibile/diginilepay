<?php
/** @var string $title @var string $page @var string $content @var array $flashes */
$co = \App\Core\Database::one('SELECT name, brand_name, legal_name, economic_code, phone, address FROM companies WHERE id = ?', [\App\Core\Auth::companyId()]) ?: [];
$user = \App\Core\Auth::user();
?>
<!doctype html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($title) ?> | <?= e($co['brand_name'] ?? $co['name'] ?? 'دیجی بایل پی') ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/core/variables.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/core/reset.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/core/typography.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/pages/print.css')) ?>">
</head>
<body class="pg-print">
<div class="sheet-tools"><button class="pbtn" type="button" data-print>چاپ</button><button class="pbtn pbtn--ghost" type="button" data-close>بستن</button></div>
<article class="sheet">
    <header class="sheet__head">
        <div class="sheet__org">
            <strong><?= e($co['legal_name'] ?? $co['name'] ?? '') ?></strong>
            <span><?php if (!empty($co['economic_code'])): ?>کد اقتصادی: <?= e($co['economic_code']) ?> · <?php endif; ?><?php if (!empty($co['phone'])): ?>تلفن: <?= e($co['phone']) ?><?php endif; ?></span>
            <?php if (!empty($co['address'])): ?><span><?= e($co['address']) ?></span><?php endif; ?>
        </div>
        <div class="sheet__title"><h1><?= e($doc['heading'] ?? $title) ?></h1>
            <p><?php if (!empty($doc['number'])): ?>شماره: <b><?= e((string) $doc['number']) ?></b> · <?php endif; ?>تاریخ: <b><?= e(jdate($doc['date'] ?? date('Y-m-d'))) ?></b></p></div>
    </header>
    <?= $content ?>
    <footer class="sheet__foot"><span>چاپ‌کننده: <?= e((string) ($user['full_name'] ?? '')) ?></span><span>تاریخ چاپ: <?= e(jdate(date('Y-m-d'), true)) ?></span></footer>
</article>
<script src="<?= e(asset('js/print.js')) ?>" defer></script>
</body>
</html>
