<?php use App\Core\Auth; ?>
<section class="card loan-head">
    <div class="loan-head__title">
        <h2>تسهیلات #<?= fa($loan['id']) ?> <?= status_badge('loan', $loan['status']) ?></h2>
        <p class="hint">مشتری: <a href="/customers/<?= (int) $loan['customer_id'] ?>"><?= e($loan['full_name']) ?></a> · طرح: <?= e($loan['plan_name']) ?></p>
    </div>
    <dl class="loan-facts">
        <div><dt>اصل تسهیلات</dt><dd><?= money((int) $loan['principal']) ?></dd></div>
        <div><dt>نرخ سالانه</dt><dd><?= fa((float) $loan['annual_rate_percent']) ?>٪</dd></div>
        <div><dt>تعداد اقساط</dt><dd><?= fa($loan['months']) ?></dd></div>
        <div><dt>مجموع سود</dt><dd><?= money((int) $loan['total_interest']) ?></dd></div>
        <div><dt>مجموع بازپرداخت</dt><dd><?= money((int) $loan['total_payable']) ?></dd></div>
        <div><dt>کارمزد</dt><dd><?= money((int) $loan['fee_amount']) ?></dd></div>
        <?php if ((int) ($loan['insurance_amount'] ?? 0) > 0): ?><div><dt>حق‌بیمه‌ی عمر (ثبت‌شده در قرارداد)</dt><dd><?= money((int) $loan['insurance_amount']) ?></dd></div><?php endif; ?>
        <?php if ((int) ($loan['min_gap_days'] ?? 0) > 0): ?><div><dt>حداقل فاصله‌ی اقساط</dt><dd><?= fa((int) $loan['min_gap_days']) ?> روز</dd></div><?php endif; ?>
        <div><dt>درخواست‌دهنده</dt><dd><?= e($loan['requester_name']) ?> · <?= jdate($loan['created_at'], true) ?></dd></div>
        <?php if ($loan['decided_at']): ?>
            <div><dt>تصمیم‌گیرنده</dt><dd><?= e($loan['decider_name'] ?? '—') ?> · <?= jdate($loan['decided_at'], true) ?></dd></div>
        <?php endif; ?>
        <?php if ($loan['decision_note']): ?>
            <div><dt>دلیل رد</dt><dd><?= e($loan['decision_note']) ?></dd></div>
        <?php endif; ?>
    </dl>
</section>

<section class="card actionbar"><?php \App\Core\View::partial('edit-btn', ['type' => 'loan', 'row' => $loan, 'href' => '/loans/' . (int) $loan['id'] . '/edit', 'perm' => 'loans.create', 'size' => 'sm', 'label' => 'ویرایش طرح و مبلغ']); ?>
    <a class="btn btn--sm btn--c-print" href="/loans/<?= (int) $loan['id'] ?>/print" target="_blank" rel="noopener"><?= icon('printer', 16) ?><span>چاپ جدول اقساط</span></a>
    <a class="btn btn--sm btn--c-view" href="/customers/<?= (int) $loan['customer_id'] ?>" data-modal><?= icon('eye', 16) ?><span>پرونده‌ی مشتری</span></a>
    <?php if (Auth::can('loans.view')): ?><a class="btn btn--sm btn--c-edit" href="/loans/<?= (int) $loan['id'] ?>/contract"><?= icon('file-text', 16) ?><span>قرارداد</span></a><?php endif; ?>
    <?php if ($loan['status'] === 'active' && Auth::can('collections.manage')): ?><form class="inline-form" method="post" action="/legal" data-confirm="برای این تسهیلات پرونده‌ی حقوقی باز شود؟"><?= csrf_field() ?><input type="hidden" name="loan_id" value="<?= (int) $loan['id'] ?>"><button class="btn btn--sm btn--ghost" type="submit"><?= icon('shield', 16) ?><span>پرونده‌ی حقوقی</span></button></form><?php endif; ?>
