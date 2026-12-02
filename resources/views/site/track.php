<?php /** @var ?array $result @var ?string $error @var string $code @var string $mobile */
$steps = [['file-text', 'ثبت شد'], ['phone', 'پیگیری توسط کارشناس'], ['shield', 'واجد شرایط'], ['check', 'نتیجه']];
$labels = ['new' => 'ثبت شده؛ در صف بررسی', 'contacted' => 'کارشناس با شما تماس گرفته یا پیگیری کرده است', 'qualified' => 'واجد شرایط شناخته شدید؛ مرحلهٔ بعد در حال انجام است', 'converted' => 'درخواست شما به مشتریِ فعال تبدیل شد', 'rejected' => 'متأسفانه درخواست شما تأیید نشد'];
?>
<div class="container page page--narrow">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => [['خانه', '/'], ['پیگیری درخواست', null]]]); ?>
    <header class="page__head"><h1>پیگیری درخواست</h1><p>کد پیگیری که هنگام ثبت درخواست یا پیام دریافت کردید و شمارهٔ موبایل خود را وارد کنید.</p></header>
    <form class="card form track__form" method="post" action="/track" novalidate>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label for="t_code">کد پیگیری</label><input class="input input--ltr" id="t_code" name="code" inputmode="numeric" maxlength="12" required value="<?= e($code) ?>" placeholder="100012"></div>
            <div class="field"><label for="t_mobile">شماره موبایل</label><input class="input input--ltr" id="t_mobile" name="mobile" inputmode="numeric" maxlength="11" required value="<?= e($mobile) ?>" placeholder="09121234567"></div>
        </div>
        <?php \App\Core\View::partial('captcha', ['scope' => 'track']); ?>
        <button class="btn btn--primary" type="submit"><?= icon('search', 18) ?>پیگیری</button>
    </form>
    <?php if ($error): ?><div class="notice notice--error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($result): $rej = $result['status'] === 'rejected'; ?>
    <section class="card track__result" aria-live="polite">
        <header><h2>کد <?= fa((string) $result['code']) ?></h2><span class="tag"><?= e(jdate($result['created_at'])) ?></span></header>
        <ol class="track__steps">
            <?php foreach ($steps as $i => [$ic, $t]): $done = $i <= $result['step']; $bad = $rej && $i === 3; ?>
            <li class="track__step<?= $done ? ' is-done' : '' ?><?= $bad ? ' is-bad' : '' ?>"><span class="track__dot"><?= icon($bad ? 'alert' : $ic, 18) ?></span><strong><?= e($bad ? 'تأیید نشد' : $t) ?></strong></li>
            <?php endforeach; ?>
        </ol>
        <p class="track__status"><?= e($labels[$result['status']] ?? '—') ?></p>
    </section>
    <?php endif; ?>
    <p class="hint">کدی ندارید؟ <a href="/#apply">ثبت درخواست اعتبار</a> یا <a href="/contact-us">تماس با ما</a>.</p>
</div>
