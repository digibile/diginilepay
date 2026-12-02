<?php use App\Modules\Finance\VatController as V; $sale = $kind === 'sale'; ?>
<form class="card form" method="post" action="/vat">
    <?= csrf_field() ?><input type="hidden" name="kind" value="<?= e($kind) ?>">
    <div class="card__head"><h2>فاکتور <?= e(V::KINDS[$kind]) ?></h2></div>
    <div class="form-grid">
        <div class="field"><label for="inv_date">تاریخ (شمسی)</label><input class="input input--ltr" id="inv_date" name="inv_date" value="<?= e(old('inv_date', \App\Core\Jalali::format(date('Y-m-d')))) ?>" required></div>
        <div class="field"><label for="party"><?= $sale ? 'خریدار' : 'فروشنده' ?></label><input class="input" id="party" name="party" value="<?= e(old('party')) ?>" maxlength="150" required></div>
        <div class="field"><label for="economic_code">کد اقتصادی / شناسه ملی</label><input class="input input--ltr" id="economic_code" name="economic_code" value="<?= e(old('economic_code')) ?>" inputmode="numeric" maxlength="14"></div>
        <div class="field"><label for="base_amount">مبلغ قبل از مالیات (ریال)</label><input class="input input--ltr" id="base_amount" name="base_amount" value="<?= e(old('base_amount')) ?>" inputmode="numeric" data-money required></div>
        <div class="field"><label for="rate_percent">نرخ مالیات (٪)</label><input class="input input--ltr" id="rate_percent" name="rate_percent" value="<?= e(old('rate_percent', '10')) ?>" inputmode="numeric" required></div>
        <div class="field"><label for="base_account_id"><?= $sale ? 'حساب درآمد' : 'حساب هزینه' ?></label><select class="input" id="base_account_id" name="base_account_id" required><?php foreach ($accounts as $a): if ($a['type'] !== ($sale ? 'revenue' : 'expense')) { continue; } ?><option value="<?= (int) $a['id'] ?>" <?= old('base_account_id') === (string) $a['id'] ? 'selected' : '' ?>><?= e($a['code'] . ' · ' . $a['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="counter_account_id"><?= $sale ? 'حساب مقابل (دریافتنی/صندوق/بانک)' : 'حساب مقابل (پرداختنی/صندوق/بانک)' ?></label><select class="input" id="counter_account_id" name="counter_account_id" required><?php foreach ($accounts as $a): if (!in_array($a['type'], ['asset', 'liability'], true)) { continue; } ?><option value="<?= (int) $a['id'] ?>" <?= old('counter_account_id') === (string) $a['id'] ? 'selected' : '' ?>><?= e($a['code'] . ' · ' . $a['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field field--wide"><label for="description">شرح</label><input class="input" id="description" name="description" value="<?= e(old('description')) ?>" maxlength="250"></div>
    </div>
    <p class="hint"><?= $sale ? 'سند: بدهکار حساب مقابل به جمع کل، بستانکار درآمد و بستانکار مالیات فروش (حساب 2301).' : 'سند: بدهکار هزینه و بدهکار مالیات خرید (حساب 1301)، بستانکار حساب مقابل به جمع کل.' ?> مالیات = مبلغ × نرخ، گرد‌شده به ریال. اصلاح فقط با ابطال و ثبت مجدد.</p>
    <div class="form__actions"><button class="btn btn--primary" type="submit"><?= icon('check', 18) ?><span>ثبت و صدور سند</span></button><a class="btn btn--ghost" href="/vat">انصراف</a></div>
</form>
