<?php
use App\Core\Auth;
$id = (int) $c['id'];
$canPay = Auth::can('installments.collect');
$methodLbl = ['wallet' => 'کیف پول', 'cash' => 'نقد'];
$wtype = ['topup' => 'شارژ کیف پول', 'installment' => 'پرداخت قسط', 'order' => 'خرید'];
?>
<section class="hub">
    <header class="hub__head">
        <h2>مدیریت وام</h2>
        <span class="hub__sub"><?= e($c['full_name']) ?> · <span class="gp gp--<?= e($good['key']) ?>"><?= e($good['label']) ?></span></span>
        <nav class="hub__links">
            <a class="rbtn rbtn--view" href="/customers/<?= $id ?>/profile" data-modal title="مشخصات مشتری" aria-label="مشخصات مشتری"><?= icon('id-card', 16) ?></a>
            <?php if (Auth::can('loans.create')): ?><a class="rbtn rbtn--ok" href="/loans/create?customer_id=<?= $id ?>" title="افزودن وام" aria-label="افزودن وام"><?= icon('plus', 16) ?></a><?php endif; ?>
        </nav>
    </header>
    <nav class="hub-tabs hub-tabs--sub" aria-label="بخش‌ها">
        <?php foreach ($tabs as $k => $lbl): ?>
            <a class="hub-tabs__t<?= $tab === $k ? ' is-on' : '' ?>" href="/customers/<?= $id ?>/loans?tab=<?= e($k) ?>" data-modal><?= e($lbl) ?><?= isset($counts[$k]) ? ' (' . fa($counts[$k]) . ')' : '' ?></a>
        <?php endforeach; ?>
    </nav>

