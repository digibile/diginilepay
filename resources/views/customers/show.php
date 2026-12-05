<?php use App\Core\Auth; ?>
<section class="card customer-head">
    <div>
        <h2><?= e($c['full_name']) ?> <?= status_badge('entity', $c['status']) ?></h2>
        <p class="hint">کد ملی: <span class="ltr"><?= fa($c['national_code']) ?></span> · موبایل: <span class="ltr"><?= fa($c['mobile']) ?></span></p>
    </div>
    <div class="customer-head__actions" data-keep-label>
        <a class="btn btn--secondary btn--sm" data-modal href="/customers/<?= (int) $c['id'] ?>/profile"><?= icon('user', 16) ?><span>مشخصات مشتری</span></a>
        <a class="btn btn--secondary btn--sm" data-modal href="/customers/<?= (int) $c['id'] ?>/loans"><?= icon('file-text', 16) ?><span>مدیریت وام</span></a>
        <?php if (Auth::can('customers.manage')): ?>
            <a class="btn btn--secondary btn--sm" href="/customers/<?= (int) $c['id'] ?>/edit"><?= icon('edit', 16) ?><span>ویرایش</span></a>
        <?php endif; ?>
        <?php if (Auth::can('loans.create') && $c['status'] === 'active'): ?>
            <a class="btn btn--primary btn--sm" href="/loans/create?customer_id=<?= (int) $c['id'] ?>"><?= icon('plus', 16) ?><span>درخواست تسهیلات</span></a>
        <?php endif; ?>
    </div>
</section>

<div data-tabs class="cust-tabs">
<nav class="tabs cust-tabs__bar" role="tablist" aria-label="بخش‌های پرونده‌ی مشتری">
    <button class="tabs__btn is-active" type="button" role="tab" data-tab="overview"><?= icon('chart', 16) ?><span>نمای کلی</span></button>
    <button class="tabs__btn" type="button" role="tab" data-tab="wallet"><?= icon('wallet', 16) ?><span>کیف پول</span><?php if ((count($wallet)) > 0): ?><em class="cust-tabs__n"><?= fa(count($wallet)) ?></em><?php endif; ?></button>
    <button class="tabs__btn" type="button" role="tab" data-tab="loans"><?= icon('file-text', 16) ?><span>تسهیلات</span><?php if ((count($loans)) > 0): ?><em class="cust-tabs__n"><?= fa(count($loans)) ?></em><?php endif; ?></button>
    <button class="tabs__btn" type="button" role="tab" data-tab="orders"><?= icon('cart', 16) ?><span>سفارش‌ها</span><?php if ((count($orders)) > 0): ?><em class="cust-tabs__n"><?= fa(count($orders)) ?></em><?php endif; ?></button>
    <button class="tabs__btn" type="button" role="tab" data-tab="docs"><?= icon('file-text', 16) ?><span>مدارک</span><?php if ((count($docs)) > 0): ?><em class="cust-tabs__n"><?= fa(count($docs)) ?></em><?php endif; ?></button>
    <?php if (Auth::can('customers.manage')): ?><button class="tabs__btn" type="button" role="tab" data-tab="sms"><?= icon('mail', 16) ?><span>پیامک</span></button><?php endif; ?>
    <button class="tabs__btn" type="button" role="tab" data-tab="notes"><?= icon('note', 16) ?><span>یادداشت‌ها</span><?php if ((count($notes) + count($internalNotes ?? [])) > 0): ?><em class="cust-tabs__n"><?= fa(count($notes) + count($internalNotes ?? [])) ?></em><?php endif; ?></button>
    <button class="tabs__btn" type="button" role="tab" data-tab="status"><?= icon('shield', 16) ?><span>وضعیت و سابقه</span></button>
</nav>

<div class="tabs__pane" data-pane="overview">
<?php if ($profile): ?>
<section class="card">
    <div class="card__head"><h2>پروفایل</h2><?php if (!empty($c['updated_at'])): ?><small class="muted">آخرین ویرایش: <?= jdate($c['updated_at'], true) ?></small><?php endif; ?></div>
    <div class="profile-grid">
        <?php foreach ($profile as $title => $items): ?>
            <div class="profile-box"><h3><?= e($title) ?></h3><dl>
                <?php foreach ($items as $l => $v): ?><dt><?= e($l) ?></dt><dd><?= e($v) ?></dd><?php endforeach; ?>
            </dl></div>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
