<?php /** @var array $f @var string $html @var string $done */ ?>
<div class="container page">
    <header class="page__head"><h1><?= e($f['title']) ?></h1></header>
    <div class="bf-wrap">
        <?php if ($done !== ''): ?><div class="notice notice--success" role="status"><?= e($done) ?></div><?php else: ?><?= $html ?><?php endif; ?>
    </div>
</div>
