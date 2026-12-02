<?php use App\Core\Auth;
use App\Services\SmsManager;
/** @var bool $hookSet @var string $hookBase @var array $hooks @var array $rows @var array $pg @var object $lf @var array $health @var string $active @var bool $activeOn @var array $providers @var string $otpPattern */
$base = '/sms';
$fields = [
    ['key' => 'q', 'label' => 'جست‌وجو (شماره، شناسه، خطا)', 'type' => 'text'],
    ['key' => 'status', 'label' => 'وضعیت', 'type' => 'select', 'options' => SmsManager::STATUS],
    ['key' => 'type', 'label' => 'نوع', 'type' => 'select', 'options' => SmsManager::TYPES, 'adv' => true],
    ['key' => 'provider', 'label' => 'سرویس‌دهنده', 'type' => 'select', 'options' => array_map(static fn ($p) => $p['label'], array_filter($providers, static fn ($p) => $p['class'] !== null)), 'adv' => true],
    ['key' => 'from', 'label' => 'از تاریخ', 'type' => 'date', 'adv' => true],
    ['key' => 'to', 'label' => 'تا تاریخ', 'type' => 'date', 'adv' => true],
];
$tone = ['queued' => 'muted', 'submitted' => 'warn', 'accepted' => 'ok', 'delivered' => 'ok', 'failed' => 'bad', 'rejected' => 'bad', 'unknown' => 'warn'];
$capLabel = ['send' => 'ارسال متنی', 'pattern' => 'پترن/OTP'];
?>
<nav class="tabs nt-tabs" aria-label="بخش‌های پیامک">
    <a class="tabs__btn" href="/notifications">صف و یادآوری‌ها</a>
    <a class="tabs__btn is-active" href="/sms">گزارش ارسال و سرویس‌دهنده</a>
    <a class="tabs__btn" href="/sms/optouts">انصراف از تبلیغات</a>
    <?php if (Auth::can('integrations.manage')): ?><a class="tabs__btn" href="/sms/accounts">حساب‌ها و failover</a><?php endif; ?>
    <?php if (Auth::can('sms.manage')): ?><a class="tabs__btn" href="/sms-templates">قالب‌های پیامک</a><?php endif; ?>
    <?php if (Auth::can('integrations.manage')): ?><a class="tabs__btn" href="/integrations?tab=sms">تنظیمات پیامک</a><?php endif; ?>
</nav>
<section class="card">
    <div class="card__head"><h2>وضعیت سرویس (۲۴ ساعت اخیر)</h2></div>
    <?php if (!$activeOn): ?><div class="notice notice--warning">سرویس‌دهنده‌ی پیامک فعال نیست. از «تنظیمات پیامک» یکی را انتخاب و کلیدها را وارد کنید.</div><?php endif; ?>
    <dl class="profile-box">
        <dt>سرویس‌دهنده‌ی فعال</dt><dd><?= e($providers[$active]['label'] ?? $active) ?></dd>
        <dt>پترن کد تأیید</dt><dd><?= $otpPattern !== '' ? '<bdi class="ltr">' . e($otpPattern) . '</bdi>' : 'تنظیم نشده (متن آزاد)' ?></dd>
        <dt>پیام‌ها</dt><dd><?= fa($health['total']) ?><?php if ($health['rate'] !== null): ?> · نرخ پذیرش <?= fa($health['rate']) ?>٪<?php endif; ?></dd>
        <dt>میانگین پاسخ</dt><dd><?= $health['avg_ms'] > 0 ? fa($health['avg_ms']) . ' میلی‌ثانیه' : '—' ?></dd>
        <?php if ($health['last_error']): ?><dt>آخرین خطا</dt><dd><?= e((string) $health['last_error']['error_text']) ?> <small>(<?= jdate($health['last_error']['created_at'], true) ?>)</small></dd><?php endif; ?>
    </dl>
    <div class="nt-chips">
        <?php foreach (SmsManager::STATUS as $k => $l): if (($health['by'][$k] ?? 0) === 0) { continue; } ?>
            <span class="chip-filter chip-filter--<?= e($tone[$k] ?? 'muted') ?>"><span class="chip-filter__n"><?= fa($health['by'][$k]) ?></span><?= e($l) ?></span>
        <?php endforeach; ?>
    </div>
    <p class="hint">«پذیرفته‌شده» یعنی سرویس‌دهنده پیام را قبول کرده؛ «تحویل‌شده» فقط با گزارش تحویل واقعی ثبت می‌شود (در فاز بعد با وب‌هوک). «نامشخص» (مثل Timeout) هرگز خودکار دوباره ارسال نمی‌شود تا پیام تکراری نرود.</p>
