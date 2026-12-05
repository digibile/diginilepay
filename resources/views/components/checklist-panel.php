<?php /** @var list<array<string,mixed>> $lists  خروجی ChecklistService::forRef @var bool $canTick */
if (!$lists) { return; }
$canTick = $canTick ?? true; ?>
<section class="card cl-panel" data-checklists>
    <div class="card__head"><h2>چک‌لیست‌ها</h2><?php if (\App\Core\Auth::can('integrations.manage')): ?><a class="btn btn--ghost btn--sm" href="/checklists">مدیریت</a><?php endif; ?></div>
    <?php foreach ($lists as $l): $pct = $l['total'] ? (int) round($l['done'] * 100 / $l['total']) : 0; ?>
    <div class="cl" data-cl="<?= (int) $l['id'] ?>" data-scope="<?= e($l['scope']) ?>" data-ref="<?= (int) $l['ref'] ?>">
        <div class="cl__head"><strong><?= e($l['name']) ?></strong><span class="cl__sum"><span data-cl-done><?= fa((string) $l['done']) ?></span> از <?= fa((string) $l['total']) ?><?= $l['req_left'] ? ' · <span class="cl__req">' . fa((string) $l['req_left']) . ' الزامی مانده</span>' : '' ?></span></div>
        <progress class="cl__bar" max="100" value="<?= $pct ?>" aria-label="پیشرفت"></progress>
        <ul class="cl__items">
            <?php foreach ($l['items'] as $i): ?>
            <li><label class="check"><input type="checkbox" data-cl-item="<?= e($i['k']) ?>"<?= $i['done'] ? ' checked' : '' ?><?= $canTick ? '' : ' disabled' ?>> <span><?= e($i['t']) ?><?= $i['r'] ? ' <b class="cl__star" title="الزامی">*</b>' : '' ?></span></label>
                <?php if ($i['done'] && $i['by']): ?><small class="muted" data-cl-by><?= e($i['by']) ?> · <?= jdate($i['at'], true) ?></small><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
        <p class="cl__msg muted" data-cl-msg hidden></p>
    </div>
    <?php endforeach; ?>
    <?= csrf_field() ?>
</section>
<script src="<?= e(asset('js/checklist.js')) ?>" defer></script>
