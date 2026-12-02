<?php
use App\Core\Auth;
$lid = (int) $loan['id'];
$canPay = Auth::can('installments.collect') && $loan['status'] === 'active';
$lbl = ['wallet' => 'کیف پول', 'cash' => 'نقد'];
?>
<section class="hub">
    <header class="hub__head">
        <h2>دفترچه اقساط</h2>
        <span class="hub__sub">وام #<?= fa($lid) ?> · <?= e($customer['full_name']) ?> · کیف پول: <?= money((int) $customer['wallet_balance']) ?></span>
        <nav class="hub__links"><a class="btn btn--sm btn--c-print" href="/customers/<?= (int) $loan['customer_id'] ?>/loans" data-modal><?= icon('arrow-right', 16) ?><span>بازگشت</span></a></nav>
    </header>
    <div class="table-wrap"><table class="table booklet">
        <thead><tr><th>قسط</th><th class="num">مبلغ</th><th>سررسید</th><th class="num">پرداختی</th><th>تاریخ واریز</th><th>دیرکرد</th><th class="num">تخفیف</th><th>ثبت توسط</th><th>پیامک</th><th>عملیات</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $i):
            $iid = (int) $i['id']; $py = $pays[$iid] ?? null; $paid = $i['status'] === 'paid';
            $endDate = $paid && $i['paid_at'] ? substr((string) $i['paid_at'], 0, 10) : $today;
            $late = max(0, (int) floor((strtotime($endDate) - strtotime($i['due_date'])) / 86400));
            $feeOpen = (int) $i['late_fee_accrued'] - (int) $i['late_fee_paid'];
            $sm = $sms[$iid] ?? ['s' => false, 'o' => false, 'p' => false]; ?>
        <tr class="<?= !$paid && $i['due_date'] < $today ? 'is-bad' : '' ?>">
            <td><?= fa($i['seq']) ?></td>
            <td class="num"><?= money((int) $i['amount']) ?></td>
            <td><?= jdate($i['due_date']) ?></td>
            <td class="num"><?= $py ? money($py['amount']) . '<small class="hint"> ' . e(implode('، ', array_map(static fn ($m) => $lbl[$m] ?? $m, array_keys($py['methods'])))) . '</small>' : '—' ?></td>
            <td><?= $py ? jdate($py['last']) : '—' ?></td>
            <td><?= $late > 0 && ($feeOpen > 0 || (int) $i['late_fee_paid'] > 0) ? fa($late) . ' روز · ' . money((int) $i['late_fee_accrued']) : ($late > 0 && !$paid ? fa($late) . ' روز' : '—') ?></td>
            <td class="num"><?= (int) $i['fee_discount'] > 0 ? money((int) $i['fee_discount']) : '—' ?></td>
            <td><?= $py ? e((string) $py['by']) : '—' ?></td>
            <td class="sms-chips"><span class="sc<?= $sm['s'] ? ' is-on' : '' ?>" title="پیامک سررسید">س</span><span class="sc<?= $sm['p'] ? ' is-on' : '' ?>" title="پیامک پرداخت">پ</span><span class="sc<?= $sm['o'] ? ' is-on' : '' ?>" title="پیامک معوقه">م</span></td>
            <td><div class="rbtns">
                <?php if ($canPay && !$paid): ?>
                <details class="pop"><summary class="rbtn rbtn--ok" title="پرداخت" aria-label="پرداخت"><?= icon('banknote', 16) ?></summary>
                    <form class="pop__body" method="post" action="/installments/<?= $iid ?>/pay">
                        <?= csrf_field() ?><input type="hidden" name="return" value="booklet:<?= $lid ?>">
                        <input class="input input--ltr" name="amount" value="<?= (int) $i['amount'] - (int) $i['paid_amount'] ?>" inputmode="numeric" aria-label="مبلغ">
                        <select class="input" name="method" aria-label="روش"><option value="cash">نقد</option><option value="wallet">کیف پول</option></select>
                        <button class="btn btn--sm btn--c-edit" type="submit">ثبت پرداخت</button>
                    </form></details>
                <?php endif; ?>
                <?php if ($canPay && $feeOpen > 0): ?>
                <details class="pop"><summary class="rbtn rbtn--edit" title="تخفیف دیرکرد" aria-label="تخفیف دیرکرد"><?= icon('tag', 16) ?></summary>
                    <form class="pop__body" method="post" action="/installments/<?= $iid ?>/discount">
                        <?= csrf_field() ?>
                        <input class="input input--ltr" name="amount" value="<?= $feeOpen ?>" inputmode="numeric" aria-label="مبلغ تخفیف">
                        <button class="btn btn--sm btn--c-edit" type="submit">ثبت تخفیف</button>
                    </form></details>
                <?php endif; ?>
                <?php if ($canPay && !$paid && (int) $i['paid_amount'] === 0): ?>
                <details class="pop"><summary class="rbtn rbtn--view" title="تغییر سررسید" aria-label="تغییر سررسید"><?= icon('calendar', 16) ?></summary>
                    <form class="pop__body" method="post" action="/installments/<?= $iid ?>/reschedule">
                        <?= csrf_field() ?>
                        <input class="input input--ltr" name="due_date" value="<?= e(\App\Core\Jalali::format($i['due_date'])) ?>" placeholder="1405/09/15" aria-label="سررسید جدید (شمسی)">
                        <button class="btn btn--sm btn--c-edit" type="submit">ثبت سررسید</button>
                    </form></details>
                <?php endif; ?>
                <?php if (\App\Core\Auth::can('loans.decide') && !$paid && (int) $i['paid_amount'] === 0): ?>
                <details class="pop"><summary class="rbtn rbtn--edit" title="ویرایش مبلغ قسط" aria-label="ویرایش مبلغ قسط"><?= icon('edit', 16) ?></summary>
                    <form class="pop__body" method="post" action="/installments/<?= $iid ?>/amount">
                        <?= csrf_field() ?>
                        <input class="input input--ltr" name="amount" value="<?= (int) $i['amount'] ?>" inputmode="numeric" aria-label="مبلغ جدید قسط">
                        <small class="hint">اختلاف روی آخرین قسط پرداخت‌نشده جبران می‌شود.</small>
                        <button class="btn btn--sm btn--c-edit" type="submit">ثبت مبلغ</button>
                    </form></details>
                <?php endif; ?>
            </div></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p class="hint">س: پیامک سررسید · پ: پیامک پرداخت (لینک پرداخت) · م: پیامک معوقه. تاریخ واریز و «ثبت توسط» از آخرین پرداخت ثبت‌شده است.</p>
</section>
