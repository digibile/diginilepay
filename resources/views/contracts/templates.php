<?php /** @var array $active @var list<array> $versions @var int $issued @var array $sample */
use App\Services\ContractService as C; ?>
<?php
$bodyNow = old('body') !== '' ? old('body') : (string) $active['body'];
$cfg = ['sample' => $sample, 'labels' => C::PLACEHOLDERS, 'active' => (string) $active['body'], 'max' => 20000];
?>
<section class="card ct-editor" data-ct="<?= e(json_encode($cfg, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP)) ?>">
    <div class="card__head"><h2>ویرایشگر قرارداد تسهیلات</h2><div class="card__tools"><?= badge('نسخه‌ی فعال: ' . fa((string) $active['version']), 'ok') ?> <a class="btn btn--ghost btn--sm" href="/contracts">فهرست قراردادها</a></div></div>
    <p class="hint">هر ذخیره یک <strong>نسخه‌ی تازه</strong> می‌سازد و فعال می‌کند؛ نسخه‌های قبلی و قراردادهای صادرشده (<?= fa((string) $issued) ?> قرارداد) هرگز تغییر نمی‌کنند. بندهای آماده صرفاً الگوی عمومی‌اند؛ پیش از استفاده، متن نهایی را با مشاور حقوقی خود بررسی کنید.</p>
    <form class="form" method="post" action="/contract-templates"><?= csrf_field() ?>
        <div class="ct-bar" role="toolbar" aria-label="ابزار ویرایش">
            <button class="btn btn--ghost btn--sm" type="button" data-ct-act="clause">+ بند جدید</button>
            <button class="btn btn--ghost btn--sm" type="button" data-ct-act="rule">خط جداکننده</button>
            <button class="btn btn--ghost btn--sm" type="button" data-ct-act="sign">بخش امضا</button>
            <select class="input" data-ct-lib aria-label="کتابخانه‌ی بندها"><option value="">کتابخانه‌ی بندها…</option></select>
            <button class="btn btn--ghost btn--sm" type="button" data-ct-act="reset">بازگشت به نسخه‌ی فعال</button>
        </div>
        <div class="ct-chips" aria-label="درج جاینگهدار"><span class="muted">درج در محل نشانگر:</span>
            <?php foreach (C::PLACEHOLDERS as $k => $l): ?><button class="ct-chip" type="button" data-ct-ph="<?= e($k) ?>" title="<?= e($l) ?>"><bdi dir="ltr">{<?= e($k) ?>}</bdi> <small><?= e($l) ?></small></button><?php endforeach; ?>
        </div>
        <div class="ct-split">
            <div class="field"><label for="ct_body">متن قرارداد</label>
                <textarea data-no-ai class="input ct-body" id="ct_body" name="body" rows="22" maxlength="20000" required><?= e($bodyNow) ?></textarea>
                <div class="ct-find"><input class="input" data-ct-find placeholder="یافتن…" aria-label="یافتن"><input class="input" data-ct-repl placeholder="جایگزین" aria-label="جایگزین"><button class="btn btn--ghost btn--sm" type="button" data-ct-act="replace">جایگزینی همه</button><span class="muted" data-ct-found></span></div>
                <div class="ct-stat"><span data-ct-count></span><span data-ct-diff></span></div>
                <p class="notice notice--warning" data-ct-warn hidden></p>
            </div>
            <div class="field"><label>پیش‌نمایش زنده (داده‌ی نمونه)</label><pre class="ct-print ct-live" data-ct-preview aria-live="polite"></pre></div>
        </div>
        <div class="field"><label for="ct_log">توضیح تغییر (اختیاری)</label><input class="input" id="ct_log" name="changelog" maxlength="250" value="<?= e(old('changelog')) ?>"></div>
        <button class="btn btn--primary" type="submit">ساخت نسخه‌ی جدید</button>
    </form>
</section>
<section class="card">
    <div class="card__head"><h2>تاریخچه‌ی نسخه‌ها</h2></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>نسخه</th><th>تاریخ</th><th>سازنده</th><th>توضیح</th><th></th></tr></thead><tbody>
    <?php foreach ($versions as $v): ?><tr><td><?= fa((string) $v['version']) ?> <?= (int) $v['is_active'] === 1 ? badge('فعال', 'ok') : '' ?></td><td><?= jdate($v['created_at'], true) ?></td><td><?= e((string) ($v['author'] ?? '—')) ?></td><td><?= e((string) $v['changelog']) ?></td>
        <td><button class="btn btn--ghost btn--sm" type="button" data-ct-load="<?= (int) $v['id'] ?>">بارگذاری در ویرایشگر</button><template data-ct-body="<?= (int) $v['id'] ?>"><?= e($v['body']) ?></template>
            <details><summary>متن</summary><pre class="ct-print ct-print--small"><?= e($v['body']) ?></pre></details>
            <?php if ((int) $v['is_active'] !== 1): ?><form method="post" action="/contract-templates/<?= (int) $v['id'] ?>/activate" data-confirm="این نسخه فعال شود؟ قراردادهای جدید با آن صادر می‌شوند."><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">فعال‌سازی</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
</section>
