<?php use App\Core\Auth;
$base = '/notifications';
$fields = [
    ['key' => 'q', 'label' => 'جست‌وجو (مشتری، شماره، متن)', 'type' => 'text'],
    ['key' => 'status', 'label' => 'وضعیت', 'type' => 'select', 'options' => \App\Services\NotificationService::STATUS_LABELS],
    ['key' => 'template', 'label' => 'نوع پیام', 'type' => 'select', 'options' => $templates, 'adv' => true],
    ['key' => 'from', 'label' => 'از تاریخ', 'type' => 'date', 'adv' => true],
    ['key' => 'to', 'label' => 'تا تاریخ', 'type' => 'date', 'adv' => true],
];
$badge = ['queued' => 'warn', 'sent' => 'ok', 'failed' => 'bad'];
?>
<?php
$qs = static function (array $over) { return '/notifications?' . http_build_query(array_filter(array_merge($_GET, $over, ['page' => null]), static fn ($v) => $v !== null && $v !== '')); };
$stLabel = ['queued' => ['در انتظار', 'warn'], 'sent' => ['ارسال شده', 'ok'], 'failed' => ['ناموفق', 'bad']];
?>
<nav class="tabs nt-tabs" aria-label="بخش‌های پیامک">
    <a class="tabs__btn is-active" href="/notifications">گزارش پیامک‌ها</a>
    <?php if (Auth::can('sms.manage')): ?><a class="tabs__btn" href="/sms">گزارش ارسال و سرویس‌دهنده</a><?php endif; ?>
    <?php if (Auth::can('sms.manage')): ?><a class="tabs__btn" href="/notifications/email">ایمیل</a><?php endif; ?>
    <?php if (Auth::can('sms.manage')): ?><a class="tabs__btn" href="/sms-templates">قالب‌های پیامک</a><?php endif; ?>
    <?php if (Auth::can('integrations.manage')): ?><a class="tabs__btn" href="/integrations">تنظیمات پیامک و درگاه</a><?php endif; ?>
</nav>
<section class="card nt-day">
    <div class="nt-day__row">
        <a class="btn btn--secondary btn--sm" href="<?= e($qs(['from' => $nav['prev'], 'to' => $nav['prev']])) ?>"><?= icon('arrow-right', 16) ?><span>روز قبل</span></a>
        <strong class="nt-day__date"><?= $nav['single'] ? fa($nav['today']) : 'همه‌ی روزها' ?></strong>
        <a class="btn btn--secondary btn--sm" href="<?= e($qs(['from' => $nav['next'], 'to' => $nav['next']])) ?>"><span>روز بعد</span><?= icon('arrow-left', 16) ?></a>
    </div>
    <div class="nt-day__row">
        <a class="btn btn--ghost btn--sm" href="<?= e($qs(['from' => $nav['today'], 'to' => $nav['today']])) ?>">فقط امروز</a>
        <?php if ($nav['single'] || ($_GET['from'] ?? '') !== '' || ($_GET['to'] ?? '') !== ''): ?><a class="btn btn--ghost btn--sm" href="<?= e($qs(['from' => null, 'to' => null])) ?>">همه‌ی روزها</a><?php endif; ?>
    </div>
    <div class="nt-chips" aria-label="فیلتر وضعیت">
        <?php foreach ($stLabel as $k => [$l, $tone]): ?>
            <a class="chip-filter chip-filter--<?= $tone ?><?= ($_GET['status'] ?? '') === $k ? ' is-on' : '' ?>" href="<?= e($qs(['status' => ($_GET['status'] ?? '') === $k ? null : $k])) ?>"><span class="chip-filter__n"><?= fa($counts[$k] ?? 0) ?></span><?= e($l) ?></a>
        <?php endforeach; ?>
    </div>
</section>
<section class="card">
    <div class="card__head">
        <h2>پیامک‌ها و یادآوری اقساط</h2>
        <?php if (Auth::can('installments.collect')): ?>
        <form method="post" action="/notifications/run" data-confirm="یادآوری‌های جدید ساخته و صف پیامک ارسال شود؟"><?= csrf_field() ?><button class="btn btn--primary btn--sm" type="submit"><?= icon('zap', 16) ?><span>تولید یادآوری و ارسال</span></button></form>
        <?php endif; ?>
    </div>
    <?php if (!$driverOn): ?>
        <div class="notice notice--warning nt-warn">درایور پیامک فعال نیست؛ پیام‌ها فقط در صف می‌مانند. مقدار <bdi class="ltr">SMS_DRIVER</bdi> را در <bdi class="ltr">.env</bdi> روی <bdi class="ltr">log</bdi> یا <bdi class="ltr">kavenegar</bdi> بگذارید.</div>
    <?php endif; ?>
    <?php \App\Core\View::partial('filter-bar', ['lf' => $lf, 'action' => $base, 'fields' => $fields, 'csv' => true]); ?>
    <p class="result-bar"><?= fa($pg['total']) ?> پیام · در صف: <?= fa($queued) ?></p>
    <?php if (!$rows): ?>
        <p class="empty">پیامی ثبت نشده است.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table table--stack">
            <thead><tr><th><?= $lf->sortLink($base, 'created', 'شماره') ?></th><th><?= $lf->sortLink($base, 'customer', 'مشتری') ?></th><th>گیرنده</th><th>نوع</th><th>متن</th><th>وضعیت</th><th>تاریخ</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td>#<?= fa($r['id']) ?></td>
                    <td><?php if ($r['customer_id']): ?><a href="/customers/<?= (int) $r['customer_id'] ?>"><?= e($r['full_name']) ?></a><?php else: ?>—<?php endif; ?></td>
                    <td class="ltr"><?= fa($r['recipient']) ?></td>
                    <td><?= e($templates[$r['template']] ?? $r['template']) ?></td>
                    <td class="nt-body"><?= e($r['body']) ?><?php if ($r['last_error']): ?><small class="nt-err"><?= e($r['last_error']) ?></small><?php endif; ?></td>
                    <td><span class="badge badge--<?= e($badge[$r['status']] ?? 'muted') ?>"><?= e(\App\Services\NotificationService::STATUS_LABELS[$r['status']] ?? $r['status']) ?></span></td>
                    <td><?= jdate($r['created_at'], true) ?></td>
                    <td><div class="rbtns"><?php if (Auth::can('installments.collect')): ?>
                        <?php if ($r['status'] === 'failed'): ?><form method="post" action="/notifications/<?= (int) $r['id'] ?>/retry"><?= csrf_field() ?><button class="rbtn rbtn--warn" type="submit" title="تلاش مجدد" aria-label="تلاش مجدد"><?= icon('zap', 16) ?></button></form><?php endif; ?>
                        <form method="post" action="/notifications/<?= (int) $r['id'] ?>/resend" data-confirm="این پیام دوباره ارسال شود؟"><?= csrf_field() ?><button class="rbtn rbtn--ok" type="submit" title="ارسال مجدد" aria-label="ارسال مجدد"><?= icon('refresh', 16) ?></button></form>
                    <?php endif; ?></div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