</section>
<?php if ($canDecide): ?>
    <section class="card decision">
        <form method="post" action="/loans/<?= (int) $loan['id'] ?>/approve" data-confirm="تسهیلات تأیید و جدول اقساط ایجاد شود؟">
            <?= csrf_field() ?>
            <button class="btn btn--success" type="submit"><?= icon('check', 18) ?><span>تأیید تسهیلات</span></button>
        </form>
        <form class="decision__reject" method="post" action="/loans/<?= (int) $loan['id'] ?>/reject" data-confirm="درخواست رد شود؟">
            <?= csrf_field() ?>
            <input class="input" id="reject_note" name="note" placeholder="دلیل رد درخواست" maxlength="250" required>
            <button class="btn btn--danger" type="submit"><?= icon('x', 18) ?><span>رد درخواست</span></button>
        </form>
        <?php \App\Core\View::partial('ai-assist', ['target' => '#reject_note', 'purpose' => 'reject_reason', 'label' => 'دلیل رد درخواست تسهیلات', 'max' => 250]); ?>
    </section>
<?php elseif ($loan['status'] === 'pending'): ?>
    <p class="notice notice--info">تأیید یا رد این درخواست باید توسط کاربر دیگری با مجوز مربوطه انجام شود.</p>
<?php endif; ?>

<?php if ($quote && $quote['total'] > 0 && \App\Core\Auth::can('installments.collect')): ?>
    <section class="card payoff">
        <div class="card__head"><h2>تسویه زودهنگام</h2></div>
        <p>مبلغ تسویه امروز <strong><?= money($quote['total']) ?></strong> است<?= $quote['waived'] > 0 ? ' و سود اقساط آینده به مبلغ <strong>' . money($quote['waived']) . '</strong> بخشوده می‌شود' : '' ?>.</p>
        <form class="payoff__form" method="post" action="/loans/<?= (int) $loan['id'] ?>/payoff" data-confirm="تسهیلات تسویه و بسته شود؟ این عملیات برگشت‌پذیر نیست.">
            <?= csrf_field() ?>
            <select class="input" name="method" aria-label="روش پرداخت"><option value="cash">نقدی</option><option value="wallet">کیف پول مشتری</option></select>
            <button class="btn btn--success" type="submit"><?= icon('check', 18) ?><span>تسویه و بستن تسهیلات</span></button>
        </form>
    </section>
<?php endif; ?>

<?php if ($loan['status'] === 'active' && \App\Core\Auth::can('loans.decide')): ?>
    <section class="card payoff">
        <div class="card__head"><h2>لغو قرارداد</h2></div>
        <p>سند فعال‌سازی معکوس و سفارش مرتبط لغو می‌شود. اگر قسطی پرداخت شده باشد، مبلغ دریافتی طبق روش انتخابی به مشتری برمی‌گردد و درآمد سود همان بخش ابطال می‌شود.</p>
        <form class="payoff__form" method="post" action="/loans/<?= (int) $loan['id'] ?>/cancel" data-confirm="قرارداد لغو شود؟ این عملیات برگشت‌پذیر نیست.">
            <?= csrf_field() ?>
            <input class="input" name="note" placeholder="دلیل لغو قرارداد" maxlength="250" required>
            <select class="input" name="refund" aria-label="روش بازگشت وجه"><option value="">بدون بازگشت وجه (اگر پرداختی نیست)</option><option value="wallet">بازگشت وجه به کیف پول مشتری</option><option value="cash">بازگشت وجه نقدی</option></select>
            <button class="btn btn--danger" type="submit"><?= icon('x', 18) ?><span>لغو قرارداد</span></button>
        </form>
    </section>
<?php endif; ?>

