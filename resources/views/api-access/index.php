<?php /** @var list<array> $tokens @var list<array> $hooks @var list<array> $deliveries @var ?array $once @var string $base */
use App\Services\ApiService as A; use App\Services\WebhookService as W;
$base = $base !== '' ? $base : 'https://example.com';
$stl = ['queued' => ['در صف', 'warn'], 'sent' => ['ارسال‌شده', 'ok'], 'failed' => ['ناموفق', 'bad']]; ?>
<?php if ($once): ?>
<section class="card api-once" role="status">
    <div class="card__head"><h2><?= $once['kind'] === 'token' ? 'توکن جدید شما' : 'راز امضای وب‌هوک' ?></h2></div>
    <p class="hint">این مقدار فقط همین یک‌بار نمایش داده می‌شود؛ جایی امن ذخیره کنید. اگر گم شد، باید مورد جدید بسازید.</p>
    <input class="input input--ltr api-secret" readonly value="<?= e($once['value']) ?>" aria-label="مقدار محرمانه" data-select-all>
</section>
<?php endif; ?>
<section class="card">
    <div class="card__head"><h2>توکن‌های API (فقط‌خواندنی)</h2></div>
    <p class="hint">توکن را در هدر <code dir="ltr">Authorization: Bearer dbp_…</code> بفرستید. سقف <?= fa((string) A::RATE_PER_MIN) ?> درخواست در دقیقه برای هر توکن. بدون دامنه‌ی «نمایش کامل»، موبایل و کد ملی ماسک می‌شود.</p>
    <?php if ($tokens): ?><div class="table-wrap"><table class="table"><thead><tr><th>نام</th><th>پیشوند</th><th>دامنه‌ها</th><th>آخرین استفاده</th><th>انقضا</th><th>وضعیت</th><th></th></tr></thead><tbody>
    <?php foreach ($tokens as $t): $dead = $t['revoked_at'] !== null; $exp = $t['expires_at'] !== null && $t['expires_at'] < date('Y-m-d H:i:s'); ?>
        <tr><td><?= e($t['name']) ?><br><small class="muted"><?= e((string) $t['creator']) ?></small></td><td dir="ltr"><?= e($t['prefix']) ?>…</td><td><small><?= e(implode('، ', array_map(static fn ($s) => A::SCOPES[$s] ?? $s, explode(',', $t['scopes'])))) ?></small></td>
        <td><?= $t['last_used_at'] ? jdate($t['last_used_at'], true) : '—' ?></td><td><?= $t['expires_at'] ? jdate($t['expires_at']) : 'بدون انقضا' ?></td>
        <td><?= $dead ? badge('باطل', 'bad') : ($exp ? badge('منقضی', 'warn') : badge('فعال', 'ok')) ?></td>
        <td><?php if (!$dead): ?><form method="post" action="/api-access/tokens/<?= (int) $t['id'] ?>/revoke" data-confirm="این توکن باطل شود؟ برنامه‌هایی که از آن استفاده می‌کنند از کار می‌افتند."><?= csrf_field() ?><button class="btn btn--danger btn--sm" type="submit">ابطال</button></form><?php endif; ?></td></tr>
    <?php endforeach; ?></tbody></table></div><?php else: ?><p class="empty">توکنی ساخته نشده است.</p><?php endif; ?>
    <form class="form" method="post" action="/api-access/tokens"><?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label for="tk_name">نام توکن</label><input class="input" id="tk_name" name="name" maxlength="80" placeholder="مثلاً: سامانه‌ی حسابداری" required></div>
            <div class="field"><label for="tk_exp">اعتبار (روز؛ 0 = بدون انقضا)</label><input class="input" id="tk_exp" name="expire_days" inputmode="numeric" value="90"></div>
            <fieldset class="field field--wide"><legend>دامنه‌های دسترسی</legend>
                <?php foreach (A::SCOPES as $k => $l): ?><label class="check"><input type="checkbox" name="scopes[]" value="<?= e($k) ?>"<?= $k === 'pii:read' ? '' : ' checked' ?>> <?= e($l) ?></label><?php endforeach; ?></fieldset>
        </div>
        <button class="btn btn--primary" type="submit"><?= icon('plus', 16) ?><span>ساخت توکن</span></button>
    </form>
    <details class="api-doc"><summary>راهنمای سریع</summary>
        <pre dir="ltr">curl -H "Authorization: Bearer dbp_…" <?= e($base) ?>/api/v1/ping
