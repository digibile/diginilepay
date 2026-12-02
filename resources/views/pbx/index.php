<?php /** @var array $days @var array $rows @var array $pg @var string $dir @var string $state @var bool $on @var string $hook */
use App\Services\Voice\NavatelService as N;
$tone = ['answered' => 'ok', 'missed' => 'bad', 'unanswered' => 'warn'];
?>
<?php if (!$on): ?><div class="notice notice--warning">اتصال نواتل فعال نیست. از «تنظیمات ارتباطات ← تلفن و پاسخگوی صوتی ← مرکز تلفن ابری نواتل» فعال کنید.</div><?php endif; ?>
<?php $__t = array_sum(array_column($days, 'total')); $__a = array_sum(array_column($days, 'answered')); $__m = array_sum(array_column($days, 'missed')); $__talk = array_sum(array_column($days, 'talk')); ?>
<section class="card">
    <div class="card__head"><h2>خلاصه‌ی ۷ روز اخیر (ورودی)</h2></div>
    <div class="pbx-kpi">
        <div><small class="muted">کل تماس</small><strong><?= fa($__t) ?></strong></div>
        <div><small class="muted">پاسخ داده‌شده</small><strong><?= fa($__a) ?></strong></div>
        <div><small class="muted">از دست رفته/بی‌پاسخ</small><strong><?= fa($__m) ?></strong></div>
        <div><small class="muted">نرخ پاسخگویی</small><strong><?= $__t > 0 ? fa(round($__a * 100 / $__t)) . '٪' : '—' ?></strong></div>
        <div><small class="muted">میانگین مکالمه</small><strong><?= $__a > 0 ? fa(intdiv(intdiv($__talk, $__a), 60)) . ':' . fa(str_pad((string) (intdiv($__talk, $__a) % 60), 2, '0', STR_PAD_LEFT)) : '—' ?></strong></div>
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>روز</th><th>کل</th><th>پاسخ داده‌شده</th><th>از دست رفته</th><th>نرخ</th></tr></thead>
        <tbody>
        <?php foreach ($days as $d => $x): ?>
            <tr><td><?= jdate($d . ' 12:00:00') ?></td><td><?= fa($x['total']) ?></td><td><?= fa($x['answered']) ?></td><td><?= $x['missed'] > 0 ? badge(fa($x['missed']), 'bad') : fa(0) ?></td><td><?= $x['total'] > 0 ? fa(round($x['answered'] * 100 / $x['total'])) . '٪' : '—' ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<section class="card">
    <div class="card__head"><h2>تماس‌های مرکز تلفن (نواتل)</h2></div>
    <form class="filter-bar" method="get" action="/pbx-calls">
        <select class="input" name="dir" aria-label="جهت"><option value="">همه‌ی جهت‌ها</option><option value="in"<?= $dir === 'in' ? ' selected' : '' ?>>ورودی</option><option value="out"<?= $dir === 'out' ? ' selected' : '' ?>>خروجی</option></select>
        <select class="input" name="state" aria-label="وضعیت"><option value="">همه‌ی وضعیت‌ها</option><?php foreach (N::STATES as $k => $l): ?><option value="<?= e($k) ?>"<?= $state === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <button class="btn btn--secondary" type="submit">اعمال فیلتر</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>زمان</th><th>جهت</th><th>مبدأ</th><th>مقصد</th><th>وضعیت</th><th>مدت</th><th>پیگیری</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= $r['event_time'] ? jdate($r['event_time'], true) : '—' ?></td><td><?= $r['direction'] === 'in' ? 'ورودی' : ($r['direction'] === 'out' ? 'خروجی' : '—') ?></td>
                <td class="ltr"><?= e($r['source']) ?></td><td class="ltr"><?= e($r['destination']) ?></td>
                <td><?= $r['state'] !== '' ? badge(N::STATES[$r['state']] ?? $r['state'], $tone[$r['state']] ?? 'muted') : '—' ?></td>
                <td><?= fa((int) $r['duration']) ?> ثانیه</td>
                <td><?= (int) $r['callback_id'] > 0 ? '<a href="/callbacks">ثبت شد</a>' : '—' ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="muted">هنوز رویدادی از نواتل نرسیده است.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
<section class="card">
    <div class="card__head"><h2>راه‌اندازی</h2></div>
    <p>از نواتل بخواهید «ارسال اطلاعات تماس به صورت هوک» را روی این آدرس فعال کنند (نواتل خودش پسوند <code class="ltr">/answer</code> و <code class="ltr">/hangup</code> را اضافه می‌کند) و کلید وب‌هوک شما را در هدر <code class="ltr">ApiKey</code> بفرستند:</p>
    <p class="ltr"><code><?= e($hook) ?></code></p>
    <p class="hint">تماس ورودی که بی‌پاسخ بماند (state = missed یا unanswered در رویداد hangup) خودکار در «صف پیگیری تماس» ثبت می‌شود. این اتصال فقط رویداد می‌گیرد و Click-to-dial می‌زند؛ پاسخ زنده با هوش مصنوعی نمی‌دهد. با نواتل واقعی آزمون نشده است.</p>
</section>
