<?php use App\Core\Auth;
/** @var array $accounts @var array $providers @var array $catalog @var array $fields @var array $common @var string $defaultDriver */
?>
<nav class="tabs nt-tabs" aria-label="بخش‌های پیامک">
    <a class="tabs__btn" href="/notifications">صف و یادآوری‌ها</a>
    <a class="tabs__btn" href="/sms">گزارش ارسال و سرویس‌دهنده</a>
    <a class="tabs__btn is-active" href="/sms/accounts">حساب‌ها و failover</a>
    <a class="tabs__btn" href="/integrations?tab=sms">تنظیمات پیامک</a>
</nav>
<section class="card">
    <div class="card__head"><h2>چگونه failover کار می‌کند</h2></div>
    <ul class="apply__missing apply__missing--one">
        <li>ترتیب: «حساب پیش‌فرض» (تنظیمات یکپارچه‌سازی) و بعد حساب‌های زیر به ترتیب اولویت (عدد کمتر = زودتر).</li>
        <li>فقط وقتی سرویس‌دهنده <strong>صراحتاً</strong> پیام را رد کند (کلید نادرست، اعتبار تمام، قالب رد شد) سراغ حساب بعدی می‌رویم.</li>
        <li>Timeout یا بی‌پاسخی = «نامشخص»؛ <strong>هرگز</strong> failover یا ارسال مجدد خودکار ندارد، چون ممکن است پیام رفته باشد.</li>
        <li>کد تأیید (OTP) حداکثر دو تلاش دارد و فقط به حساب‌هایی که «مجاز برای OTP» هستند می‌رود؛ بقیه‌ی پیام‌ها حداکثر سه تلاش.</li>
        <li>هر تلاش جدا در گزارش ثبت می‌شود و سرویس‌دهنده‌ی واقعی در پیام می‌ماند. همه‌ی درایورها با سرویس واقعی تست نشده‌اند.</li>
    </ul>
    <p class="hint">حساب پیش‌فرض فعلی: <strong><?= e($defaultDriver === 'off' ? 'غیرفعال' : $defaultDriver) ?></strong></p>
</section>
<?php
$catalogGroups = ['IR' => 'سرویس‌دهندگان ایرانی', 'intl' => 'سرویس‌دهندگان بین‌المللی', '—' => 'اتصال اختصاصی', 'dev' => 'ابزار توسعه'];
?>
<section class="card sms-provider-catalog">
    <div class="card__head">
        <div><h2>فهرست سرویس‌دهندگان پیامک</h2><p class="hint">وضعیت هر سرویس جداگانه مشخص شده است؛ ثبت در کاتالوگ به معنی آماده‌بودن اتصال واقعی نیست.</p></div>
        <span class="badge badge--muted"><?= fa(count($catalog ?? [])) ?> سرویس</span>
    </div>
    <?php foreach ($catalogGroups as $region => $groupLabel):
        $items = array_filter($catalog ?? [], static fn ($item) => ($item['region'] ?? '') === $region);
        if (!$items) { continue; }
    ?>
        <div class="sms-provider-catalog__group">
            <h3><?= e($groupLabel) ?> <small class="muted">(<?= fa((string) count($items)) ?>)</small></h3>
            <div class="gw-tiles">
                <?php foreach ($items as $code => $item): $ready = $item['status'] === 'implemented'; ?>
                    <article class="gw-tile sms-provider-tile">
                        <span class="gw-badge" aria-hidden="true"><?= e(mb_substr($item['label'], 0, 2)) ?></span>
                        <span class="sms-provider-tile__body">
                            <strong><?= e($item['label']) ?></strong>
                            <small><?= $ready ? 'درایور در سورس موجود است' : 'در صف توسعه؛ فعلاً غیرقابل ارسال' ?></small>
                            <small class="sms-provider-tile__caps"><?= $ready ? e(implode(' · ', array_map(static fn ($cap) => $cap === 'pattern' ? 'ارسال الگویی' : 'ارسال متن', $item['caps']))) : 'بدون قابلیت ارسال عملیاتی' ?></small>
                        </span>
                        <span class="badge badge--<?= $ready ? 'ok' : 'muted' ?>"><?= $ready ? 'پیاده‌سازی‌شده' : 'برنامه‌ریزی‌شده' ?></span>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endforeach; ?>
    <p class="hint">«پیاده‌سازی‌شده» یعنی کد درایور وجود دارد، نه اینکه اتصال آن با حساب واقعی شما تأیید شده باشد. پیش از استفاده عملیاتی، کلید معتبر و ارسال آزمایشی لازم است.</p>
</section>
<?php $hl = ['ok' => ['سالم', 'ok'], 'warn' => ['مشکوک (نرخ موفقیت پایین)', 'warn'], 'down' => ['قطع‌کننده فعال', 'bad'], 'idle' => ['بدون ارسال در ۲۴ ساعت', 'muted']]; ?>
<section class="card">
    <div class="card__head"><h2>سلامت سامانه‌ها (۲۴ ساعت اخیر)</h2></div>
    <?php if (!$health): ?><p class="empty">سامانه‌ای فعال نیست.</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>حساب</th><th>وضعیت</th><th>تلاش‌ها</th><th>نرخ پذیرش</th><th>میانگین پاسخ</th></tr></thead><tbody>
    <?php foreach ($health as $k => $h): $name = $k === 'default' ? 'حساب پیش‌فرض (' . $defaultDriver . ')' : '#' . $k; foreach ($accounts as $a) { if ((string) $a['id'] === (string) $k) { $name = $a['label']; } } ?>
        <tr><td><?= e($name) ?></td><td><span class="badge badge--<?= e($hl[$h['state']][1]) ?>"><?= e($hl[$h['state']][0]) ?></span></td><td><?= fa($h['stats']['total']) ?></td><td><?= $h['stats']['rate'] === null ? '—' : fa($h['stats']['rate']) . '٪' ?></td><td><?= $h['stats']['avg_ms'] === null ? '—' : fa($h['stats']['avg_ms']) . ' ms' ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
    <p class="hint">قطع‌کننده‌ی مدار: اگر <?= fa(\App\Services\SmsHealth::TRIP_AFTER) ?> تلاش آخر یک حساب همه ناموفق یا نامشخص باشد، تا <?= fa(\App\Services\SmsHealth::COOLDOWN_MIN) ?> دقیقه آن حساب آخرین انتخاب می‌شود (حذف نمی‌شود). آمار از تلاش‌های واقعی ثبت‌شده است؛ «پذیرش» یعنی سرویس‌دهنده پیام را قبول کرده، نه رسیدن به گوشی.</p>
