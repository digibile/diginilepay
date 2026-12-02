<?php use App\Core\Auth; use App\Core\Jalali;
$pct = static fn (int $b, int $x) => $b > 0 ? (int) round($x * 100 / $b) : null; ?>
<section class="card">
    <div class="card__head"><h2>بودجه و عملکرد — <?= e($fy['title']) ?></h2>
        <button class="btn btn--c-print btn--sm" type="button" data-print><?= icon('printer', 16) ?><span>چاپ</span></button>
        <?php if (Auth::can('accounting.post') && $fy['status'] === 'open'): ?><a class="btn btn--c-edit btn--sm" href="/budget/edit?fy=<?= (int) $fy['id'] ?>"><?= icon('edit', 16) ?><span>ورود/ویرایش بودجه</span></a><?php endif; ?></div>
    <form class="period-bar" method="get" action="/budget"><div class="field"><label for="fy">سال مالی</label><select class="input input--sm" id="fy" name="fy"><?php foreach ($years as $y): ?><option value="<?= (int) $y['id'] ?>" <?= (int) $y['id'] === (int) $fy['id'] ? 'selected' : '' ?>><?= e($y['title']) ?></option><?php endforeach; ?></select></div><button class="btn btn--primary btn--sm" type="submit"><span>نمایش</span></button></form>
    <?php if (!$rows): ?><p class="empty">برای این سال مالی بودجه یا عملکردی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>کد</th><th>حساب</th><th class="num">بودجه</th><th class="num">عملکرد</th><th class="num">مانده/انحراف</th><th>تحقق</th></tr></thead>
        <tbody>
        <?php $cur = ''; foreach ($rows as $r): $a = $r['a'];
            if ($cur !== $a['type']): $cur = $a['type']; ?><tr class="is-group"><th colspan="6"><?= $cur === 'revenue' ? 'درآمدها' : 'هزینه‌ها' ?></th></tr><?php endif;
            $p = $pct($r['budget'], $r['actual']); $dev = $r['budget'] - $r['actual'];
            $bad = $a['type'] === 'expense' ? $r['actual'] > $r['budget'] : false; ?>
            <tr><td><?= e($a['code']) ?></td><td><a href="/accounts/<?= (int) $a['id'] ?>"><?= e($a['name']) ?></a></td>
                <td class="num"><?= money($r['budget']) ?></td><td class="num"><?= money($r['actual']) ?></td>
                <td class="num <?= $bad ? 'neg' : '' ?>"><?= money($dev) ?></td>
                <td><?= $p === null ? '—' : badge($p . '%', $bad ? 'bad' : ($p >= 100 ? 'ok' : 'warn')) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr><th colspan="2">جمع درآمد</th><th class="num"><?= money($tot['revenue'][0]) ?></th><th class="num"><?= money($tot['revenue'][1]) ?></th><th class="num"><?= money($tot['revenue'][0] - $tot['revenue'][1]) ?></th><th></th></tr>
            <tr><th colspan="2">جمع هزینه</th><th class="num"><?= money($tot['expense'][0]) ?></th><th class="num"><?= money($tot['expense'][1]) ?></th><th class="num"><?= money($tot['expense'][0] - $tot['expense'][1]) ?></th><th></th></tr>
            <tr><th colspan="2">سود (درآمد − هزینه)</th><th class="num"><?= money($tot['revenue'][0] - $tot['expense'][0]) ?></th><th class="num"><?= money($tot['revenue'][1] - $tot['expense'][1]) ?></th><th></th><th></th></tr>
        </tfoot>
    </table></div>
    <p class="hint">عملکرد از اسناد قطعی همین سال مالی محاسبه می‌شود. «مانده/انحراف» = بودجه − عملکرد؛ برای هزینه‌ها مقدار منفی یعنی فراتر از بودجه.</p>
    <?php endif; ?>
</section>
