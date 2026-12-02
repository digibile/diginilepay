<?php use App\Core\Auth;
use App\Services\ChequeService;
$base = '/cheques';
$fields = [
    ['key' => 'q', 'label' => 'جست‌وجو (شماره، طرف حساب، بانک)', 'type' => 'text'],
    ['key' => 'direction', 'label' => 'جهت', 'type' => 'select', 'options' => ['received' => 'دریافتی', 'issued' => 'صادره']],
    ['key' => 'status', 'label' => 'وضعیت', 'type' => 'select', 'options' => ChequeService::STATUS_LABELS],
    ['key' => 'due', 'label' => 'سررسید', 'type' => 'select', 'options' => ['overdue' => 'گذشته و باز', 'week' => 'تا 7 روز آینده']],
    ['key' => 'from', 'label' => 'سررسید از', 'type' => 'date', 'adv' => true],
    ['key' => 'to', 'label' => 'سررسید تا', 'type' => 'date', 'adv' => true],
    ['key' => 'min', 'label' => 'حداقل مبلغ', 'type' => 'money', 'adv' => true],
    ['key' => 'max', 'label' => 'حداکثر مبلغ', 'type' => 'money', 'adv' => true],
];
?>
<section class="credit-grid">
    <?= stat_card(['label' => 'چک‌های دریافتی در جریان', 'value' => money((int) $sum['rec']), 'icon' => 'banknote', 'tone' => 'c5', 'href' => '/cheques?direction=received', 'perm' => 'accounting.view']) ?>
    <?= stat_card(['label' => 'چک‌های صادره در جریان', 'value' => money((int) $sum['iss']), 'icon' => 'file-text', 'tone' => 'c3', 'href' => '/cheques?direction=issued', 'perm' => 'accounting.view']) ?>
    <?= stat_card(['label' => 'سررسید گذشته (باز)', 'value' => num((int) $sum['overdue']), 'icon' => 'alert', 'tone' => 'c4', 'href' => '/cheques?due=overdue', 'perm' => 'accounting.view']) ?>
    <?= stat_card(['label' => 'سررسید 7 روز آینده', 'value' => num((int) $sum['week']), 'icon' => 'calendar', 'tone' => 'c6', 'href' => '/cheques?due=week', 'perm' => 'accounting.view']) ?>
</section>
<section class="card">
    <div class="card__head">
        <h2>چک‌ها</h2>
        <?php if (Auth::can('accounting.post')): ?><a class="btn btn--primary btn--sm" href="/cheques/create"><?= icon('plus', 16) ?><span>ثبت چک</span></a><?php endif; ?>
    </div>
    <?php \App\Core\View::partial('filter-bar', ['lf' => $lf, 'action' => $base, 'fields' => $fields, 'csv' => true]); ?>
    <p class="result-bar"><?= fa($pg['total']) ?> چک</p>
    <?php if (!$rows): ?><p class="empty">چکی یافت نشد.</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack">
        <thead><tr><th>جهت</th><th>شماره</th><th>بانک</th><th><?= $lf->sortLink($base, 'party', 'طرف حساب') ?></th><th><?= $lf->sortLink($base, 'amount', 'مبلغ') ?></th><th><?= $lf->sortLink($base, 'due', 'سررسید') ?></th><th>وضعیت</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $r): $open = in_array($r['status'], ['in_hand', 'deposited', 'issued'], true); ?>
            <tr>
                <td><?= $r['direction'] === 'received' ? badge('دریافتی', 'ok') : badge('صادره', 'warn') ?></td>
                <td class="ltr"><a href="/cheques/<?= (int) $r['id'] ?>"><?= e($r['cheque_no']) ?></a></td>
                <td><?= e($r['bank_name']) ?></td><td><?= e($r['party']) ?></td><td><?= money((int) $r['amount']) ?></td>
                <td><?= jdate($r['due_date']) ?><?= $open && $r['due_date'] < $today ? ' ' . badge('سررسید گذشته', 'bad') : '' ?></td>
                <td><?= status_badge('entity', $r['status']) ?></td>
                <td class="table__actions"><a class="btn btn--secondary btn--sm" href="/cheques/<?= (int) $r['id'] ?>"><?= icon('eye', 16) ?><span>مشاهده</span></a> <?php \App\Core\View::partial('edit-btn', ['type' => 'cheque', 'row' => $r, 'href' => '/cheques/' . (int) $r['id'] . '#edit', 'perm' => 'accounting.post', 'size' => 'sm']); ?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