</section>
<section class="card">
    <div class="card__head"><h2>حساب‌های پشتیبان</h2></div>
    <?php if (!$accounts): ?><p class="empty">حساب پشتیبانی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>اولویت</th><th>نام</th><th>سرویس‌دهنده</th><th>OTP</th><th>وضعیت</th><th>آخرین موفق / خطا</th><th>عملیات</th></tr></thead><tbody>
    <?php foreach ($accounts as $a): ?>
        <tr>
            <td><?= fa($a['priority']) ?></td><td><?= e($a['label']) ?></td><td><?= e($providers[$a['provider']] ?? $a['provider']) ?></td>
            <td><?= (int) $a['allow_otp'] === 1 ? 'مجاز' : '—' ?></td>
            <td><span class="badge badge--<?= (int) $a['is_active'] === 1 ? 'ok' : 'muted' ?>"><?= (int) $a['is_active'] === 1 ? 'فعال' : 'غیرفعال' ?></span></td>
            <td><?= $a['last_ok_at'] ? 'موفق: ' . jdate($a['last_ok_at'], true) : '' ?><?= $a['last_error'] ? '<small class="nt-err">' . e($a['last_error']) . '</small>' : '' ?></td>
            <td><div class="rbtns">
                <a class="btn btn--ghost btn--sm" href="/sms/accounts/<?= (int) $a['id'] ?>/edit">ویرایش</a>
                <form method="post" action="/sms/accounts/<?= (int) $a['id'] ?>/test" class="int-tests"><?= csrf_field() ?><input class="input input--ltr input--sm" name="mobile" placeholder="09121234567 یا +4915112345678" maxlength="18" required aria-label="شماره‌ی آزمایش"><button class="btn btn--secondary btn--sm" type="submit">ارسال آزمایشی</button></form>
                <form method="post" action="/sms/accounts/<?= (int) $a['id'] ?>/toggle"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= (int) $a['is_active'] === 1 ? 'غیرفعال' : 'فعال' ?></button></form>
                <form method="post" action="/sms/accounts/<?= (int) $a['id'] ?>/delete" data-confirm="این حساب حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form>
            </div></td>
        </tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
</section>
<?php $sel = isset($providers[$_GET['provider'] ?? '']) ? (string) $_GET['provider'] : (string) array_key_first($providers); ?>
<section class="card">
    <div class="card__head"><h2>افزودن حساب</h2></div>
    <form method="get" action="/sms/accounts#add" class="form" id="add">
        <div class="form-grid"><div class="field"><label for="ac_sel">سرویس‌دهنده</label>
            <select class="input" id="ac_sel" name="provider"><?php foreach ($providers as $c => $l): ?><option value="<?= e($c) ?>"<?= $sel === $c ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label>&nbsp;</label><button class="btn btn--secondary" type="submit">نمایش فیلدهای این سرویس‌دهنده</button></div></div>
    </form>
    <form method="post" action="/sms/accounts" class="form" novalidate data-guard>
        <?= csrf_field() ?>
        <input type="hidden" name="provider" value="<?= e($sel) ?>">
        <div class="form-grid">
            <div class="field"><label for="ac_label">نام حساب</label><input class="input" id="ac_label" name="label" maxlength="80" value="<?= e(old('label')) ?>" data-msg-required="نام حساب را وارد کنید." required></div>
            <div class="field"><label for="ac_pri">اولویت (۱ تا ۹۹۹)</label><input class="input input--ltr" id="ac_pri" name="priority" inputmode="numeric" value="<?= e(old('priority', '10')) ?>" data-digits></div>
            <div class="field"><label class="check"><input type="checkbox" name="allow_otp" value="1" checked> <span>مجاز برای کد تأیید (OTP)</span></label></div>
        </div>
        <p class="hint">کلیدها رمز‌شده ذخیره می‌شوند و دوباره نمایش داده نمی‌شوند. امکان تعریف چند حساب مستقل از یک سرویس‌دهنده، با اولویت و مجوز OTP جداگانه وجود دارد.</p>
        <div class="form-grid">
        <?php foreach (($fields[$sel] ?? []) + $common as $k => $meta): $lab = is_array($meta) ? $meta[0] : $meta; $sec = is_array($meta) && $meta[1]; ?>
            <div class="field"><label for="ac_<?= e($k) ?>"><?= e($lab) ?></label><input class="input input--ltr" id="ac_<?= e($k) ?>" name="<?= e($k) ?>"<?= $sec ? ' type="password" autocomplete="new-password"' : '' ?>></div>
        <?php endforeach; ?>
        </div>
        <button class="btn btn--primary" type="submit">افزودن حساب</button>
    </form>
</section>