<?php
$cid = (int) $c['id'];
$nc = rawurlencode((string) $c['national_code']);
$limit = max(1, (int) $c['credit_limit']);
?>
<section class="credit-grid">
    <?= stat_card(['label' => 'سقف اعتبار', 'value' => money((int) $c['credit_limit']), 'icon' => 'shield', 'tone' => 'c1', 'href' => "/customers/$cid/edit", 'perm' => 'customers.manage']) ?>
    <?= stat_card(['label' => 'اعتبار مصرف‌شده', 'value' => money($used), 'icon' => 'file-text', 'tone' => 'c3', 'href' => "/loans?q=$nc&status=active", 'perm' => 'loans.view',
        'meter' => min(100, $used / $limit * 100), 'meter_label' => 'مصرف از سقف']) ?>
    <?= stat_card(['label' => 'اعتبار آزاد', 'value' => money($available), 'icon' => 'check', 'tone' => 'c5', 'href' => "/loans/create?customer_id=$cid", 'perm' => 'loans.create',
        'meter' => min(100, $available / $limit * 100), 'meter_label' => 'آزاد از سقف']) ?>
    <?= stat_card(['label' => 'موجودی کیف پول', 'value' => money((int) $c['wallet_balance']), 'icon' => 'wallet', 'tone' => 'c6']) ?>
</section>

<section class="credit-grid">
    <?= stat_card(['label' => 'مانده اقساط جاری', 'value' => money((int) $debt['remaining']), 'icon' => 'calendar', 'tone' => 'c2', 'href' => "/installments?q=$nc", 'perm' => 'installments.view']) ?>
    <?= stat_card(['label' => 'مبلغ معوق', 'value' => money((int) $debt['overdue']), 'icon' => 'alert', 'tone' => 'c4', 'href' => "/installments?filter=overdue&q=$nc", 'perm' => 'installments.view',
        'meter' => (int) $debt['remaining'] > 0 ? min(100, (int) $debt['overdue'] / (int) $debt['remaining'] * 100) : 0, 'meter_label' => 'سهم معوق از مانده']) ?>
    <?= stat_card(['label' => 'تعداد اقساط معوق', 'value' => num((int) $debt['overdue_count']), 'icon' => 'alert', 'tone' => 'c8', 'href' => "/installments?filter=overdue&q=$nc", 'perm' => 'installments.view']) ?>
</section>
</div>
<div class="tabs__pane" data-pane="wallet" hidden>
<?php if (Auth::can('wallet.topup')): ?>
    <form class="card form topup-form" method="post" action="/customers/<?= (int) $c['id'] ?>/topup" data-confirm="کیف پول شارژ شود؟">
        <?= csrf_field() ?>
        <div class="field">
            <label for="amount">شارژ کیف پول (ریال)</label>
            <input class="input input--ltr" id="amount" name="amount" inputmode="numeric" data-money required>
        </div>
        <button class="btn btn--primary" type="submit">ثبت شارژ</button>
    </form>
    <form class="card form topup-form" method="post" action="/customers/<?= (int) $c['id'] ?>/pay-link">
        <?= csrf_field() ?>
        <div class="field">
            <label for="amount_link">لینک پرداخت آنلاین شارژ (ریال)</label>
            <input class="input input--ltr" id="amount_link" name="amount" inputmode="numeric" data-money required>
        </div>
        <button class="btn btn--secondary" type="submit"><?= icon('zap', 16) ?><span>ساخت لینک</span></button>
    </form>
<?php endif; ?>
<?php if (Auth::can('wallet.withdraw')): ?>
    <form class="card form topup-form" method="post" action="/customers/<?= (int) $c['id'] ?>/withdraw" data-confirm="مبلغ از کیف پول مشتری برداشت شود؟">
        <?= csrf_field() ?>
        <div class="field">
            <label for="wamount">برداشت از کیف پول (ریال)</label>
            <input class="input input--ltr" id="wamount" name="amount" inputmode="numeric" data-money required>
        </div>
        <button class="btn btn--primary" type="submit"<?= (int) $c['wallet_locked'] === 1 ? ' disabled' : '' ?>>ثبت برداشت</button>
    </form>
