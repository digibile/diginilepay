<?php /** @var array $rows @var array $pg @var string $status @var string $q @var bool $local @var bool $on @var string $webhook */
use App\Modules\Voice\VoiceController as V;
$tone = ['ringing' => 'warn', 'active' => 'info', 'ended' => 'ok', 'transferred' => 'warn', 'failed' => 'bad'];
?>
<?php if (!$on): ?><div class="notice notice--warning">پاسخگوی صوتی فعال نیست. از «تنظیمات ارتباطات ← تلفن و پاسخگوی صوتی» فعال و تنظیم کنید.</div><?php endif; ?>
<section class="card">
    <div class="card__head"><h2>تماس‌های پاسخگوی صوتی</h2><?php if ($local): ?><a class="btn btn--secondary btn--sm" href="/voice-calls/simulate" data-keep-label>شبیه‌ساز تماس</a><?php endif; ?><a class="btn btn--ghost btn--sm" href="/voice-calls/setup" data-keep-label>راهنمای نصب</a></div>
    <form class="filter-bar" method="get" action="/voice-calls">
        <select class="input" name="status" aria-label="وضعیت"><option value="">همه‌ی وضعیت‌ها</option><?php foreach (V::STATUS as $k => $l): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <input class="input input--ltr" name="q" value="<?= e($q) ?>" placeholder="شماره‌ی تماس‌گیرنده" inputmode="numeric" maxlength="12" aria-label="شماره">
        <button class="btn btn--secondary" type="submit">اعمال فیلتر</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th>تماس‌گیرنده</th><th>مشتری</th><th>وضعیت</th><th>احراز</th><th>قصد</th><th>مدت</th><th>زمان</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= fa((int) $r['id']) ?></td><td class="ltr"><?= e($r['caller_number']) ?></td>
                <td><?= $r['customer_id'] ? '<a href="/customers/' . (int) $r['customer_id'] . '">' . e((string) $r['full_name']) . '</a>' : '—' ?></td>
                <td><?= badge(V::STATUS[$r['status']] ?? $r['status'], $tone[$r['status']] ?? 'muted') ?></td>
                <td><?= (int) $r['verified'] === 1 ? badge('احرازشده', 'ok') : badge('احرازنشده', 'muted') ?></td>
                <td><?= e((string) ($r['intent'] ?? '—')) ?></td><td><?= fa((int) $r['duration_sec']) ?> ثانیه</td><td><?= jdate($r['started_at'], true) ?></td>
                <td><a class="btn btn--ghost btn--sm" href="/voice-calls/<?= (int) $r['id'] ?>">مشاهده</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="9" class="muted">تماسی ثبت نشده است.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
<section class="card">
    <div class="card__head"><h2>راهنمای اتصال مرکز تلفن</h2></div>
    <p>مرکز تلفن شما (Asterisk، Issabel، ElastiX، FreePBX یا هر سرویس VoIP) باید برای هر رویداد تماس یک درخواست <code class="ltr">POST</code> به آدرس زیر بفرستد؛ هدر <code class="ltr">Authorization: Bearer &lt;توکن امنیتی&gt;</code> را از تنظیمات بگذارید.</p>
    <p class="ltr voice-url"><code><?= e($webhook) ?></code></p>
    <ul class="voice-proto">
        <li><code class="ltr">{"event":"call.start","call_id":"abc123","from":"09121234567"}</code> ← پاسخ: متن/صدای خوش‌آمدگویی</li>
        <li><code class="ltr">{"event":"call.audio","call_id":"abc123","format":"wav","audio_base64":"…"}</code> ← پاسخ: <code class="ltr">{text, audio_base64, format, action: speak|hangup|transfer, number}</code></li>
        <li><code class="ltr">{"event":"call.end","call_id":"abc123"}</code> ← خلاصه و ثبت پایان تماس</li>
    </ul>
    <p class="hint">فقط فرمت wav، mp3 و ogg پذیرفته می‌شود. اتصال مستقیم Asterisk (ARI) و STT/TTS با سرویس واقعی در محیط توسعه آزمون نشده است.</p>
    <div class="notice notice--warning"><strong>نکته‌ی حقوقی:</strong> ضبط مکالمه باید پیش از ضبط به مشتری اعلام شود (متن اعلام در تنظیمات هست) و فایل‌های صوتی پس از مدت نگهداری تنظیم‌شده خودکار پاک می‌شوند. اطلاعات حساب فقط پس از احراز هویت مشتری گفته می‌شود.</div>
</section>