<?php if ($tab === 'loans'): ?>
    <?php if (!$loans): ?><p class="empty">وام فعال یا تسویه‌شده‌ای وجود ندارد.</p><?php endif; ?>
    <?php foreach ($loans as $l): $lid = (int) $l['id']; $st = $l['stat']; ?>
    <article class="loan-card">
        <header class="loan-card__head">
            <strong>وام #<?= fa($lid) ?></strong> <?= status_badge('loan', $l['status']) ?>
            <span class="hint"><?= e($l['plan_name']) ?> · <?= jdate($l['created_at']) ?></span>
        </header>
        <div class="info-cards">
            <div><span>مبلغ وام</span><strong><?= money((int) $l['principal']) ?></strong></div>
            <div><span>تعداد اقساط</span><strong><?= fa($l['months']) ?></strong></div>
            <div><span>نرخ سالانه</span><strong><?= fa((float) $l['annual_rate_percent']) ?>٪</strong></div>
            <div><span>مجموع بازپرداخت</span><strong><?= money((int) $l['total_payable']) ?></strong></div>
            <div><span>کارمزد</span><strong><?= money((int) $l['fee_amount']) ?></strong></div>
            <div><span>ضامن‌ها</span><strong><?= fa($l['guarantors']) ?></strong></div>
        </div>
        <div class="repay">
            <h4>بازپرداخت‌ها</h4>
            <div class="info-cards">
                <div><span>اقساط پرداخت‌شده</span><strong><?= fa((int) $st['paid_n']) ?> از <?= fa((int) $st['n']) ?></strong></div>
                <div class="<?= (int) $st['overdue_n'] > 0 ? 'is-bad' : '' ?>"><span>اقساط معوق</span><strong><?= fa((int) $st['overdue_n']) ?></strong></div>
                <div><span>دیرکرد باقی‌مانده</span><strong><?= money((int) $st['fee_open']) ?></strong></div>
                <div><span>مجموع تخفیف</span><strong><?= money((int) $st['discount']) ?></strong></div>
                <div><span>مانده بدهی</span><strong><?= money((int) $st['remaining']) ?></strong></div>
                <div class="is-ok"><span>مبلغ تسویه‌شده</span><strong><?= money((int) $st['paid_sum']) ?></strong></div>
            </div>
            <?php if ($canPay && $l['status'] === 'active' && (int) $st['fee_open'] > 0): ?>
            <form class="disc-form" method="post" action="/loans/<?= $lid ?>/discount">
                <?= csrf_field() ?><input type="hidden" name="back" value="loans">
                <input class="input input--ltr" name="amount" placeholder="مبلغ تخفیف دیرکرد (ریال)" inputmode="numeric" data-money required aria-label="مبلغ تخفیف">
                <input class="input" name="note" placeholder="توضیح (اختیاری)" maxlength="120" aria-label="توضیح">
                <button class="btn btn--sm btn--c-edit" type="submit"><?= icon('check', 16) ?><span>ثبت تخفیف</span></button>
            </form>
            <?php endif; ?>
        </div>
        <div class="loan-card__btns">
            <a class="btn btn--sm btn--c-view" href="/loans/<?= $lid ?>/booklet" data-modal><?= icon('calendar', 16) ?><span>مشاهده اقساط و پرداخت</span></a>
            <a class="btn btn--sm btn--c-edit" href="/customers/<?= $id ?>/loans?tab=guarantees" data-modal><?= icon('shield', 16) ?><span>تضامین</span></a>
            <?php if ($l['status'] === 'active'): ?><a class="btn btn--sm btn--c-print" href="/loans/<?= $lid ?>/quote" data-modal><?= icon('clock', 16) ?><span>مشاهده مبلغ تسویه آتی</span></a><?php endif; ?>
            <a class="rbtn rbtn--print" href="/loans/<?= $lid ?>/print" target="_blank" rel="noopener" title="چاپ جدول اقساط" aria-label="چاپ"><?= icon('printer', 16) ?></a>
            <a class="rbtn rbtn--view" href="/loans/<?= $lid ?>/contract" title="قرارداد" aria-label="قرارداد"><?= icon('file-text', 16) ?></a>
            <a class="rbtn rbtn--ok" href="/customers/<?= $id ?>/loans?tab=sms" data-modal title="پیامک‌ها" aria-label="پیامک‌ها"><?= icon('mail', 16) ?></a>
            <?php if (!$l['locked'] && Auth::can('loans.create')): ?><a class="rbtn rbtn--edit" href="/loans/<?= $lid ?>/edit" title="ویرایش" aria-label="ویرایش"><?= icon('edit', 16) ?></a><?php endif; ?>
            <?php if ($l['status'] === 'active'): ?><a class="btn btn--sm btn--c-bad" href="/loans/<?= $lid ?>" title="فسخ پس از فعال‌سازی ممکن نیست؛ از «تسویه زودهنگام» در صفحه‌ی وام استفاده کنید"><?= icon('x', 16) ?><span>تسویه / فسخ</span></a><?php endif; ?>
        </div>
    </article>
    <?php endforeach; ?>

