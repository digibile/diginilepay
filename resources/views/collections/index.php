<?php use App\Core\Auth; use App\Services\CollectionCaseService as Cases;
/** @var list<array> $rows @var array $pg @var string $status @var string $stage @var bool $mine @var array $kpi @var string $today */
$qs = static fn (array $o): string => http_build_query(array_filter(['status' => $o['status'] ?? null, 'stage' => $o['stage'] ?? null, 'mine' => !empty($o['mine']) ? '1' : null]));
?>
<section class="stat-grid">
    <?= stat_card(['label' => 'پرونده‌ی باز', 'value' => num($kpi['open']), 'icon' => 'clipboard', 'tone' => 'c1', 'href' => '/collections', 'perm' => 'collections.view']) ?>
    <?= stat_card(['label' => 'بدون کارشناس', 'value' => num($kpi['unassigned']), 'icon' => 'user', 'tone' => 'c3', 'sub' => 'نیازمند تخصیص']) ?>
    <?= stat_card(['label' => 'اقدام امروز/عقب‌افتاده', 'value' => num($kpi['today']), 'icon' => 'calendar', 'tone' => 'c6']) ?>
    <?= stat_card(['label' => 'قول پرداخت شکسته', 'value' => num($kpi['broken']), 'icon' => 'alert', 'tone' => 'c4']) ?>
</section>
<section class="card">
    <div class="card__head"><h2>میز وصول</h2>
        <?php if (Auth::can('collections.manage')): ?>
        <form method="post" action="/collections/generate" data-confirm="برای همه مشتریان دارای قسط معوق (بدون پرونده‌ی باز) پرونده ساخته شود؟"><?= csrf_field() ?>
            <button class="btn btn--primary btn--sm" type="submit"><?= icon('clipboard', 16) ?><span>ساخت پرونده از معوقات</span></button></form>
        <?php endif; ?>
    </div>
    <div class="tabs">
        <?php foreach (['open' => 'باز', 'closed' => 'بسته‌شده'] as $k => $l): ?><a class="tabs__link<?= $status === $k ? ' is-active' : '' ?>" href="/collections?<?= e($qs(['status' => $k, 'stage' => $stage, 'mine' => $mine])) ?>"><?= e($l) ?></a><?php endforeach; ?>
        <span class="tabs__sep"></span>
        <a class="tabs__link<?= $stage === '' ? ' is-active' : '' ?>" href="/collections?<?= e($qs(['status' => $status, 'mine' => $mine])) ?>">همه مراحل</a>
        <?php foreach (Cases::STAGES as $k => $l): ?><a class="tabs__link<?= $stage === $k ? ' is-active' : '' ?>" href="/collections?<?= e($qs(['status' => $status, 'stage' => $k, 'mine' => $mine])) ?>"><?= e($l) ?></a><?php endforeach; ?>
        <a class="tabs__link<?= $mine ? ' is-active' : '' ?>" href="/collections?<?= e($qs(['status' => $status, 'stage' => $stage, 'mine' => !$mine])) ?>">پرونده‌های من</a>
    </div>
    <?php if (!$rows): ?><p class="empty">پرونده‌ای وجود ندارد. با «ساخت پرونده از معوقات» شروع کنید.</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack">
        <thead><tr><th>مشتری</th><th>مبلغ معوق</th><th>تأخیر</th><th>مرحله</th><th>کارشناس</th><th>اقدام بعدی</th><th>قول پرداخت</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $late = $r['oldest_due'] ? Cases::daysLate($r['oldest_due'], $today) : 0; $due = $r['next_action_date'] && $r['next_action_date'] <= $today; ?>
            <tr>
                <td data-label="مشتری"><a href="/customers/<?= (int) $r['customer_id'] ?>"><?= e($r['full_name']) ?></a><small class="muted"><bdi><?= e($r['mobile']) ?></bdi></small></td>
                <td data-label="مبلغ معوق"><span class="neg"><?= money((int) $r['overdue_amount']) ?></span></td>
                <td data-label="تأخیر"><?= $late > 0 ? badge(fa((string) $late) . ' روز', $late > 60 ? 'bad' : ($late > 30 ? 'warn' : 'info')) : '—' ?></td>
                <td data-label="مرحله"><?= badge(Cases::STAGES[$r['stage']] ?? $r['stage'], $r['stage'] === 'legal' ? 'bad' : ($r['stage'] === 'hard' ? 'warn' : 'info')) ?></td>
                <td data-label="کارشناس"><?= $r['assignee'] ? e($r['assignee']) : '<span class="muted">تخصیص‌نیافته</span>' ?></td>
                <td data-label="اقدام بعدی"><?= $r['next_action_date'] ? jdate($r['next_action_date']) . ($due && $status === 'open' ? ' ' . badge('سررسیده', 'bad') : '') : '—' ?></td>
                <td data-label="قول پرداخت"><?= match ($r['promise_status']) { 'open' => badge('در انتظار', 'info'), 'kept' => badge('ادا شد', 'ok'), 'broken' => badge('شکسته', 'bad'), default => '—' } ?></td>
                <td><a class="btn btn--secondary btn--sm" href="/collections/<?= (int) $r['id'] ?>">پیگیری</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); endif; ?>
</section>
