<?php /** @var array $u @var bool $hasPortal */ ?>
<section class="login-card">
    <div class="login-card__brand">
        <?= icon('user', 44) ?>
        <h1>سلام <?= e($u['full_name']) ?></h1>
        <p><?= e($u['role_name']) ?> · <?= e($u['company_name']) ?></p>
    </div>
    <div class="form">
        <a class="btn btn--primary btn--block" href="/manage/login"><?= icon('lock', 18) ?><span>ورود به پنل مدیریت</span></a>
        <?php if ($hasPortal): ?><a class="btn btn--secondary btn--block" href="/portal"><span>حساب مشتری من</span></a><?php endif; ?>
        <form method="post" action="/logout"><?= csrf_field() ?><button class="btn btn--ghost btn--block" type="submit">خروج</button></form>
    </div>
</section>