<?php elseif ($tab === 'requests'): ?>
    <?php if (!$rows): ?><p class="empty">درخواست وامی وجود ندارد.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th class="num">مبلغ</th><th>طرح</th><th>اقساط</th><th>وضعیت</th><th>ثبت</th><th>توضیح</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr>
        <td><?= fa($r['id']) ?></td><td class="num"><?= money((int) $r['principal']) ?></td><td><?= e($r['plan_name']) ?></td><td><?= fa($r['months']) ?></td>
        <td><?= status_badge('loan', $r['status']) ?></td><td><?= jdate($r['created_at']) ?></td><td><?= e((string) $r['decision_note']) ?></td>
        <td><div class="rbtns"><a class="rbtn rbtn--view" href="/loans/<?= (int) $r['id'] ?>" title="مشاهده" aria-label="مشاهده"><?= icon('eye', 16) ?></a></div></td>
    </tr><?php endforeach; ?></tbody></table></div>
    <?php endif; ?>
    <?php if ($limits): ?><h4>درخواست‌های تغییر سقف اعتبار</h4>
    <div class="table-wrap"><table class="table"><thead><tr><th class="num">سقف قبلی</th><th class="num">سقف جدید</th><th>وضعیت</th><th>تاریخ</th></tr></thead><tbody>
    <?php foreach ($limits as $r): ?><tr><td class="num"><?= money((int) $r['old_limit']) ?></td><td class="num"><?= money((int) $r['new_limit']) ?></td><td><?= e($r['status']) ?></td><td><?= jdate($r['created_at']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>

<?php elseif ($tab === 'transactions'): ?>
    <h4>کیف پول</h4>
    <?php if (!$wallet): ?><p class="empty">تراکنشی نیست.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>نوع</th><th class="num">مبلغ</th><th class="num">مانده</th><th>ثبت‌کننده</th><th>تاریخ</th></tr></thead><tbody>
    <?php foreach ($wallet as $r): ?><tr><td><?= e($wtype[$r['type']] ?? $r['type']) ?></td><td class="num <?= (int) $r['amount'] < 0 ? 'amount--neg' : 'amount--pos' ?>"><?= money(abs((int) $r['amount'])) ?></td><td class="num"><?= money((int) $r['balance_after']) ?></td><td><?= e((string) $r['by_name']) ?></td><td><?= jdate($r['created_at'], true) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    <h4>پرداخت اقساط</h4>
    <?php if (!$pays): ?><p class="empty">پرداختی نیست.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>وام</th><th>قسط</th><th class="num">مبلغ</th><th>روش</th><th>ثبت‌کننده</th><th>تاریخ</th></tr></thead><tbody>
    <?php foreach ($pays as $r): ?><tr><td>#<?= fa($r['loan_id']) ?></td><td><?= fa($r['seq']) ?></td><td class="num"><?= money((int) $r['amount']) ?></td><td><?= e($methodLbl[$r['method']] ?? $r['method']) ?></td><td><?= e((string) $r['by_name']) ?></td><td><?= jdate($r['created_at'], true) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>

<?php elseif ($tab === 'sms'): ?>
    <?php if (!$rows): ?><p class="empty">پیامکی ارسال نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>قالب</th><th>متن</th><th>وضعیت</th><th>تاریخ</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><?= e($r['template']) ?></td><td><?= e($r['body']) ?></td><td><?= e($r['status']) ?></td><td><?= jdate($r['created_at'], true) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    <?php if (Auth::can('customers.manage')): ?>
    <form class="disc-form" method="post" action="/customers/<?= $id ?>/sms">
        <?= csrf_field() ?>
        <input class="input" name="body" placeholder="متن پیامک دستی" maxlength="300" required aria-label="متن پیامک">
        <button class="btn btn--sm btn--c-edit" type="submit"><?= icon('mail', 16) ?><span>ارسال</span></button>
    </form>
    <?php endif; ?>

<?php elseif ($tab === 'tickets'): ?>
    <?php if (!$rows): ?><p class="empty">تیکتی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>#</th><th>موضوع</th><th>دسته</th><th>اولویت</th><th>وضعیت</th><th>تاریخ</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td><?= fa($r['id']) ?></td><td><?= e($r['subject']) ?></td><td><?= e($r['category']) ?></td><td><?= e($r['priority']) ?></td><td><?= e($r['status']) ?></td><td><?= jdate($r['created_at']) ?></td>
        <td><div class="rbtns"><a class="rbtn rbtn--view" href="/tickets/<?= (int) $r['id'] ?>" title="مشاهده" aria-label="مشاهده"><?= icon('eye', 16) ?></a></div></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>

<?php else: ?>
    <h4>ضامن‌های وام‌های این مشتری</h4>
    <?php if (!$rows): ?><p class="empty">ضامنی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>وام</th><th>ضامن</th><th>کد ملی</th><th>موبایل</th><th>نسبت</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td>#<?= fa($r['loan_id']) ?></td><td><?= e($r['full_name']) ?></td><td class="code"><?= fa($r['national_code']) ?></td><td class="code"><?= fa((string) $r['mobile']) ?></td><td><?= e((string) $r['relation']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
    <h4>وام‌هایی که این مشتری ضامن آن‌هاست</h4>
    <?php if (!$asGuarantor): ?><p class="empty">موردی نیست.</p><?php else: ?>
    <div class="table-wrap"><table class="table"><thead><tr><th>وام</th><th>وام‌گیرنده</th><th class="num">مبلغ</th><th>وضعیت</th></tr></thead><tbody>
    <?php foreach ($asGuarantor as $r): ?><tr><td>#<?= fa($r['loan_id']) ?></td><td><?= e($r['full_name']) ?></td><td class="num"><?= money((int) $r['principal']) ?></td><td><?= status_badge('loan', $r['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
<?php endif; ?>
</section>
