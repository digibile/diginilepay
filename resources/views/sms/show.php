<?php use App\Services\SmsManager;
/** @var array $m @var array $attempts @var array $events */
$tone = ['queued' => 'muted', 'submitted' => 'warn', 'accepted' => 'ok', 'delivered' => 'ok', 'failed' => 'bad', 'rejected' => 'bad', 'unknown' => 'warn'];
?>
<p class="portal-links"><a class="btn btn--ghost btn--sm" href="/sms">بازگشت به گزارش</a></p>
<section class="card">
    <div class="card__head"><h2>پیامک #<?= fa($m['id']) ?></h2><span class="badge badge--<?= e($tone[$m['status']] ?? 'muted') ?>"><?= e(SmsManager::STATUS[$m['status']] ?? $m['status']) ?></span></div>
    <dl class="profile-box">
        <dt>گیرنده</dt><dd class="ltr"><?= fa($m['recipient']) ?></dd>
        <dt>نوع</dt><dd><?= e(SmsManager::TYPES[$m['msg_type']] ?? $m['msg_type']) ?></dd>
        <dt>متن</dt><dd><?= e($m['body']) ?></dd>
        <dt>سرویس‌دهنده</dt><dd><?= e($m['provider'] ?: '—') ?><?= $m['sender'] ? ' · خط ' . e($m['sender']) : '' ?></dd>
        <?php if (!empty($m['failover_from'])): ?><dt>failover از</dt><dd><?= e($m['failover_from']) ?></dd><?php endif; ?>
        <dt>شناسه‌ی سرویس‌دهنده</dt><dd class="ltr"><?= e((string) ($m['provider_msg_id'] ?: '—')) ?></dd>
        <dt>شناسه‌ی درخواست</dt><dd class="ltr"><?= e($m['request_id']) ?></dd>
        <?php if ($m['error_text']): ?><dt>خطا</dt><dd><?= e($m['error_text']) ?> <small class="ltr">(<?= e((string) $m['error_code']) ?>)</small></dd><?php endif; ?>
        <dt>ایجاد</dt><dd><?= jdate($m['created_at'], true) ?></dd>
    </dl>
</section>
<section class="card">
    <div class="card__head"><h2>تلاش‌ها</h2></div>
    <?php if (!$attempts): ?><p class="empty">تلاشی ثبت نشده (ارسال پیش از رسیدن به سرویس‌دهنده رد شد).</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>سرویس‌دهنده</th><th>روش</th><th>نتیجه</th><th>زمان پاسخ</th><th>خطا</th><th>تاریخ</th></tr></thead><tbody>
    <?php foreach ($attempts as $a): ?><tr><td><?= e($a['provider']) ?></td><td><?= $a['mode'] === 'pattern' ? 'پترن' : 'متن' ?></td><td><?= e(SmsManager::STATUS[$a['outcome']] ?? $a['outcome']) ?></td><td><?= fa($a['latency_ms']) ?> ms</td><td><?= e((string) $a['error_text']) ?></td><td><?= jdate($a['created_at'], true) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
<section class="card">
    <div class="card__head"><h2>تاریخچه‌ی وضعیت</h2></div>
    <ul class="timeline"><?php foreach ($events as $ev): ?><li><strong><?= e(SmsManager::STATUS[$ev['status']] ?? $ev['status']) ?></strong> <small><?= jdate($ev['created_at'], true) ?></small><?= $ev['detail'] ? ' — ' . e($ev['detail']) : '' ?></li><?php endforeach; ?></ul>
</section>