GET /api/v1/customers?status=active&amp;page=1&amp;per=50
GET /api/v1/customers/{id}
GET /api/v1/loans?status=active&amp;customer_id=7
GET /api/v1/loans/{id}            (با اقساط، اگر دامنه‌ی اقساط داشته باشد)
GET /api/v1/installments?status=overdue&amp;due_before=2026-12-01</pre>
    </details>
</section>
<section class="card">
    <div class="card__head"><h2>وب‌هوک‌ها</h2></div>
    <p class="hint">رویدادها با POST JSON به آدرس https شما می‌رسند. بدنه فقط شناسه و مبلغ دارد؛ جزئیات را با API بخوانید. امضا: <code dir="ltr">X-DBP-Signature: sha256=HMAC_SHA256(secret, timestamp + "." + body)</code>؛ هدر <code dir="ltr">X-DBP-Timestamp</code> را بسنجید و پاسخ 2xx برگردانید. در صورت خطا تا 5 بار با فاصله‌ی افزایشی تکرار می‌شود (ارسال دوباره ممکن است تکراری برسد؛ با <code dir="ltr">X-DBP-Delivery</code> یکتاسازی کنید).</p>
    <?php if ($hooks): ?><div class="table-wrap"><table class="table"><thead><tr><th>آدرس</th><th>رویدادها</th><th>وضعیت</th><th></th></tr></thead><tbody>
    <?php foreach ($hooks as $h): ?><tr><td dir="ltr"><?= e($h['url']) ?></td><td><small><?= e(implode('، ', array_map(static fn ($s) => W::EVENTS[$s] ?? $s, explode(',', $h['events'])))) ?></small></td><td><?= (int) $h['is_active'] === 1 ? badge('فعال', 'ok') : badge('غیرفعال', 'muted') ?></td>
        <td class="api-actions">
            <form method="post" action="/api-access/webhooks/<?= (int) $h['id'] ?>/test"><?= csrf_field() ?><button class="btn btn--secondary btn--sm" type="submit">آزمون</button></form>
            <form method="post" action="/api-access/webhooks/<?= (int) $h['id'] ?>/toggle"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= (int) $h['is_active'] === 1 ? 'غیرفعال' : 'فعال' ?></button></form>
            <form method="post" action="/api-access/webhooks/<?= (int) $h['id'] ?>/delete" data-confirm="این وب‌هوک و سابقه‌ی ارسال‌هایش حذف شود؟"><?= csrf_field() ?><button class="btn btn--danger btn--sm" type="submit">حذف</button></form></td></tr>
    <?php endforeach; ?></tbody></table></div><?php else: ?><p class="empty">وب‌هوکی تعریف نشده است.</p><?php endif; ?>
    <form class="form" method="post" action="/api-access/webhooks"><?= csrf_field() ?>
        <div class="form-grid">
            <div class="field field--wide"><label for="wh_url">آدرس (https)</label><input class="input input--ltr" id="wh_url" name="url" maxlength="300" placeholder="https://example.com/hooks/dbp" required></div>
            <fieldset class="field field--wide"><legend>رویدادها</legend>
                <?php foreach (W::EVENTS as $k => $l): ?><label class="check"><input type="checkbox" name="events[]" value="<?= e($k) ?>" checked> <?= e($l) ?> <small class="muted" dir="ltr">(<?= e($k) ?>)</small></label><?php endforeach; ?></fieldset>
        </div>
        <button class="btn btn--primary" type="submit"><?= icon('plus', 16) ?><span>افزودن وب‌هوک</span></button>
    </form>
</section>
<?php if ($deliveries): ?><section class="card">
    <div class="card__head"><h2>آخرین ارسال‌ها</h2></div>
    <div class="table-wrap"><table class="table"><thead><tr><th>رویداد</th><th>مقصد</th><th>وضعیت</th><th>تلاش</th><th>کد</th><th>زمان</th></tr></thead><tbody>
    <?php foreach ($deliveries as $d): [$l, $tn] = $stl[$d['status']] ?? [$d['status'], 'muted']; ?><tr><td dir="ltr"><?= e($d['event']) ?></td><td dir="ltr"><small><?= e(parse_url($d['url'], PHP_URL_HOST) ?: '') ?></small></td><td><?= badge($l, $tn) ?><?= $d['last_error'] ? ' <small class="muted">' . e($d['last_error']) . '</small>' : '' ?></td><td><?= fa((string) $d['attempts']) ?></td><td><?= $d['http_status'] ? fa((string) $d['http_status']) : '—' ?></td><td><?= jdate($d['created_at'], true) ?></td></tr><?php endforeach; ?></tbody></table></div>
</section><?php endif; ?>
