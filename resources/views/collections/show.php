<?php use App\Services\CollectionCaseService as Cases;
/** @var array $c @var list<array> $notes @var list<array> $overdue @var list<array> $collectors @var bool $canAssign @var string $today */
$open = $c['status'] === 'open';
$total = array_sum(array_map(static fn ($i) => (int) $i['remaining'], $overdue));
$can = \App\Core\Auth::can('collections.manage');
?>
<section class="stat-grid">
    <?= stat_card(['label' => 'جمع مبلغ معوق', 'value' => money($total), 'icon' => 'alert', 'tone' => 'c4', 'sub' => num(count($overdue)) . ' قسط']) ?>
    <?= stat_card(['label' => 'بیشترین تأخیر', 'value' => $overdue ? fa((string) Cases::daysLate($overdue[0]['due_date'], $today)) . ' روز' : '—', 'icon' => 'clock', 'tone' => 'c3']) ?>
    <?= stat_card(['label' => 'موجودی کیف پول', 'value' => money((int) $c['wallet_balance']), 'icon' => 'wallet', 'tone' => 'c6', 'href' => '/customers/' . (int) $c['customer_id'], 'perm' => 'customers.view']) ?>
    <?= stat_card(['label' => 'مرحله', 'value' => e(Cases::STAGES[$c['stage']] ?? $c['stage']), 'icon' => 'shield', 'tone' => $c['stage'] === 'legal' ? 'c4' : 'c1', 'sub' => $open ? 'پرونده‌ی باز' : 'بسته: ' . e(Cases::CLOSE_REASONS[$c['close_reason']] ?? '')]) ?>
</section>
<div class="case-grid">
    <section class="card">
        <div class="card__head"><h2>اقساط معوق — <a href="/customers/<?= (int) $c['customer_id'] ?>"><?= e($c['full_name']) ?></a></h2><bdi class="muted"><?= e($c['mobile']) ?></bdi></div>
        <?php if (!$overdue): ?><p class="empty">قسط معوقی باقی نمانده؛ می‌توانید پرونده را ببندید.</p><?php else: ?>
        <div class="table-wrap"><table class="table"><thead><tr><th>تسهیلات</th><th>قسط</th><th>سررسید</th><th>تأخیر</th><th>مانده</th></tr></thead><tbody>
            <?php foreach ($overdue as $i): ?><tr><td><a href="/loans/<?= (int) $i['loan_id'] ?>">#<?= fa((string) $i['loan_id']) ?></a></td><td><?= fa((string) $i['seq']) ?> از <?= fa((string) $i['months']) ?></td><td><?= jdate($i['due_date']) ?></td><td><?= badge(fa((string) Cases::daysLate($i['due_date'], $today)) . ' روز', 'bad') ?></td><td><?= money((int) $i['remaining']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
        <h3 class="case-h">تاریخچه‌ی پیگیری</h3>
        <?php if (!$notes): ?><p class="empty">هنوز پیگیری ثبت نشده است.</p><?php else: ?>
        <ol class="timeline"><?php foreach ($notes as $n): ?>
            <li class="timeline__item"><span class="timeline__dot"></span><div><strong><?= e($n['author']) ?></strong> <small class="muted"><?= jdate($n['created_at'], true) ?></small>
                <p><?= e($n['note']) ?></p>
                <?php if ($n['promise_date']): ?><p class="promise">قول پرداخت <?= $n['promise_amount'] ? money((int) $n['promise_amount']) . ' ' : '' ?>تا <?= jdate($n['promise_date']) ?> <?= match ($n['promise_status']) { 'kept' => badge('ادا شد', 'ok'), 'broken' => badge('شکسته', 'bad'), default => badge('در انتظار', 'info') } ?></p><?php endif; ?></div></li>
        <?php endforeach; ?></ol><?php endif; ?>
    </section>
    <aside class="case-side">
        <?php if ($open && $can): ?>
        <section class="card"><div class="card__head"><h2>ثبت پیگیری</h2></div>
            <form class="form" method="post" action="/collections/<?= (int) $c['id'] ?>/note"><?= csrf_field() ?>
                <div class="field"><label for="n_note">شرح تماس / نتیجه</label><textarea class="input" id="n_note" name="note" rows="3" maxlength="250" required></textarea></div>
                <?php \App\Core\View::partial('ai-assist', ['target' => '#n_note', 'purpose' => 'collection_note', 'context' => 'مرحله‌ی وصول: ' . (Cases::STAGES[$c['stage']] ?? $c['stage']), 'label' => 'یادداشت پیگیری وصول', 'max' => 250]); ?>
                <div class="field"><label for="n_pd">تاریخ قول پرداخت <small>اختیاری</small></label><input class="input input--ltr" id="n_pd" name="promise_date" placeholder="1405/08/20" autocomplete="off"></div>
                <div class="field"><label for="n_pa">مبلغ قول <small>اختیاری، ریال</small></label><input class="input input--ltr" id="n_pa" name="promise_amount" inputmode="numeric" data-money></div>
                <div class="field"><label for="n_na">اقدام بعدی در تاریخ <small>اختیاری</small></label><input class="input input--ltr" id="n_na" name="next_action" placeholder="1405/08/18" autocomplete="off"></div>
                <button class="btn btn--primary btn--block" type="submit">ثبت پیگیری</button></form>
            <form method="post" action="/collections/<?= (int) $c['id'] ?>/remind" class="case-remind"><?= csrf_field() ?><button class="btn btn--secondary btn--block" type="submit"><?= icon('mail', 16) ?><span>پیامک اخطار معوقه</span></button></form>
        </section>
        <section class="card"><div class="card__head"><h2>مرحله و تخصیص</h2></div>
            <form class="form" method="post" action="/collections/<?= (int) $c['id'] ?>/stage"><?= csrf_field() ?>
                <div class="field"><label for="st">مرحله</label><select class="input" id="st" name="stage"><?php foreach (Cases::STAGES as $k => $l): ?><option value="<?= e($k) ?>"<?= $c['stage'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
                <button class="btn btn--secondary btn--block" type="submit">تغییر مرحله</button></form>
            <?php if ($canAssign): ?>
            <form class="form" method="post" action="/collections/<?= (int) $c['id'] ?>/assign"><?= csrf_field() ?>
                <div class="field"><label for="as">کارشناس</label><select class="input" id="as" name="assigned_to"><option value="0">بدون تخصیص</option><?php foreach ($collectors as $u): ?><option value="<?= (int) $u['id'] ?>"<?= (int) $c['assigned_to'] === (int) $u['id'] ? ' selected' : '' ?>><?= e($u['full_name']) ?></option><?php endforeach; ?></select></div>
                <button class="btn btn--secondary btn--block" type="submit">ثبت تخصیص</button></form><?php endif; ?>
        </section>
        <section class="card"><div class="card__head"><h2>بستن پرونده</h2></div>
            <form class="form" method="post" action="/collections/<?= (int) $c['id'] ?>/close" data-confirm="پرونده بسته شود؟"><?= csrf_field() ?>
                <div class="field"><label for="cr">علت</label><select class="input" id="cr" name="close_reason"><?php foreach (Cases::CLOSE_REASONS as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></div>
                <button class="btn btn--ghost btn--block" type="submit">بستن پرونده</button></form>
        </section>
        <?php endif; ?>
    </aside>
</div>
