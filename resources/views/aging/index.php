<?php use App\Modules\Finance\AgingController as A; use App\Core\Jalali;
$table = static function (string $title, array $list, array $tot) { ?>
    <section class="card">
        <div class="card__head"><h2><?= e($title) ?></h2></div>
        <?php if (!$list): ?><p class="empty">موردی وجود ندارد.</p><?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><th>طرف‌حساب</th><?php foreach (A::BUCKETS as $l): ?><th class="num"><?= e($l) ?></th><?php endforeach; ?><th class="num">جمع</th></tr></thead>
            <tbody><?php foreach ($list as $r): ?>
                <tr><td><?= $r['url'] ? '<a href="' . e($r['url']) . '">' . e($r['party']) . '</a>' : e($r['party']) ?></td>
                    <?php foreach (A::BUCKETS as $k => $_): ?><td class="num <?= $k === 'd90p' && $r[$k] > 0 ? 'neg' : '' ?>"><?= $r[$k] > 0 ? money($r[$k]) : '—' ?></td><?php endforeach; ?>
                    <td class="num"><strong><?= money($r['total']) ?></strong></td></tr>
            <?php endforeach; ?></tbody>
            <tfoot><tr><th>جمع</th><?php foreach (A::BUCKETS as $k => $_): ?><th class="num"><?= money($tot[$k]) ?></th><?php endforeach; ?><th class="num"><?= money($tot['total']) ?></th></tr></tfoot>
        </table></div>
        <?php endif; ?>
    </section>
<?php }; ?>
<section class="card">
    <div class="card__head"><h2>سن مطالبات و بدهی‌ها</h2><button class="btn btn--c-print btn--sm" type="button" data-print><?= icon('printer', 16) ?><span>چاپ</span></button></div>
    <form class="period-bar" method="get" action="/aging"><div class="field"><label for="as_of">تا تاریخ (شمسی)</label><input class="input input--ltr input--sm" id="as_of" name="as_of" value="<?= e(Jalali::format($asOf)) ?>"></div><button class="btn btn--primary btn--sm" type="submit"><?= icon('search', 16) ?><span>نمایش</span></button></form>
    <p class="hint">مانده‌ی اقساط تسهیلات فعال (به تفکیک مشتری) و چک‌های در جریان (دریافتی در دست/خوابانده‌شده، و صادره‌ی وصول‌نشده) بر اساس روزهای گذشته از سررسید تا تاریخ انتخابی.</p>
</section>
<?php $table('مطالبات (دریافتنی‌ها)', $recv, $totR); $table('بدهی‌ها (پرداختنی‌ها)', $pay, $totP); ?>
