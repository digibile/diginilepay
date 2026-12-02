<?php /** @var array $call @var array $turns */
use App\Modules\Voice\VoiceController as V;
$hasAudio = false;
foreach ($turns as $t) { if (!empty($t['audio_path'])) { $hasAudio = true; } }
?>
<section class="card">
    <div class="card__head"><h2>تماس <?= fa((int) $call['id']) ?> — <span class="ltr"><?= e($call['caller_number']) ?></span></h2><a class="btn btn--ghost btn--sm" href="/voice-calls">بازگشت</a></div>
    <dl class="voice-meta">
        <div><dt>وضعیت</dt><dd><?= e(V::STATUS[$call['status']] ?? $call['status']) ?></dd></div>
        <div><dt>احراز هویت</dt><dd><?= (int) $call['verified'] === 1 ? 'احرازشده' : 'احرازنشده' ?></dd></div>
        <div><dt>مشتری</dt><dd><?= $call['customer_id'] ? '<a href="/customers/' . (int) $call['customer_id'] . '">' . e((string) $call['full_name']) . '</a>' : '—' ?></dd></div>
        <div><dt>شروع</dt><dd><?= jdate($call['started_at'], true) ?></dd></div>
        <div><dt>مدت</dt><dd><?= fa((int) $call['duration_sec']) ?> ثانیه</dd></div>
        <div><dt>قصد تشخیص‌داده‌شده</dt><dd><?= e((string) ($call['intent'] ?? '—')) ?></dd></div>
        <div><dt>ضبط با اعلام قبلی</dt><dd><?= (int) $call['recording_consent'] === 1 ? 'بله' : 'خیر (فقط متن)' ?></dd></div>
    </dl>
    <?php if (!empty($call['summary'])): ?><p class="voice-summary"><strong>خلاصه:</strong> <?= e($call['summary']) ?></p><?php endif; ?>
</section>
<section class="card">
    <div class="card__head"><h2>گفتگو</h2>
        <?php if ($hasAudio): ?><form method="post" action="/voice-calls/<?= (int) $call['id'] ?>/delete-audio" data-confirm="فایل‌های صوتی این تماس حذف شود؟ متن مکالمه می‌ماند."><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف فایل‌های صوتی</button></form><?php endif; ?></div>
    <div class="voice-chat">
    <?php foreach ($turns as $t): ?>
        <div class="voice-msg voice-msg--<?= e($t['role']) ?>"><small class="muted"><?= $t['role'] === 'caller' ? 'مشتری' : ($t['role'] === 'agent' ? 'اپراتور هوشمند' : 'سیستم') ?> · <?= jdate($t['created_at'], true) ?></small>
            <p><?= e($t['text']) ?></p>
            <?php if (!empty($t['audio_path'])): ?><audio controls preload="none" src="/voice-calls/<?= (int) $call['id'] ?>/audio?t=<?= (int) $t['id'] ?>"></audio><?php endif; ?></div>
    <?php endforeach; ?>
    <?php if (!$turns): ?><p class="muted">گفتگویی ثبت نشده است.</p><?php endif; ?>
    </div>
</section>
<section class="card">
    <div class="card__head"><h2>ثبت پیگیری از این تماس</h2></div>
    <form class="form-grid" method="post" action="/callbacks">
        <?= csrf_field() ?><input type="hidden" name="call_id" value="<?= (int) $call['id'] ?>"><input type="hidden" name="phone" value="<?= e($call['caller_number']) ?>">
        <label class="field field--wide"><span>دلیل پیگیری</span><input class="input" name="reason" maxlength="500" required></label>
        <label class="field"><span>موعد</span><select class="input" name="due"><?php foreach (\App\Modules\Voice\CallbackController::DUE as $h => $l): ?><option value="<?= e((string) $h) ?>"<?= (string) $h === '24' ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
        <button class="btn btn--primary" type="submit">ثبت پیگیری</button>
    </form>
</section>
