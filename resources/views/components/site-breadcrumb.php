<?php /** @var list<array{0:string,1:?string}> $crumbs */ ?>
<nav class="crumbs" aria-label="مسیر صفحه"><ol>
    <?php foreach ($crumbs as $i => [$name, $url]): ?>
        <li><?php if ($url !== null && $i < count($crumbs) - 1): ?><a href="<?= e($url) ?>"><?= e($name) ?></a><?php else: ?><span aria-current="page"><?= e($name) ?></span><?php endif; ?></li>
    <?php endforeach; ?>
</ol></nav>
