<section class="card jbook">
    <div class="card__head"><h2>دفتر روزنامه</h2><?= $tot['debit'] === $tot['credit'] ? badge('متوازن', 'ok') : badge('نامتوازن', 'bad') ?>
        <a class="btn btn--print btn--sm" href="#" data-print-page><?= icon('printer', 16) ?><span>چاپ</span></a></div>
    <p class="hint">همه‌ی اسناد قطعی بازه به ترتیب تاریخ و شماره‌ی سند؛ هر سند با ردیف‌هایش.</p>
    <?php \App\Core\View::partial('period-filter', ['action' => '/journal-book', 'from' => $from, 'to' => $to, 'errors' => $errors]); ?>
    <?php if (!$entries): ?><p class="empty">در این بازه سند قطعی وجود ندارد.</p><?php else: ?>
    <div class="table-wrap"><table class="table jbook__table">
        <thead><tr><th>سند</th><th>تاریخ</th><th>کد</th><th>حساب / شرح</th><th class="num">بدهکار</th><th class="num">بستانکار</th></tr></thead>
        <?php foreach ($entries as $e): $ls = $lines[(int) $e['id']] ?? []; $d = $c = 0; ?>
        <tbody class="jbook__doc">
            <tr class="jbook__head"><td><a href="/journal/<?= (int) $e['id'] ?>">#<?= (int) $e['entry_no'] ?></a></td><td><?= e(jdate($e['entry_date'])) ?></td><td colspan="4"><?= e($e['description']) ?><?= $e['reference'] ? ' · ' . e($e['reference']) : '' ?></td></tr>
            <?php foreach ($ls as $l): $d += (int) $l['debit']; $c += (int) $l['credit']; ?>
            <tr><td></td><td></td><td class="ltr"><?= e($l['code']) ?></td><td><?= e($l['name']) ?><?= $l['description'] ? ' — ' . e($l['description']) : '' ?></td><td class="num"><?= $l['debit'] ? num((int) $l['debit']) : '—' ?></td><td class="num"><?= $l['credit'] ? num((int) $l['credit']) : '—' ?></td></tr>
            <?php endforeach; ?>
            <tr class="jbook__sum"><td colspan="4">جمع سند</td><td class="num"><?= num($d) ?></td><td class="num"><?= num($c) ?></td></tr>
        </tbody>
        <?php endforeach; ?>
        <tfoot><tr><th colspan="4">جمع کل دفتر روزنامه</th><th class="num"><?= num($tot['debit']) ?></th><th class="num"><?= num($tot['credit']) ?></th></tr></tfoot>
    </table></div>
    <?php endif; ?>
</section>
