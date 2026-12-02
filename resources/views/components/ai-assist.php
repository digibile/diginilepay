<?php
/**
 * نوار دستیار نوشتن زیر یک فیلد متنی.
 * @var string $target انتخابگر CSS فیلد مقصد   @var string $purpose کلید AiService::PURPOSES
 * @var list<string> $placeholders  @var string $context  @var string $label  @var int $max
 */
use App\Core\Auth;
use App\Services\AiService;

if (!Auth::can('ai.use')) {
    return;
}
if (!AiService::areaOn($purpose, Auth::companyId())) {
    if (Auth::can('integrations.manage')): ?>
<p class="ai-off"><?= icon('sparkles', 14) ?> دستیار نوشتن غیرفعال است؛ <a href="/integrations">در تنظیمات فعال کنید</a>.</p>
    <?php endif;
    return;
}
?>
<div class="ai" data-ai data-ai-target="<?= e($target) ?>" data-ai-purpose="<?= e($purpose) ?>" data-ai-placeholders="<?= e(implode(',', $placeholders ?? [])) ?>" data-ai-context="<?= e($context ?? '') ?>" data-ai-label="<?= e($label ?? '') ?>" data-ai-max="<?= (int) ($max ?? 0) ?>">
    <div class="ai__row">
        <input class="input ai__brief" type="text" maxlength="400" placeholder="درباره‌ی چه چیزی بنویسد؟ (مثلاً: یادآوری مؤدبانه‌ی قسط معوق)" aria-label="توضیح برای دستیار نوشتن">
        <button type="button" class="btn btn--secondary btn--sm" data-ai-run="write"><?= icon('sparkles', 16) ?><span>تولید</span></button>
        <button type="button" class="btn btn--ghost btn--sm" data-ai-run="improve" title="متن فعلی فیلد را بازنویسی می‌کند"><span>بهبود متن فعلی</span></button>
        <button type="button" class="btn btn--ghost btn--sm" data-ai-undo hidden><span>بازگردانی</span></button>
    </div>
    <p class="ai__status" role="status" aria-live="polite"></p>
</div>
