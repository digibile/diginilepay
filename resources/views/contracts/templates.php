<?php /** @var array $active @var list<array> $versions @var int $issued @var string $preview */
use App\Services\ContractService as C; ?>
<section class="card">
    <div class="card__head"><h2>قالب قرارداد تسهیلات</h2><?= badge('نسخه‌ی فعال: ' . fa((string) $active['version']), 'ok') ?></div>
    <p class="hint">هر ذخیره، یک <strong>نسخه‌ی تازه</strong> می‌سازد و فعال می‌کند؛ نسخه‌های قبلی هرگز تغییر نمی‌کنند. قرارداد هر وام هنگام صدور با نسخه‌ی فعال همان لحظه ساخته و ثابت می‌شود (تاکنون <?= fa((string) $issued) ?> قرارداد صادر شده است).</p>
    <form class="form" method="post" action="/contract-templates"><?= csrf_field() ?>
        <div class="field"><label for="ct_body">متن قرارداد</label>
            <textarea data-no-ai class="input ct-body" id="ct_body" name="body" rows="18" maxlength="20000" required><?= e(old('body') !== '' ? old('body') : (string) $active['body']) ?></textarea></div>
        <div class="field"><label for="ct_log">توضیح تغییر (اختیاری)</label><input class="input" id="ct_log" name="changelog" maxlength="250" value="<?= e(old('changelog')) ?>"></div>
        <button class="btn btn--primary" type="submit">ساخت نسخه‌ی جدید</button>
    </form>
    <details class="ct-ph"><summary>جاینگهدارهای مجاز</summary>
        <ul><?php foreach (C::PLACEHOLDERS as $k => $l): ?><li><code dir="ltr">{<?= e($k) ?>}</code> — <?= e($l) ?></li><?php endforeach; ?></ul></details>
</section>
<section class="card">
    <div class="card__head"><h2>پیش‌نمایش با داده‌ی نمونه</h2></div>
    <pre class="ct-print"><?= e($preview) ?></pre>
</section>
<section class="card">
    <div class="card__head"><h2>تاریخچه‌ی نسخه‌ها</h2></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>نسخه</th><th>تاریخ</th><th>سازنده</th><th>توضیح</th><th></th></tr></thead><tbody>
    <?php foreach ($versions as $v): ?><tr><td><?= fa((string) $v['version']) ?> <?= (int) $v['is_active'] === 1 ? badge('فعال', 'ok') : '' ?></td><td><?= jdate($v['created_at'], true) ?></td><td><?= e((string) ($v['author'] ?? '—')) ?></td><td><?= e((string) $v['changelog']) ?></td>
        <td><details><summary>متن</summary><pre class="ct-print ct-print--small"><?= e($v['body']) ?></pre></details>
            <?php if ((int) $v['is_active'] !== 1): ?><form method="post" action="/contract-templates/<?= (int) $v['id'] ?>/activate" data-confirm="این نسخه فعال شود؟ قراردادهای جدید با آن صادر می‌شوند."><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">فعال‌سازی</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
</section>
