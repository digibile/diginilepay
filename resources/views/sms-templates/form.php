<?php /** @var array $rows @var array $cats @var array $visible @var array $filters @var array $providers @var array $pvars @var string $sel @var array $sample @var bool $smsOn */
$cur = $rows[$sel];
$qs = static fn (array $o) => '/sms-templates?' . http_build_query(array_filter(array_merge($GLOBALS['__tplf'] ?? [], $o), static fn ($x) => $x !== ''));
$GLOBALS['__tplf'] = $filters;
?>
<div class="tpl-layout">
    <aside class="card tpl-list" aria-label="فهرست قالب‌ها">
        <a class="btn btn--primary btn--sm" href="/sms-templates?new=1" data-keep-label>+ قالب جدید</a>
        <form class="tpl-filter" method="get" action="/sms-templates" data-keep-label>
            <input class="input" type="search" name="q" placeholder="جستجوی نام یا متن…" aria-label="جستجوی قالب" value="<?= e($filters['q']) ?>">
            <select class="input" name="scope" aria-label="نوع قالب">
                <?php foreach (['' => 'همه‌ی قالب‌ها', 'system' => 'سیستمی', 'edited' => 'ویرایش‌شده', 'mine' => 'ساخته‌ی من'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['scope'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
            <select class="input" name="provider" aria-label="سامانه‌ی پیامک">
                <option value="">همه‌ی سامانه‌ها</option>
                <?php foreach ($providers as $c => $l): ?><option value="<?= e($c) ?>"<?= $filters['provider'] === $c ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
            </select>
            <button class="btn btn--secondary btn--sm" type="submit" data-keep-label>اعمال فیلتر</button>
            <?php if ($filters['q'] !== '' || $filters['scope'] !== '' || $filters['provider'] !== ''): ?><a class="btn btn--ghost btn--sm" href="/sms-templates" data-keep-label>پاک‌کردن</a><?php endif; ?>
        </form>
        <?php $shown = 0; foreach ($cats as $cat => $codes): $codes = array_values(array_filter($codes, static fn ($c) => isset($visible[$c]))); if (!$codes) { continue; } ?>
        <div class="tpl-cat" data-tpl-cat>
            <h3 class="tpl-cat__t"><?= e($cat) ?></h3>
            <?php foreach ($codes as $code): $shown++; ?>
            <a class="tpl-item<?= $code === $sel ? ' is-active' : '' ?>" href="/sms-templates?code=<?= e($code) ?>" data-tpl-item><span><?= e($rows[$code]['label']) ?><?php if (!empty($rows[$code]['provider'])): ?> <small class="muted">· <?= e($providers[$rows[$code]['provider']] ?? $rows[$code]['provider']) ?></small><?php endif; ?></span><?= $rows[$code]['mine'] ? badge('من', 'info') : ($rows[$code]['custom'] ? badge('ویرایش‌شده', 'info') : badge('پیش‌فرض', 'muted')) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endforeach; ?>
        <?php if ($shown === 0): ?><p class="empty">قالبی با این فیلتر پیدا نشد.</p><?php endif; ?>
    </aside>
    <?php if (!empty($_GET['new'])): ?>
    <section class="card tpl-detail">
        <div class="card__head"><h2>قالب پیامک جدید</h2></div>
        <form class="form" method="post" action="/sms-templates/new" data-tpl-detail data-sample='<?= e(json_encode($sample, JSON_UNESCAPED_UNICODE)) ?>'><?= csrf_field() ?>
            <?php $v = ['title' => old('title'), 'provider' => old('provider') ?: (string) ($_GET['provider'] ?? ''), 'pattern' => old('pattern_code'), 'body' => old('body'), 'map' => []]; include __DIR__ . '/_custom.php'; ?>
            <p class="tpl__preview"><small class="muted">پیش‌نمایش با داده‌ی نمونه</small><span data-tpl-preview></span></p>
            <button class="btn btn--primary btn--sm" type="submit">ساخت قالب</button> <a class="btn btn--ghost btn--sm" href="/sms-templates" data-keep-label>انصراف</a>
        </form>
    </section>
    <section class="card tpl-myvars" id="tpl-newvar">
        <div class="card__head"><h2>متغیرهای دلخواه من</h2></div>
        <p class="hint">متغیری با مقدار ثابت بسازید (مثلاً <code>{site}</code> = آدرس سایت). بعد از ساخت، به‌صورت دکمه در فهرست متغیرهای قالب ظاهر می‌شود و هنگام ارسال با مقدارش جایگزین می‌شود. مقدار متغیرِ پویا (مثل مبلغ هر مشتری) فقط از متغیرهای سیستمی می‌آید.</p>
        <?php if (!empty($customVars)): ?><ul class="tpl-myvars__list"><?php foreach ($customVars as $cv): ?>
            <li><span><strong><?= e($cv['label']) ?></strong> <code>{<?= e($cv['var_key']) ?>}</code> = <?= e($cv['value']) ?></span>
                <form method="post" action="/sms-templates/variables/<?= (int) $cv['id'] ?>/delete" data-confirm="این متغیر حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit" data-keep-label>حذف</button></form></li>
        <?php endforeach; ?></ul><?php endif; ?>
        <form class="form" method="post" action="/sms-templates/variables" novalidate>
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field"><label for="mv_label">عنوان فارسی</label><input class="input" id="mv_label" name="var_label" maxlength="40" required placeholder="آدرس سایت"></div>
                <div class="field"><label for="mv_key">نام انگلیسی</label><input class="input input--ltr" id="mv_key" name="var_key" maxlength="20" required placeholder="site" pattern="[a-z][a-z0-9_]{1,19}"></div>
                <div class="field"><label for="mv_val">مقدار ثابت</label><input class="input" id="mv_val" name="var_value" maxlength="120" required placeholder="https://example.ir"></div>
            </div>
            <button class="btn btn--secondary btn--sm" type="submit" data-keep-label>افزودن متغیر</button>
        </form>
    </section>
    <?php else: ?>
    <section class="card tpl-detail" data-tpl-detail data-sample='<?= e(json_encode($sample, JSON_UNESCAPED_UNICODE)) ?>'>
        <div class="card__head"><h2><?= e($cur['label']) ?></h2><?= $cur['custom'] ? badge('سفارشی', 'info') : badge('پیش‌فرض', 'muted') ?></div>
        <form class="form" method="post" action="/sms-templates"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($sel) ?>">
            <?php if (!empty($cur['mine'])): $v = ['title' => $cur['label'], 'provider' => $cur['provider'], 'pattern' => $cur['pattern'] ?? '', 'body' => $cur['body'], 'map' => $cur['map'] ?? []]; include __DIR__ . '/_custom.php'; else: ?>
            <div class="field"><label for="tpl_body">متن پیامک</label><textarea class="input" id="tpl_body" name="body" rows="4" maxlength="300" required data-tpl-body><?= e($cur['body']) ?></textarea>
                <small class="hint" data-tpl-count>—</small></div>
<p class="tpl__ph">جاینگهدار (کلیک = درج در متن): <?php foreach ($cur['ph'] as $ph): ?><button class="tpl-chip" type="button" data-tpl-ph="{<?= e($ph) ?>}" data-keep-label>{<?= e($ph) ?>}</button> <?php endforeach; ?></p>
            <?php \App\Core\View::partial('ai-assist', ['target' => '#tpl_body', 'purpose' => 'sms_template', 'placeholders' => $cur['ph'], 'label' => 'قالب پیامک: ' . $cur['label'], 'max' => 200]); endif; ?>
            <p class="tpl__preview"><small class="muted">پیش‌نمایش با داده‌ی نمونه</small><span data-tpl-preview><?= e($cur['preview']) ?></span></p>
            <div class="tpl__actions"><button class="btn btn--primary btn--sm" type="submit">ذخیره</button>
                <?php if ($cur['custom']): ?><button class="btn btn--ghost btn--sm" type="submit" name="reset" value="1" formnovalidate><?= !empty($cur['mine']) ? 'حذف قالب' : 'بازگشت به پیش‌فرض' ?></button><?php endif; ?></div>
        </form>
        <form class="form tpl-test" method="post" action="/sms-templates/test"><?= csrf_field() ?><input type="hidden" name="code" value="<?= e($sel) ?>">
            <div class="field"><label for="tpl_mobile">ارسال آزمایشی (متن ذخیره‌شده)</label>
                <div class="tpl-test__row"><input class="input input--ltr" id="tpl_mobile" name="mobile" inputmode="numeric" maxlength="11" placeholder="09121234567"><button class="btn btn--secondary btn--sm" type="submit" data-keep-label<?= $smsOn ? '' : ' disabled' ?>>ارسال آزمایشی</button></div>
                <?php if (!$smsOn): ?><small class="hint">سرویس پیامک فعال نیست.</small><?php endif; ?></div>
        </form>
    </section>
<?php endif; ?>
</div>
<section class="card tpl-otp" id="otp">
    <div class="card__head"><h2>پترن‌های کد تأیید (ورود، بازیابی رمز، ثبت‌نام)</h2></div>
    <p class="hint">کد تأیید در بیشتر سامانه‌های پیامک ایران فقط با «پترن/الگوی تأییدشده» ارسال می‌شود. کد پترن هر کاربرد را از پنل سامانه‌ی پیامک بردارید و اینجا بنویسید؛ خالی = پترن عمومی؛ اگر آن هم خالی باشد متن آزاد فرستاده می‌شود (ممکن است سرویس‌دهنده رد کند). کد ۶ رقمی در متغیری که نامش را پایین می‌نویسید فرستاده می‌شود.</p>
    <form class="form" method="post" action="/sms-templates/otp" novalidate>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label for="otp_login">پترن کد ورود</label><input class="input input--ltr" id="otp_login" name="sms_otp_template_login" maxlength="60" value="<?= e($otp['sms_otp_template_login']) ?>"></div>
            <div class="field"><label for="otp_reset">پترن کد بازیابی رمز</label><input class="input input--ltr" id="otp_reset" name="sms_otp_template_reset" maxlength="60" value="<?= e($otp['sms_otp_template_reset']) ?>"></div>
            <div class="field"><label for="otp_reg">پترن کد ثبت‌نام / ورود مشتری</label><input class="input input--ltr" id="otp_reg" name="sms_otp_template_register" maxlength="60" value="<?= e($otp['sms_otp_template_register']) ?>"></div>
            <div class="field"><label for="otp_gen">پترن عمومی (جایگزین موارد خالی)</label><input class="input input--ltr" id="otp_gen" name="sms_otp_template" maxlength="60" value="<?= e($otp['sms_otp_template']) ?>"></div>
            <div class="field"><label for="otp_var">نام متغیر کد در پترن</label><input class="input input--ltr" id="otp_var" name="sms_otp_var" maxlength="30" value="<?= e($otp['sms_otp_var']) ?>"><small class="hint">کاوه‌نگار همیشه token است؛ ملی‌پیامک/پیامیتو فقط ترتیب مهم است.</small></div>
        </div>
        <button class="btn btn--primary btn--sm" type="submit" data-keep-label>ذخیره‌ی پترن‌ها</button>
    </form>
</section>
