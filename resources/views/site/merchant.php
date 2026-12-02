<div class="container page">
    <?php \App\Core\View::partial('site-breadcrumb', ['crumbs' => [['خانه', '/'], ['ثبت پذیرنده', null]]]); ?>
    <header class="page__head"><h1>فروشگاه خود را به شبکه بپیوندید</h1><p>مشتریان شما می‌توانند خرید را در اقساط ماهانه انجام دهند و تسویه با شما طبق قرارداد انجام می‌شود.</p></header>
    <div class="apply">
        <div class="apply__intro">
            <ol class="steps steps--col"><?php foreach ([['file-text', 'ثبت فرم', 'اطلاعات کسب‌وکار و تماس را وارد کنید.'], ['phone', 'تماس کارشناس', 'کارشناسان برای هماهنگی با شما تماس می‌گیرند.'], ['store', 'شروع همکاری', 'پس از عقد قرارداد، فروشگاه و کالاهای شما در سایت نمایش داده می‌شود.']] as $i => [$ic, $t, $d]): ?>
                <li class="step"><span class="step__num"><?= fa((string) ($i + 1)) ?></span><span class="step__icon"><?= icon($ic, 20) ?></span><h3><?= e($t) ?></h3><p><?= e($d) ?></p></li><?php endforeach; ?></ol>
        </div>
        <form class="card form apply__form" method="post" action="/merchant-register">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field"><label for="m_biz">نام کسب‌وکار</label><input class="input" id="m_biz" name="business_name" maxlength="150" required value="<?= e(old('business_name')) ?>"></div>
                <div class="field"><label for="m_name">نام و نام خانوادگی رابط</label><input class="input" id="m_name" name="contact_name" maxlength="150" required value="<?= e(old('contact_name')) ?>"></div>
                <div class="field"><label for="m_mobile">موبایل</label><input class="input input--ltr" id="m_mobile" name="mobile" inputmode="numeric" maxlength="11" required placeholder="09121234567" value="<?= e(old('mobile')) ?>"></div>
                <div class="field"><label for="m_city">شهر</label><input class="input" id="m_city" name="city" maxlength="60" value="<?= e(old('city')) ?>"></div>
                <div class="field"><label for="m_kind">نوع کسب‌وکار</label><select class="input" id="m_kind" name="kind"><?php foreach (['online' => 'فروشگاه آنلاین', 'instore' => 'فروشگاه حضوری', 'both' => 'هر دو'] as $k => $l): ?><option value="<?= $k ?>"<?= old('kind', 'online') === $k ? ' selected' : '' ?>><?= $l ?></option><?php endforeach; ?></select></div>
                <div class="field"><label for="m_web">وب‌سایت <small>(اختیاری)</small></label><input class="input input--ltr" id="m_web" name="website" maxlength="190" value="<?= e(old('website')) ?>"></div>
                <div class="field field--wide"><label for="m_msg">توضیحات <small>(اختیاری)</small></label><textarea class="input" id="m_msg" name="message" rows="3" maxlength="500"><?= e(old('message')) ?></textarea></div>
            </div>
            <div class="hp" aria-hidden="true"><label for="m_hp">وب‌سایت دوم</label><input id="m_hp" name="website_hp" tabindex="-1" autocomplete="off"></div>
            <?php \App\Core\View::partial('captcha', ['scope' => 'merchant']); ?>
            <button class="btn btn--primary btn--lg" type="submit">ثبت درخواست همکاری</button>
        </form>
    </div>
</div>
