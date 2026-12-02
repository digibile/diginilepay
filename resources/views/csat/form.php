<?php /** @var array $s @var string $state @var ?string $error */ ?>
<section class="pay-card csat">
    <div class="pay-card__brand"><?= icon('logo', 36) ?><strong><?= e($s['company_name']) ?></strong></div>
    <?php if (!empty($error)): ?><div class="notice notice--error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?php if ($state === 'thanks'): ?>
        <h1 class="csat__title">سپاس از نظر شما</h1><p class="pay-card__hint">امتیاز شما ثبت شد.</p>
    <?php elseif ($state === 'answered'): ?>
        <p class="pay-card__hint">این نظرسنجی پیش‌تر پاسخ داده شده است.</p>
    <?php elseif ($state === 'expired'): ?>
        <p class="pay-card__hint">مهلت این نظرسنجی تمام شده است.</p>
    <?php else: ?>
        <h1 class="csat__title">از پشتیبانی چقدر راضی بودید؟</h1>
        <p class="pay-card__hint"><?= (int) $s['ticket_id'] > 0 ? 'درخواست: ' . e($s['subject']) : 'تماس تلفنی شما' ?></p>
        <form method="post" action="/csat?t=<?= e($s['token']) ?>" class="form">
            <?= csrf_field() ?>
            <div class="csat__scores" role="radiogroup" aria-label="امتیاز">
                <?php for ($i = 1; $i <= 5; $i++): ?><label class="csat__score"><input type="radio" name="score" value="<?= $i ?>" required><span><?= fa($i) ?></span></label><?php endfor; ?>
            </div>
            <p class="csat__legend"><span>۱ = خیلی ناراضی</span><span>۵ = خیلی راضی</span></p>
            <label class="field"><span>توضیح (اختیاری)</span><textarea class="input" name="comment" rows="3" maxlength="500"></textarea></label>
            <button class="btn btn--primary btn--lg btn--block" type="submit">ثبت امتیاز</button>
        </form>
    <?php endif; ?>
</section>
