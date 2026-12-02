<?php use App\Modules\Finance\TreasuryController as T; use App\Core\Auth; ?>
<section class="card">
    <div class="card__head"><h2><?= e(T::KINDS[$t['kind']]) ?> شماره <?= (int) $t['doc_no'] ?></h2><?= $t['status'] === 'posted' ? badge('ثبت‌شده', 'ok') : badge('باطل', 'bad') ?>
        <a class="btn btn--c-print btn--sm" href="/treasury/<?= (int) $t['id'] ?>/print" target="_blank" rel="noopener"><?= icon('printer', 16) ?><span>چاپ رسید</span></a>
        <?php \App\Core\View::partial('edit-btn', ['type' => 'treasury', 'row' => $t, 'href' => '/treasury/' . (int) $t['id'], 'perm' => 'accounting.post', 'size' => 'sm']); ?></div>
    <dl class="journal-facts">
        <div><dt>تاریخ</dt><dd><?= e(jdate($t['doc_date'])) ?></dd></div>
        <div><dt>طرف حساب</dt><dd><?= e($t['party']) ?></dd></div>
        <div><dt>روش</dt><dd><?= e(T::METHODS[$t['method']] ?? $t['method']) ?></dd></div>
        <div><dt>مبلغ</dt><dd><?= money((int) $t['amount']) ?></dd></div>
        <div><dt>صندوق/بانک</dt><dd><a href="/accounts/<?= (int) $cash['id'] ?>"><?= e($cash['code'] . ' · ' . $cash['name']) ?></a></dd></div>
        <div><dt>حساب مقابل</dt><dd><a href="/accounts/<?= (int) $counter['id'] ?>"><?= e($counter['code'] . ' · ' . $counter['name']) ?></a></dd></div>
        <div><dt>مرجع</dt><dd><?= e((string) ($t['reference'] ?? '—')) ?></dd></div>
        <div><dt>شرح</dt><dd><?= e((string) ($t['description'] ?? '—')) ?></dd></div>
        <div><dt>سند حسابداری</dt><dd><?= $entry ? '<a href="/journal/' . (int) $entry['id'] . '">#' . (int) $entry['entry_no'] . '</a>' : '—' ?></dd></div>
        <?php if ($cancelEntry): ?><div><dt>سند ابطال</dt><dd><a href="/journal/<?= (int) $cancelEntry['id'] ?>">#<?= (int) $cancelEntry['entry_no'] ?></a></dd></div><?php endif; ?>
    </dl>
    <?php if ($t['status'] === 'posted' && Auth::can('accounting.post')): ?>
    <form method="post" action="/treasury/<?= (int) $t['id'] ?>/cancel" data-confirm="سند ابطال شود؟ سند حسابداری معکوس صادر می‌شود."><?= csrf_field() ?><button class="btn btn--danger btn--sm" type="submit"><?= icon('x', 16) ?><span>ابطال سند</span></button></form>
    <?php endif; ?>
</section>
