<?php use App\Core\Jalali; ?>
<form class="card form" method="post" action="/budget/edit?fy=<?= (int) $fy['id'] ?>">
    <?= csrf_field() ?>
    <div class="card__head"><h2>ورود بودجه — <?= e($fy['title']) ?></h2></div>
    <p class="hint">مبلغ هر ماه را به ریال وارد کنید؛ خالی یعنی بودجه‌ی صفر. ماه‌ها از شروع سال مالی شمرده می‌شوند.</p>
    <div class="table-wrap"><table class="table budget-grid">
        <thead><tr><th>حساب</th><?php foreach (Jalali::MONTHS as $mn): ?><th><?= e($mn) ?></th><?php endforeach; ?></tr></thead>
        <tbody>
        <?php $cur = ''; foreach ($accounts as $a):
            if ($cur !== $a['type']): $cur = $a['type']; ?><tr class="is-group"><th colspan="13"><?= $cur === 'revenue' ? 'درآمدها' : 'هزینه‌ها' ?></th></tr><?php endif; ?>
            <tr><td class="nowrap"><?= e($a['code']) ?> · <?= e($a['name']) ?></td>
            <?php for ($m = 1; $m <= 12; $m++): $v = $budget[$a['id']][$m] ?? ''; ?>
                <td><input class="input input--ltr input--sm" name="b[<?= (int) $a['id'] ?>][<?= $m ?>]" value="<?= $v === '' ? '' : e((string) $v) ?>" inputmode="numeric" aria-label="<?= e($a['name'] . ' ' . Jalali::MONTHS[$m - 1]) ?>"></td>
            <?php endfor; ?></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <div class="form__actions"><button class="btn btn--primary" type="submit"><?= icon('check', 18) ?><span>ذخیره بودجه</span></button><a class="btn btn--ghost" href="/budget?fy=<?= (int) $fy['id'] ?>">انصراف</a></div>
</form>
