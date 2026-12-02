<?php /** @var ?array $call @var array $turns @var string $pid @var bool $ready */ ?>
<section class="card">
    <div class="card__head"><h2>شبیه‌ساز تماس (فقط توسعه)</h2><a class="btn btn--ghost btn--sm" href="/voice-calls">بازگشت</a></div>
    <?php if (!$ready): ?><div class="notice notice--warning">برای استفاده، در تنظیمات «تلفن» اتصال را روی «شبیه‌ساز آزمایشی»، پاسخگوی صوتی را فعال و حالت اپراتور را «اپراتور هوشمند پاسخ می‌دهد» بگذارید.</div><?php endif; ?>
    <p class="hint">به‌جای صدا، متن تایپ می‌شود؛ همان مسیر وب‌هوک (اپراتور هوشمند و احراز هویت) اجرا می‌شود. هیچ سرویس بیرونی صدا زده نمی‌شود.</p>
    <div class="voice-chat">
    <?php foreach ($turns as $t): ?>
        <div class="voice-msg voice-msg--<?= e($t['role']) ?>"><small class="muted"><?= $t['role'] === 'caller' ? 'مشتری' : 'اپراتور هوشمند' ?></small><p><?= e($t['text']) ?></p></div>
    <?php endforeach; ?>
    </div>
    <form class="form" method="post" action="/voice-calls/simulate"><?= csrf_field() ?><input type="hidden" name="call" value="<?= e($pid) ?>">
        <?php if (!$call): ?><div class="field"><label for="v_from">شماره‌ی تماس‌گیرنده</label><input class="input input--ltr" id="v_from" name="from" value="09120000000" maxlength="12"></div><?php endif; ?>
        <div class="field"><label for="v_text">حرف مشتری</label><input class="input" id="v_text" name="text" maxlength="500" autocomplete="off"></div>
        <div class="tpl__actions"><button class="btn btn--primary btn--sm" type="submit"<?= $ready ? '' : ' disabled' ?>>ارسال</button>
            <?php if ($call): ?><button class="btn btn--ghost btn--sm" type="submit" name="hangup" value="1">پایان تماس</button><?php endif; ?></div>
    </form>
</section>
