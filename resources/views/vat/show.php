<?php use App\Modules\Finance\VatController as V; use App\Core\Auth; ?>
<section class="card">
    <div class="card__head"><h2>فاکتور <?= e(V::KINDS[$v['kind']]) ?> شماره <?= (int) $v['inv_no'] ?></h2><?= $v['status'] === 'posted' ? badge('ثبت‌شده', 'ok') : badge('باطل', 'bad') ?>
        <a class="btn btn--c-print btn--sm" href="/vat/<?= (int) $v['id'] ?>/print" target="_blank" rel="noopener"><?= icon('printer', 16) ?><span>چاپ</span></a>
        <?php \App\Core\View::partial('edit-btn', ['type' => 'vat_invoice', 'row' => $v, 'href' => '/vat/' . (int) $v['id'], 'perm' => 'accounting.post', 'size' => 'sm']); ?></div>
    <dl class="journal-facts">
        <div><dt>تاریخ</dt><dd><?= e(jdate($v['inv_date'])) ?></dd></div>
        <div><dt>طرف حساب</dt><dd><?= e($v['party']) ?></dd></div>
        <div><dt>کد اقتصادی</dt><dd><?= e((string) ($v['economic_code'] ?? '—')) ?></dd></div>
        <div><dt>مبلغ قبل از مالیات</dt><dd><?= money((int) $v['base_amount']) ?></dd></div>
        <div><dt>نرخ</dt><dd><?= (int) $v['rate_percent'] ?>٪</dd></div>
        <div><dt>مالیات</dt><dd><?= money((int) $v['vat_amount']) ?></dd></div>
        <div><dt>جمع کل</dt><dd><?= money((int) $v['total_amount']) ?></dd></div>
        <div><dt>حساب <?= $v['kind'] === 'sale' ? 'درآمد' : 'هزینه' ?></dt><dd><?= e($base['code'] . ' · ' . $base['name']) ?></dd></div>
        <div><dt>حساب مقابل</dt><dd><?= e($counter['code'] . ' · ' . $counter['name']) ?></dd></div>
        <div><dt>حساب مالیات</dt><dd><?= e($vatAcc['code'] . ' · ' . $vatAcc['name']) ?></dd></div>
        <div><dt>شرح</dt><dd><?= e((string) ($v['description'] ?? '—')) ?></dd></div>
        <div><dt>سند حسابداری</dt><dd><?= $entry ? '<a href="/journal/' . (int) $entry['id'] . '">#' . (int) $entry['entry_no'] . '</a>' : '—' ?></dd></div>
        <?php if ($cancelEntry): ?><div><dt>سند ابطال</dt><dd><a href="/journal/<?= (int) $cancelEntry['id'] ?>">#<?= (int) $cancelEntry['entry_no'] ?></a></dd></div><?php endif; ?>
    </dl>
    <?php if ($v['status'] === 'posted' && Auth::can('accounting.post')): ?>
    <form method="post" action="/vat/<?= (int) $v['id'] ?>/cancel" data-confirm="فاکتور باطل شود؟ سند معکوس صادر می‌شود."><?= csrf_field() ?><button class="btn btn--danger btn--sm" type="submit"><?= icon('x', 16) ?><span>ابطال فاکتور</span></button></form>
    <?php endif; ?>
</section>
