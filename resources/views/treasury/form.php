<?php use App\Modules\Finance\TreasuryController as T; ?>
<form class="card form" method="post" action="/treasury">
    <?= csrf_field() ?><input type="hidden" name="kind" value="<?= e($kind) ?>">
    <div class="card__head"><h2>ثبت <?= e(T::KINDS[$kind]) ?></h2></div>
    <div class="form-grid">
        <div class="field"><label for="doc_date">تاریخ (شمسی)</label><input class="input input--ltr" id="doc_date" name="doc_date" value="<?= e(old('doc_date', \App\Core\Jalali::format(date('Y-m-d')))) ?>" placeholder="1405/08/10" required></div>
        <div class="field"><label for="party"><?= $kind === 'receipt' ? 'دریافت از (پرداخت‌کننده)' : 'پرداخت به (دریافت‌کننده)' ?></label><input class="input" id="party" name="party" value="<?= e(old('party')) ?>" maxlength="150" required></div>
        <div class="field"><label for="method">روش</label><select class="input" id="method" name="method"><?php foreach (T::METHODS as $k => $l): ?><option value="<?= e($k) ?>" <?= old('method', 'cash') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="amount">مبلغ (ریال)</label><input class="input input--ltr" id="amount" name="amount" value="<?= e(old('amount')) ?>" inputmode="numeric" data-money required></div>
        <div class="field"><label for="cash_account_id">صندوق / بانک</label><select class="input" id="cash_account_id" name="cash_account_id" required>
            <?php foreach ($accounts as $a): if ($a['type'] !== 'asset') { continue; } ?><option value="<?= (int) $a['id'] ?>" <?= old('cash_account_id', '') === (string) $a['id'] || (old('cash_account_id', '') === '' && $a['code'] === '1101') ? 'selected' : '' ?>><?= e($a['code']) ?> · <?= e($a['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="counter_account_id">حساب مقابل (<?= $kind === 'receipt' ? 'بستانکار' : 'بدهکار' ?>)</label><select class="input" id="counter_account_id" name="counter_account_id" required><option value="">انتخاب کنید</option>
            <?php foreach ($accounts as $a): ?><option value="<?= (int) $a['id'] ?>" <?= old('counter_account_id') === (string) $a['id'] ? 'selected' : '' ?>><?= e($a['code']) ?> · <?= e($a['name']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="reference">مرجع / شماره پیگیری</label><input class="input input--ltr" id="reference" name="reference" value="<?= e(old('reference')) ?>" maxlength="60"></div>
        <div class="field field--wide"><label for="description">شرح</label><input class="input" id="description" name="description" value="<?= e(old('description')) ?>" maxlength="250"></div>
    </div>
    <p class="hint">با ثبت، سند حسابداری قطعی صادر می‌شود: <?= $kind === 'receipt' ? 'بدهکار صندوق/بانک، بستانکار حساب مقابل' : 'بدهکار حساب مقابل، بستانکار صندوق/بانک' ?>. اصلاح بعدی فقط با ابطال و ثبت مجدد ممکن است.</p>
    <div class="form__actions"><button class="btn btn--primary" type="submit"><?= icon('check', 18) ?><span>ثبت و صدور سند</span></button><a class="btn btn--ghost" href="/treasury">انصراف</a></div>
</form>