<?php if (in_array($loan['status'], ['active', 'closed'], true)): ?>
<section class="card">
    <div class="card__head"><h2>قرارداد</h2></div>
    <?php if (!empty($contract)): ?>
        <p>قرارداد با نسخه‌ی <?= fa((string) $contract['version']) ?> قالب در <?= jdate($contract['issued_at'], true) ?> صادر شده است. <a class="btn btn--secondary btn--sm" href="/loans/<?= (int) $loan['id'] ?>/contract">مشاهده و چاپ</a></p>
    <?php elseif (\App\Core\Auth::can('loans.create')): ?>
        <form method="post" action="/loans/<?= (int) $loan['id'] ?>/contract" data-confirm="قرارداد با نسخه‌ی فعال قالب صادر شود؟ متن نهایی دیگر تغییر نمی‌کند."><?= csrf_field() ?><button class="btn btn--primary" type="submit"><?= icon('file-text', 18) ?><span>صدور قرارداد</span></button></form>
    <?php else: ?><p class="hint">هنوز قراردادی صادر نشده است.</p><?php endif; ?>
</section>
<?php endif; ?>

<section class="card guarantors">
    <div class="card__head"><h2>ضامنین</h2><?php if (!empty($needGuarantor)): ?><?= badge('طبق سیاست اعتباری ضامن لازم است', 'warn') ?><?php endif; ?></div>
    <?php if (!$guarantors): ?><p class="empty">ضامنی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>نام</th><th>کد ملی</th><th>موبایل</th><th>نسبت</th><th></th></tr></thead><tbody>
    <?php foreach ($guarantors as $g): ?><tr><td><?= e($g['full_name']) ?></td><td class="ltr"><?= e($g['national_code']) ?></td><td class="ltr"><?= e((string) $g['mobile']) ?></td><td><?= e((string) $g['relation']) ?></td>
        <td><?php if ($loan['status'] === 'pending' && \App\Core\Auth::can('loans.create')): ?><form method="post" action="/loans/<?= (int) $loan['id'] ?>/guarantors/delete" data-confirm="ضامن حذف شود؟"><?= csrf_field() ?><input type="hidden" name="guarantor_id" value="<?= (int) $g['id'] ?>"><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php endif; ?>
    <?php if ($loan['status'] === 'pending' && \App\Core\Auth::can('loans.create')): ?>
    <form class="form guarantors__form" method="post" action="/loans/<?= (int) $loan['id'] ?>/guarantors"><?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label for="g_name">نام ضامن</label><input class="input" id="g_name" name="full_name" maxlength="120" required></div>
            <div class="field"><label for="g_nc">کد ملی</label><input class="input ltr" id="g_nc" name="national_code" inputmode="numeric" maxlength="10" required></div>
            <div class="field"><label for="g_mob">موبایل</label><input class="input ltr" id="g_mob" name="mobile" inputmode="numeric" maxlength="11"></div>
            <div class="field"><label for="g_rel">نسبت</label><input class="input" id="g_rel" name="relation" maxlength="60"></div>
        </div>
        <button class="btn btn--primary btn--sm" type="submit"><?= icon('plus', 16) ?><span>افزودن ضامن</span></button>
    </form>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card__head"><h2><?= $isPreview ? 'پیش‌نمایش جدول اقساط' : 'جدول اقساط' ?></h2></div>
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>قسط</th><th>سررسید</th><th>اصل</th><th>سود</th><th>مبلغ قسط</th><?php if (!$isPreview): ?><th>پرداخت‌شده</th><th>وضعیت</th><?php endif; ?></tr>
            </thead>
            <tbody>
            <?php foreach ($schedule as $r): ?>
                <tr>
                    <td><?= fa($r['seq']) ?></td>
                    <td><?= jdate($r['due_date']) ?></td>
                    <td><?= money((int) $r['principal_part']) ?></td>
                    <td><?= money((int) $r['interest_part']) ?></td>
                    <td><?= money((int) $r['amount']) ?></td>
                    <?php if (!$isPreview): ?>
                        <td><?= money((int) $r['paid_amount']) ?></td>
                        <td><?= status_badge('installment', $r['status']) ?></td>
                    <?php endif; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php \App\Core\View::partial('checklist-panel', ['lists' => $checklists, 'canTick' => \App\Core\Auth::can('loans.create')]); ?>
<?php \App\Core\View::partial('notes-panel', ['entity' => 'loan', 'entityId' => (int) $loan['id'], 'notes' => $internalNotes, 'canAdd' => true]); ?>
<?php \App\Core\View::partial('history-panel', ['events' => $events]); ?>