<?php endif; ?>
<?php if (Auth::can('wallet.lock')): ?>
    <form class="card form topup-form" method="post" action="/customers/<?= (int) $c['id'] ?>/wallet-lock" data-confirm="وضعیت قفل کیف پول تغییر کند؟">
        <?= csrf_field() ?>
        <p><?= (int) $c['wallet_locked'] === 1 ? 'کیف پول قفل است؛ برداشت ممکن نیست.' : 'کیف پول باز است.' ?></p>
        <button class="btn btn--ghost" type="submit"><?= (int) $c['wallet_locked'] === 1 ? 'باز کردن قفل کیف پول' : 'قفل کردن کیف پول' ?></button>
    </form>
<?php endif; ?>
<section class="card">
    <div class="card__head"><h2>گردش کیف پول</h2></div>
    <?php if (!$wallet): ?>
        <p class="empty">تراکنشی ثبت نشده است.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>نوع</th><th>مبلغ</th><th>مانده</th><th>زمان</th></tr></thead>
                <tbody>
                <?php foreach ($wallet as $w): ?>
                    <tr>
                        <td><?= ['topup' => 'شارژ', 'withdraw' => 'برداشت', 'refund' => 'بازگشت وجه', 'order' => 'خرید'][$w['type']] ?? 'پرداخت قسط' ?></td>
                        <td class="<?= (int) $w['amount'] < 0 ? 'amount--neg' : 'amount--pos' ?>"><?= (int) $w['amount'] < 0 ? '−' : '+' ?><?= money(abs((int) $w['amount'])) ?></td>
                        <td><?= money((int) $w['balance_after']) ?></td>
                        <td><?= jdate($w['created_at'], true) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
</div>
<div class="tabs__pane" data-pane="loans" hidden>
<section class="card">
    <div class="card__head"><h2>تسهیلات</h2></div>
    <?php if (!$loans): ?>
        <p class="empty">تسهیلاتی ثبت نشده است.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>شماره</th><th>طرح</th><th>مبلغ</th><th>اقساط</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($loans as $l): ?>
                    <tr>
                        <td>#<?= fa($l['id']) ?></td>
                        <td><?= e($l['plan_name']) ?></td>
                        <td><?= money((int) $l['principal']) ?></td>
                        <td><?= fa($l['months']) ?></td>
                        <td><?= status_badge('loan', $l['status']) ?></td>
                        <td><?= jdate($l['created_at']) ?></td>
                        <td class="table__actions"><a class="btn btn--secondary btn--sm" href="/loans/<?= (int) $l['id'] ?>"><?= icon('eye', 16) ?><span>مشاهده</span></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
</div>
<div class="tabs__pane" data-pane="orders" hidden>
<section class="card">
    <div class="card__head"><h2>آخرین سفارش‌ها</h2></div>
    <?php if (!$orders): ?>
        <p class="empty">سفارشی ثبت نشده است.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>سفارش</th><th>فروشنده</th><th>مبلغ</th><th>روش</th><th>وضعیت</th><th>تاریخ</th></tr></thead>
            <tbody><?php foreach ($orders as $o): ?>
                <tr><td><a href="/orders/<?= (int) $o['id'] ?>">#<?= fa($o['id']) ?></a></td><td><?= e($o['merchant_name']) ?></td><td><?= money((int) $o['total']) ?></td>
                    <td><?= $o['payment_type'] === 'cash' ? 'نقدی' : 'اقساطی' ?></td><td><?= status_badge('order', $o['status']) ?></td><td><?= jdate($o['created_at']) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    <?php endif; ?>
