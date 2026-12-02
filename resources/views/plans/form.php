<?php
$isEdit = $plan !== null;
$action = $isEdit ? '/plans/' . (int) $plan['id'] : '/plans';
$val = static fn (string $k, string $d = '') => old($k, $isEdit ? (string) ($plan[$k] ?? $d) : $d);
$active = old('name') !== '' ? old('is_active') === '1' : (!$isEdit || (int) $plan['is_active'] === 1);
?>
<?php
$chk = static fn (string $k, int $d) => old('name') !== '' ? old($k) === '1' : ($isEdit ? (int) ($plan[$k] ?? $d) === 1 : $d === 1);
$mode = $val('months_mode', 'fixed');
$f = static function (string $id, string $label, string $v, array $o = []) {
    $cls = 'input' . (($o['ltr'] ?? true) ? ' input--ltr' : '');
    return '<div class="field"><label for="' . $id . '">' . $label . '</label><input class="' . $cls . '" id="' . $id . '" name="' . $id . '" value="' . e($v) . '"'
        . (isset($o['mode']) ? ' inputmode="' . $o['mode'] . '"' : '') . (!empty($o['money']) ? ' data-money' : '') . (!empty($o['req']) ? ' required' : '') . '>'
        . (isset($o['hint']) ? '<small class="hint">' . $o['hint'] . '</small>' : '') . '</div>';
};
?>
<form class="card form plan-form" method="post" action="<?= e($action) ?>" data-tabs>
    <?= csrf_field() ?>
    <div class="tabs" role="tablist">
        <button class="tabs__btn is-active" type="button" role="tab" data-tab="main">مشخصات وام</button>
        <button class="tabs__btn" type="button" role="tab" data-tab="info">اطلاعات طرح</button>
        <button class="tabs__btn" type="button" role="tab" data-tab="docs">مدارک لازم</button>
        <button class="tabs__btn" type="button" role="tab" data-tab="agent">مدارک لازم نماینده</button>
        <button class="tabs__btn" type="button" role="tab" data-tab="share">سهم طرف حساب‌ها</button>
        <button class="tabs__btn" type="button" role="tab" data-tab="applicant">شرایط متقاضی</button>
    </div>

    <div class="tabs__pane" data-pane="main">
        <div class="form-grid">
            <?= $f('name', 'عنوان طرح', $val('name'), ['ltr' => false, 'req' => true]) ?>
            <div class="field">
                <label for="interest_method">نحوه‌ی محاسبه‌ی سود</label>
                <select class="input" id="interest_method" name="interest_method">
                    <?php foreach (['monthly' => 'سود ماهانه (اقساط مساوی)', 'annual' => 'سود سالانه'] as $k => $l): ?><option value="<?= $k ?>" <?= $val('interest_method', 'monthly') === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
                </select>
                <small class="hint">محاسبه‌ی اقساط همیشه به‌صورت اقساط مساوی ماهانه با نرخ سالانه‌ی بالا انجام می‌شود؛ این گزینه برای ثبت سیاست طرح است.</small>
            </div>
            <?= $f('annual_rate_percent', 'درصد بهره‌ی سالانه (٪)', $val('annual_rate_percent'), ['mode' => 'decimal', 'req' => true]) ?>
            <?= $f('fee_percent', 'کارمزد (٪ از اصل)', $val('fee_percent', '0'), ['mode' => 'decimal']) ?>
            <?= $f('late_fee_daily_percent', 'ضریب دیرکرد روزانه (٪ از باقی‌مانده قسط)', $val('late_fee_daily_percent', '0'), ['mode' => 'decimal', 'hint' => 'بین ۰ تا ۵ درصد؛ تسهیلات جدید همین مقدار را می‌گیرند.']) ?>
            <?= $f('early_daily_percent', 'ضریب زودکرد روزانه (٪)', $val('early_daily_percent', '0'), ['mode' => 'decimal', 'hint' => 'سیاست طرح؛ در تسویه‌ی زودهنگام سود اقساط آینده بخشوده می‌شود.']) ?>
            <?= $f('min_amount', 'حداقل مبلغ وام (ریال)', $val('min_amount'), ['mode' => 'numeric', 'money' => true, 'req' => true]) ?>
            <?= $f('max_amount', 'سقف مبلغ وام (ریال)', $val('max_amount'), ['mode' => 'numeric', 'money' => true, 'req' => true]) ?>
            <?= $f('min_gap_days', 'حداقل فاصله بین اقساط (روز)', $val('min_gap_days', '0'), ['mode' => 'numeric', 'hint' => 'اقساط ماهانه‌اند؛ اگر این عدد از فاصله‌ی ماهانه بیشتر باشد، سررسیدها به‌اندازه‌ی لازم عقب می‌روند (مبلغ اقساط تغییر نمی‌کند).']) ?>
            <?= $f('life_insurance_percent', 'درصد بیمه عمر مانده بدهکار (٪)', $val('life_insurance_percent', '0'), ['mode' => 'decimal', 'hint' => 'درصدی از اصل تسهیلات؛ به‌عنوان حق‌بیمه روی تسهیلات و قرارداد ثبت می‌شود ({insurance}). جداگانه وصول یا سند حسابداری نمی‌شود.']) ?>
        </div>
        <fieldset class="radios">
            <legend>دوره‌های بازپرداخت مجاز</legend>
            <?= $f('months', 'تعداد اقساط پیش‌فرض (ماه)', $val('months'), ['mode' => 'numeric', 'req' => true]) ?>
            <?php foreach (\App\Services\PlanRules::MODES as $k => $l): ?>
                <label class="check"><input type="radio" name="months_mode" value="<?= $k ?>" <?= $mode === $k ? 'checked' : '' ?>><span><?= e($l) ?></span></label>
            <?php endforeach; ?>
            <div class="form-grid">
                <?= $f('months_max', 'حداکثر تعداد ماه (برای حالت «حداکثر تا»)', $val('months_max', '0') === '0' ? '' : $val('months_max'), ['mode' => 'numeric']) ?>
                <?= $f('months_list', 'ماه‌های مجاز (برای حالت «تعیین ماه‌ها»؛ مثلاً 6، 12، 18)', $val('months_list'), ['hint' => 'در ثبت تسهیلات، «تعداد اقساط» باید در این دوره‌ها باشد.']) ?>
            </div>
        </fieldset>
    </div>

    <div class="tabs__pane" data-pane="info" hidden>
        <label class="check"><input type="checkbox" name="remind_sms" value="1" <?= $chk('remind_sms', 1) ? 'checked' : '' ?>><span>پیامک یادآوری اقساط این طرح ارسال شود</span></label>
        <label class="check"><input type="checkbox" name="show_overdue" value="1" <?= $chk('show_overdue', 1) ? 'checked' : '' ?>><span>اقساط معوق این طرح در «لیست معوق» نمایش داده شود</span></label>
        <?php if (!$isEdit): ?><label class="check"><input type="checkbox" name="is_active" value="1" <?= $active ? 'checked' : '' ?>><span>طرح فعال است</span></label>
        <?php else: ?><p class="hint">وضعیت طرح از پنل پایین صفحه (با ثبت دلیل) تغییر می‌کند. تغییر شرایط روی تسهیلات قبلی اثر ندارد.</p><?php endif; ?>
    </div>

    <div class="tabs__pane" data-pane="docs" hidden>
        <div class="field"><label for="required_docs">مدارک لازم از متقاضی (هر مورد در یک خط)</label>
            <textarea class="input" id="required_docs" name="required_docs" rows="6" maxlength="2000"><?= e($val('required_docs')) ?></textarea></div>
            <?php \App\Core\View::partial('ai-assist', ['target' => '#required_docs', 'purpose' => 'plan_docs', 'label' => 'مدارک لازم از متقاضی (هر مورد در یک خط)', 'max' => 600]); ?>
    </div>
    <div class="tabs__pane" data-pane="agent" hidden>
        <div class="field"><label for="agent_docs">مدارک لازم از نماینده (هر مورد در یک خط)</label>
            <textarea class="input" id="agent_docs" name="agent_docs" rows="6" maxlength="2000"><?= e($val('agent_docs')) ?></textarea></div>
            <?php \App\Core\View::partial('ai-assist', ['target' => '#agent_docs', 'purpose' => 'plan_docs', 'label' => 'مدارک لازم از نماینده (هر مورد در یک خط)', 'max' => 600]); ?>
    </div>
    <div class="tabs__pane" data-pane="share" hidden>
        <?= $f('counterparty_share_percent', 'سهم طرف حساب از سود (٪)', $val('counterparty_share_percent', '0'), ['mode' => 'decimal', 'hint' => 'سیاست طرح؛ تسهیم خودکار سود در حسابداری انجام نمی‌شود.']) ?>
    </div>
    <div class="tabs__pane" data-pane="applicant" hidden>
        <?= $f('applicant_min_income', 'حداقل درآمد ماهانه‌ی متقاضی (ریال)', $val('applicant_min_income', '0') === '0' ? '' : $val('applicant_min_income'), ['mode' => 'numeric', 'money' => true, 'hint' => 'در ثبت و ویرایش تسهیلات از روی درآمد اعلام‌شده‌ی مشتری بررسی می‌شود؛ خالی = بدون محدودیت.']) ?>
        <div class="field"><label for="applicant_notes">توضیحات شرایط متقاضی</label>
            <textarea class="input" id="applicant_notes" name="applicant_notes" rows="5" maxlength="2000"><?= e($val('applicant_notes')) ?></textarea></div>
            <?php \App\Core\View::partial('ai-assist', ['target' => '#applicant_notes', 'purpose' => 'plan_docs', 'label' => 'توضیحات شرایط متقاضی', 'max' => 600]); ?>
    </div>

    <div class="form__actions">
        <button class="btn btn--primary" type="submit">ذخیره</button>
        <a class="btn btn--ghost" href="/plans">بازگشت</a>
    </div>
</form>
<?php if ($isEdit): ?>
<?php \App\Core\View::partial('status-panel', ['action' => '/plans/' . (int) $plan['id'] . '/status', 'current' => (int) $plan['is_active'] === 1 ? 'active' : 'disabled', 'history' => $history, 'canManage' => true, 'options' => ['active' => 'فعال', 'disabled' => 'غیرفعال']]); ?>
<?php \App\Core\View::partial('history-panel', ['events' => $events]); ?>
<?php endif; ?>