</section>
<section class="card">
    <div class="card__head"><h2>گزارش ارسال</h2></div>
    <?php \App\Core\View::partial('filter-bar', ['lf' => $lf, 'action' => $base, 'fields' => $fields, 'csv' => true]); ?>
    <p class="result-bar"><?= fa($pg['total']) ?> پیام</p>
    <?php if (!$rows): ?>
        <p class="empty">پیامی ثبت نشده است. بعد از «ارسال آزمایشی» یا ورود با کد، اینجا دیده می‌شود.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table table--stack">
            <thead><tr><th><?= $lf->sortLink($base, 'created', 'شماره') ?></th><th>گیرنده</th><th>نوع</th><th>متن</th><th>سرویس‌دهنده</th><th><?= $lf->sortLink($base, 'status', 'وضعیت') ?></th><th>تاریخ</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><a href="/sms/<?= (int) $r['id'] ?>">#<?= fa($r['id']) ?></a></td>
                    <td class="ltr"><?= fa($r['recipient']) ?></td>
                    <td><?= e(SmsManager::TYPES[$r['msg_type']] ?? $r['msg_type']) ?></td>
                    <td class="nt-body"><?= e($r['body']) ?><?php if ($r['error_text']): ?><small class="nt-err"><?= e($r['error_text']) ?></small><?php endif; ?></td>
                    <td><?= e($providers[$r['provider']]['label'] ?? ($r['provider'] ?: '—')) ?></td>
                    <td><span class="badge badge--<?= e($tone[$r['status']] ?? 'muted') ?>"><?= e(SmsManager::STATUS[$r['status']] ?? $r['status']) ?></span></td>
                    <td><?= jdate($r['created_at'], true) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
<section class="card">
    <div class="card__head"><h2>گزارش تحویل (وب‌هوک)</h2>
        <form method="post" action="/sms/webhook-token" data-confirm="توکن جدید ساخته شود؟ آدرس قبلی از کار می‌افتد."><?= csrf_field() ?><button class="btn btn--primary btn--sm" type="submit"><?= icon('refresh', 16) ?><span><?= $hookSet ? 'تعویض توکن' : 'ساخت آدرس وب‌هوک' ?></span></button></form></div>
    <p class="hint">آدرس <bdi class="ltr"><?= e($hookBase) ?>/sms/webhook/kavenegar?t=…</bdi> را در پنل سرویس‌دهنده به‌عنوان آدرس گزارش تحویل (Callback) بگذارید. برای سرویس‌دهنده‌ی دیگر به‌جای <bdi class="ltr">kavenegar</bdi> بنویسید <bdi class="ltr">generic</bdi> با پارامترهای <bdi class="ltr">message_id</bdi> و <bdi class="ltr">status</bdi> (delivered / failed). فعلاً فقط کاوه‌نگار و عمومی پیاده شده؛ هر دو با وب‌هوک واقعی آزمایش نشده‌اند. توکن فقط هنگام ساخت نمایش داده می‌شود. <?= $hookSet ? 'توکن فعال است.' : 'هنوز توکنی ساخته نشده است.' ?></p>
    <?php if ($hooks): ?>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>سرویس‌دهنده</th><th>شناسه‌ی پیام</th><th>وضعیت خام</th><th>وضعیت داخلی</th><th>نتیجه</th><th>تاریخ</th></tr></thead><tbody>
    <?php foreach ($hooks as $h): ?><tr><td><?= e($h['provider']) ?></td><td class="ltr"><?= e((string) $h['provider_msg_id']) ?></td><td class="ltr"><?= e((string) $h['raw_status']) ?></td><td><?= e(SmsManager::STATUS[$h['mapped_status']] ?? '—') ?></td><td><?= e($h['result']) ?></td><td><?= jdate($h['created_at'], true) ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
    <?php else: ?><p class="empty">هنوز گزارشی دریافت نشده است.</p><?php endif; ?>
</section>
<section class="card">
    <div class="card__head"><h2>ماتریس توانایی سرویس‌دهنده‌ها</h2></div>
    <p class="hint">همه‌ی درایورها طبق مستندات عمومی نوشته شده‌اند و <strong>با سرویس واقعی تست نشده‌اند</strong>؛ ردیف «برنامه‌ریزی‌شده» هنوز درایور ندارد.</p>
    <div class="table-wrap"><table class="table table--stack">
        <thead><tr><th>سرویس‌دهنده</th><th>منطقه</th><th>وضعیت</th><th>توانایی‌ها</th></tr></thead>
        <tbody>
        <?php foreach ($providers as $code => $p): ?>
            <tr>
                <td><?= e($p['label']) ?><?= $code === $active ? ' <span class="badge badge--ok">فعال</span>' : '' ?></td>
                <td><?= e($p['region']) ?></td>
                <td><?= $p['status'] === 'implemented' ? 'درایور آماده (تست‌نشده با سرویس واقعی)' : 'برنامه‌ریزی‌شده' ?></td>
                <td><?= $p['caps'] ? e(implode('، ', array_map(static fn ($c) => $capLabel[$c] ?? $c, $p['caps']))) : '—' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