</section>
</div>
<div class="tabs__pane" data-pane="docs" hidden>
<section class="card">
    <div class="card__head"><h2>مدارک</h2></div>
    <?php if ($docsMissing): ?><p class="hint">مدرک الزامی تأییدنشده: <?= e(implode('، ', $docsMissing)) ?></p><?php endif; ?>
    <?php if ($docs): ?><div class="table-wrap"><table class="table"><thead><tr><th>نوع</th><th>فایل</th><th>وضعیت</th><th>تاریخ</th></tr></thead><tbody>
    <?php $dt = ['pending' => 'warn', 'approved' => 'ok', 'rejected' => 'bad']; foreach ($docs as $d): ?><tr><td><?= e(\App\Services\DocumentService::TYPES[$d['doc_type']] ?? $d['doc_type']) ?></td><td><a href="/documents/file?id=<?= (int) $d['id'] ?>"><?= icon('download', 16) ?> <?= e($d['original']) ?></a></td><td><?= badge(\App\Services\DocumentService::STATUS[$d['status']], $dt[$d['status']]) ?><?= $d['reject_reason'] ? ' <small class="muted">' . e($d['reject_reason']) . '</small>' : '' ?></td><td><?= jdate($d['created_at'], true) ?></td></tr><?php endforeach; ?></tbody></table></div>
    <?php else: ?><p class="empty">مدرکی ثبت نشده است.</p><?php endif; ?>
    <?php if (Auth::can('customers.manage')): ?>
    <form class="form topup-form" method="post" enctype="multipart/form-data" action="/customers/<?= (int) $c['id'] ?>/documents"><?= csrf_field() ?>
        <div class="field"><label for="doc_type">نوع مدرک</label><select class="input" id="doc_type" name="doc_type"><?php foreach (\App\Services\DocumentService::TYPES as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field field--grow"><label for="doc_file">فایل (PNG/JPG/WebP/PDF، تا 2 مگابایت)</label><input class="input" id="doc_file" type="file" name="files[]" accept="image/png,image/jpeg,image/webp,application/pdf" required></div>
        <button class="btn btn--secondary" type="submit"><?= icon('plus', 16) ?><span>بارگذاری</span></button>
    </form><?php endif; ?>
</section>
</div>
<div class="tabs__pane" data-pane="sms" hidden>
<?php if (Auth::can('customers.manage')): ?>
    <form class="card form topup-form" method="post" action="/customers/<?= (int) $c['id'] ?>/sms" data-confirm="پیامک برای مشتری ارسال شود؟">
        <?= csrf_field() ?>
        <div class="field field--grow">
            <label for="sms_body">ارسال پیامک به <?= e($c['full_name']) ?></label>
            <input class="input" id="sms_body" name="body" maxlength="300" required placeholder="متن پیامک">
            <?php \App\Core\View::partial('ai-assist', ['target' => '#sms_body', 'purpose' => 'sms_manual', 'label' => 'پیامک دستی به مشتری', 'max' => 200]); ?>
        </div>
        <button class="btn btn--secondary" type="submit"><?= icon('mail', 16) ?><span>ارسال</span></button>
    </form>
<?php endif; ?>
</div>
<div class="tabs__pane" data-pane="notes" hidden>
<section class="card">
    <div class="card__head"><h2>یادداشت‌های وصول</h2></div>
    <?php if (!$notes): ?>
        <p class="empty">یادداشتی ثبت نشده است.</p>
    <?php else: ?>
        <ul class="timeline">
            <?php foreach ($notes as $n): ?>
                <li><?= e($n['note']) ?>
                    <small>وام #<?= fa($n['loan_id']) ?> · قسط <?= fa($n['seq']) ?> · <?= e($n['full_name'] ?? '—') ?> · <?= jdate($n['created_at'], true) ?><?= $n['promise_date'] ? ' · قول پرداخت: ' . jdate($n['promise_date']) : '' ?></small>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<?php \App\Core\View::partial('notes-panel', ['entity' => 'customer', 'entityId' => (int) $c['id'], 'notes' => $internalNotes, 'canAdd' => true]); ?>
</div>
<div class="tabs__pane" data-pane="status" hidden>
<?php \App\Core\View::partial('checklist-panel', ['lists' => $checklists, 'canTick' => Auth::can('customers.manage')]); ?>
<?php \App\Core\View::partial('status-panel', [
    'action' => '/customers/' . (int) $c['id'] . '/status', 'current' => $c['status'], 'history' => $history,
    'canManage' => Auth::can('customers.manage'), 'options' => ['active' => 'فعال', 'blocked' => 'مسدود'],
]); ?>
<?php \App\Core\View::partial('history-panel', ['events' => $events]); ?>
</div>
</div>
