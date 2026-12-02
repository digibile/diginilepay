<?php /** @var array $dist @var int $answered @var int $sent @var ?float $avg @var array $rows @var array $pg @var bool $on */ ?>
<?php if (!$on): ?><div class="notice notice--warning">نظرسنجی فعال نیست. از «تنظیمات ارتباطات ← پیامک» گزینه‌ی نظرسنجی را روشن کنید (APP_URL هم لازم است).</div><?php endif; ?>
<section class="card">
    <div class="card__head"><h2>رضایت مشتریان</h2></div>
    <p>میانگین: <strong><?= $avg === null ? '—' : fa((string) $avg) . ' از ۵' ?></strong> · پاسخ‌ها: <?= fa($answered) ?> از <?= fa($sent) ?> نظرسنجی ارسال‌شده</p>
    <ul class="csat-bars">
        <?php foreach ([5, 4, 3, 2, 1] as $k): $pct = $answered > 0 ? (int) round($dist[$k] * 100 / $answered) : 0; ?>
            <li><span class="csat-bars__k"><?= fa($k) ?></span><progress max="100" value="<?= $pct ?>" aria-label="امتیاز <?= $k ?>"></progress><span><?= fa($dist[$k]) ?></span></li>
        <?php endforeach; ?>
    </ul>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>امتیاز</th><th>مشتری</th><th>تیکت</th><th>توضیح</th><th>زمان</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= fa((int) $r['score']) ?></td><td><?= e((string) ($r['full_name'] ?? '—')) ?></td><td><?php if ((int) $r['ticket_id'] > 0): ?><a href="/tickets/<?= (int) $r['ticket_id'] ?>"><?= e($r['subject']) ?></a><?php else: ?><a href="/voice-calls/<?= (int) $r['voice_call_id'] ?>">تماس تلفنی</a><?php endif; ?></td><td><?= e((string) ($r['comment'] ?? '')) ?></td><td><?= jdate($r['answered_at'], true) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="muted">هنوز پاسخی ثبت نشده است.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
