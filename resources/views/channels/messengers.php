<?php /** @var array $channels @var array $ready @var array $events @var array $allEvents @var array $stat @var array $recent */
$st = ['queued' => 'در صف', 'sent' => 'ارسال‌شده', 'failed' => 'ناموفق'];
$tone = ['sent' => 'success', 'failed' => 'danger', 'queued' => 'warning'];
?>
<section class="card">
    <div class="card__head"><h2>پیام‌رسان‌های هشدار کارکنان</h2><a class="btn btn--primary btn--sm" href="/integrations?tab=messengers">تنظیم توکن‌ها</a></div>
    <p>هشدار رویدادهای داخلی (بدون نام و موبایل مشتری) به گروه یا کانال کارکنان فرستاده می‌شود؛ ارسال به مشتری از مسیر پیامک انجام می‌شود، نه پیام‌رسان.</p>
    <div class="ch-grid">
    <?php foreach ($channels as $code => $name): if ($code === 'log') { continue; } $on = in_array($code, $ready, true); $s = $stat[$code] ?? []; ?>
        <article class="ch-card<?= $on ? ' is-current' : '' ?>">
            <h3><?= e($name) ?></h3>
            <p><?= badge($on ? 'آماده' : 'تنظیم‌نشده', $on ? 'success' : 'muted') ?></p>
            <?php if ($s): ?><p class="muted">ارسال‌شده <?= fa((int) ($s['sent'] ?? 0)) ?> · ناموفق <?= fa((int) ($s['failed'] ?? 0)) ?> · در صف <?= fa((int) ($s['queued'] ?? 0)) ?></p><?php endif; ?>
        </article>
    <?php endforeach; ?>
    </div>
    <form method="post" action="/integrations/test-messenger" class="inline"><?= csrf_field() ?><button class="btn btn--secondary btn--sm" type="submit" data-keep-label<?= $ready ? '' : ' disabled' ?>>ارسال پیام آزمایشی به همه‌ی کانال‌های آماده</button></form>
    <p class="hint">رویدادهای فعال: <?= e(implode('، ', array_map(static fn ($e) => $allEvents[$e] ?? $e, array_filter($events)))) ?: '—' ?>. این درایورها با سرویس واقعی آزمون نشده‌اند؛ شکل درخواست فقط با سرور ساختگی بررسی شده است.</p>
</section>
<section class="card">
    <div class="card__head"><h2>آخرین هشدارها</h2></div>
    <?php if (!$recent): ?><p class="empty">هشداری ارسال نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>کانال</th><th>رویداد</th><th>وضعیت</th><th>تلاش</th><th>تاریخ</th></tr></thead><tbody>
    <?php foreach ($recent as $r): ?><tr><td><?= e($channels[$r['channel']] ?? $r['channel']) ?></td><td><?= e($allEvents[$r['event']] ?? $r['event']) ?></td><td><?= badge($st[$r['status']] ?? $r['status'], $tone[$r['status']] ?? 'muted') ?><?= $r['last_error'] ? '<small class="nt-err">' . e($r['last_error']) . '</small>' : '' ?></td><td><?= fa((int) $r['attempts']) ?></td><td><?= jdate($r['created_at'], true) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
