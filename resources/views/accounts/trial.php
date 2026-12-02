<?php use App\Services\Accounting;
/** @var int $cols */
$dc = static function (int $v): string { return $v === 0 ? '—' : num(abs($v)); };
$bal = $tot['debit'] === $tot['credit'] && $tot['open'] === 0 && $tot['close'] === 0;
$qs = static fn (int $c): string => '/trial-balance?cols=' . $c . '&from=' . rawurlencode($from) . '&to=' . rawurlencode($to);
$types = [2 => 'دوستونی', 4 => 'چهارستونی', 6 => 'شش‌ستونی', 8 => 'هشت‌ستونی'];
/** ستون‌های هر نوع تراز: [عنوان گروه, تابع مقدار بدهکار, تابع مقدار بستانکار] */
$op = static fn (array $n): array => [max(0, $n['open']), max(0, -$n['open'])];
$tr = static fn (array $n): array => [$n['debit'], $n['credit']];
$cu = static fn (array $n): array => [max(0, $n['open']) + $n['debit'], max(0, -$n['open']) + $n['credit']];
$cl = static fn (array $n): array => [max(0, $n['close']), max(0, -$n['close'])];
$groups = match ($cols) {
    2 => [['مانده', $cl]],
    4 => [['گردش دوره', $tr], ['مانده پایان دوره', $cl]],
    6 => [['مانده اول دوره', $op], ['گردش دوره', $tr], ['مانده پایان دوره', $cl]],
    default => [['مانده اول دوره', $op], ['گردش دوره', $tr], ['گردش تجمعی', $cu], ['مانده پایان دوره', $cl]],
};
$totRow = ['open' => $tot['open'], 'debit' => $tot['debit'], 'credit' => $tot['credit'], 'close' => $tot['close']];
?>
<section class="card trial">
    <div class="card__head"><h2>تراز آزمایشی <?= e($types[$cols]) ?></h2><?= $bal ? badge('متوازن', 'ok') : badge('نامتوازن', 'bad') ?>
        <a class="btn btn--print btn--sm" href="#" data-print-page><?= icon('printer', 16) ?><span>چاپ</span></a></div>
    <nav class="tabs trial__types" aria-label="نوع تراز">
        <?php foreach ($types as $c => $label): ?><a class="tabs__link<?= $cols === $c ? ' is-active' : '' ?>" href="<?= e($qs($c)) ?>"><?= e($label) ?></a><?php endforeach; ?>
    </nav>
    <?php \App\Core\View::partial('period-filter', ['action' => '/trial-balance', 'from' => $from, 'to' => $to, 'errors' => $errors, 'hidden' => ['cols' => $cols]]); ?>
    <div class="table-wrap"><table class="table tree trial__table">
        <thead>
            <tr><th rowspan="2">کد</th><th rowspan="2">حساب</th><?php foreach ($groups as [$gt]): ?><th colspan="2" class="trial__grp"><?= e($gt) ?></th><?php endforeach; ?></tr>
            <tr><?php foreach ($groups as $_): ?><th class="num">بدهکار</th><th class="num">بستانکار</th><?php endforeach; ?></tr>
        </thead>
        <tbody><?php foreach ($tree as $n): ?>
            <tr class="<?= $n['kids'] > 0 ? 'tree__group' : '' ?>">
                <td class="ltr"><?= fa($n['code']) ?></td>
                <td><span class="tree__indent tree__indent--<?= min(3, (int) $n['depth']) ?>"></span><a href="/accounts/<?= (int) $n['id'] ?>?from=<?= e($from) ?>&amp;to=<?= e($to) ?>"><?= e($n['name']) ?></a></td>
                <?php foreach ($groups as [, $fn]): [$d, $c] = $fn($n); ?><td class="num"><?= $dc($d) ?></td><td class="num"><?= $dc($c) ?></td><?php endforeach; ?>
            </tr>
        <?php endforeach; ?></tbody>
        <tfoot><tr><th colspan="2">جمع (حساب‌های سطح آخر)</th>
            <?php foreach ($groups as [, $fn]): [$d, $c] = $fn($totRow); ?><th class="num"><?= num($d) ?></th><th class="num"><?= num($c) ?></th><?php endforeach; ?></tr></tfoot>
    </table></div>
</section>
