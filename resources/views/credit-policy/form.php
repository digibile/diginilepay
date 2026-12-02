<?php /** @var array $p */ ?>
<section class="card">
    <div class="card__head"><h2>سیاست اعتباری شرکت</h2></div>
    <p class="hint">این قوانین هنگام ثبت درخواست تسهیلات، ثبت سفارش اقساطی و تأیید تسهیلات بررسی می‌شوند. مقدار 0 (یا 100٪ برای سهم از سقف) یعنی محدودیت غیرفعال است. تغییر سیاست روی تسهیلات فعال اثری ندارد.</p>
    <form class="form" method="post" action="/credit-policy"><?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label for="p1">حداکثر تسهیلات هم‌زمان هر مشتری</label><input class="input" id="p1" name="max_active_loans" inputmode="numeric" value="<?= e(old('max_active_loans', (string) $p['max_active_loans'])) ?>"><small class="muted">فعال + در انتظار؛ 0 = نامحدود</small></div>
            <div class="field"><label for="p2">مسدودسازی با قسط معوق بیش از (روز)</label><input class="input" id="p2" name="block_overdue_days" inputmode="numeric" value="<?= e(old('block_overdue_days', (string) $p['block_overdue_days'])) ?>"><small class="muted">0 = غیرفعال</small></div>
            <div class="field"><label for="p3">حداکثر سهم هر تسهیلات از سقف اعتبار (٪)</label><input class="input" id="p3" name="max_pct_of_limit" inputmode="numeric" value="<?= e(old('max_pct_of_limit', (string) $p['max_pct_of_limit'])) ?>"><small class="muted">1 تا 100</small></div>
            <div class="field"><label for="p4">ضامن اجباری برای مبالغ بیشتر از (ریال)</label><input class="input" id="p4" name="guarantor_above" inputmode="numeric" value="<?= e(old('guarantor_above', (string) $p['guarantor_above'])) ?>"><small class="muted">0 = غیرفعال؛ هنگام تأیید بررسی می‌شود</small></div>
            <div class="field"><label for="p5">افزایش سقف اعتبار بیشتر از (ریال) نیازمند تأیید کاربر دوم</label><input class="input" id="p5" name="limit_approval_above" inputmode="numeric" value="<?= e(old('limit_approval_above', (string) ($p['limit_approval_above'] ?? 0))) ?>"><small class="muted">0 = بدون تأیید؛ ثبت‌کننده نمی‌تواند خودش تأیید کند</small></div>
            <div class="field field--wide"><label class="check"><input type="checkbox" name="require_docs" value="1"<?= (int) $p['require_docs'] === 1 ? ' checked' : '' ?>> تأیید تسهیلات فقط با «کارت ملی» تأییدشده‌ی مشتری مجاز باشد (بخش «بررسی مدارک»)</label></div>
            <fieldset class="field field--wide"><legend>مدارک الزامی (وقتی گزینه‌ی بالا فعال است، همه‌ی موارد انتخاب‌شده باید «تأییدشده» باشند)</legend>
                <?php $reqSel = array_map('trim', explode(',', (string) ($p['required_docs'] ?? 'national_card'))); foreach (\App\Services\DocumentService::TYPES as $k => $l): ?>
                <label class="check"><input type="checkbox" name="required_docs[]" value="<?= e($k) ?>"<?= in_array($k, $reqSel, true) ? ' checked' : '' ?>> <?= e($l) ?></label>
                <?php endforeach; ?></fieldset>
        </div>
        <button class="btn btn--primary" type="submit">ذخیره‌ی سیاست</button>
    </form>
</section>
