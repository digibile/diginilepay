<form class="card form loan-form" method="post" action="/loans/<?= (int) $loan['id'] ?>/update">
    <?= csrf_field() ?>
    <p class="hint">مشتری: <strong><?= e($loan['full_name']) ?></strong> — فقط طرح و مبلغ تا پیش از تأیید قابل ویرایش است؛ سیاست اعتباری دوباره بررسی می‌شود.</p>
    <div class="form-grid">
        <div class="field">
            <label for="plan_id">طرح تسهیلاتی</label>
            <select class="input" id="plan_id" name="plan_id" required>
                <?php foreach ($plans as $pl): ?>
                    <option value="<?= (int) $pl['id'] ?>" <?= (int) old('plan_id', (string) $loan['plan_id']) === (int) $pl['id'] ? 'selected' : '' ?>><?= e($pl['name']) ?> (<?= fa($pl['months']) ?> ماه، <?= fa((float) $pl['annual_rate_percent']) ?>٪، <?= num((int) $pl['min_amount']) ?>–<?= num((int) $pl['max_amount']) ?>)</option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="months">تعداد اقساط</label>
            <input class="input input--ltr" id="months" name="months" value="<?= e(old('months', (string) $loan['months'])) ?>" inputmode="numeric">
        </div>
        <div class="field">
            <label for="amount">مبلغ تسهیلات (ریال)</label>
            <input class="input input--ltr" id="amount" name="amount" value="<?= e(old('amount', (string) $loan['principal'])) ?>" inputmode="numeric" data-money required>
        </div>
    </div>
    <div class="form__actions">
        <button class="btn btn--primary" type="submit">ذخیره</button>
        <a class="btn btn--ghost" href="/loans/<?= (int) $loan['id'] ?>">بازگشت</a>
    </div>
</form>
