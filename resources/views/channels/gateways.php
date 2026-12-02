<?php /** @var array $rows @var int $total @var array $filters @var string $legacy @var bool $live @var array $recent @var int $usable */
use App\Services\Gateway\GatewayCatalog as G;
$groups = G::GROUPS;
$st = ['pending' => 'در انتظار', 'paid' => 'پرداخت‌شده', 'failed' => 'ناموفق', 'expired' => 'منقضی', 'cancelled' => 'لغو‌شده'];
$tone = ['paid' => 'success', 'failed' => 'danger', 'pending' => 'warning'];
?>
<section class="card">
    <div class="card__head"><h2>درگاه‌های پرداخت اینترنتی</h2><a class="btn btn--primary btn--sm" href="/payment-gateways/new" data-keep-label>+ درگاه جدید</a></div>
    <p><?= $live ? 'پرداخت آنلاین <strong>فعال</strong> است' . ($usable > 1 ? ' و مشتری بین ' . fa((string) $usable) . ' درگاه انتخاب می‌کند.' : '.') : 'هنوز هیچ درگاهی آماده‌ی دریافت پرداخت نیست.' ?>
        هر درگاه را می‌توانید چندبار با نام و بانک متفاوت تعریف کنید (مثلاً ۱۵ حساب مستقل SEP برای شعبه‌ها یا پذیرنده‌های مختلف). سقف فعلی هر شرکت ۴۰ حساب درگاه است؛ کلیدها و وضعیت هر حساب جداگانه نگهداری می‌شود.</p>
    <?php if ($legacy !== '' && $legacy !== 'none' && $total === 0): ?><p class="notice notice--info">تنظیم قدیمی «<?= e(\App\Services\Integrations::GATEWAYS[$legacy] ?? $legacy) ?>» در «تنظیمات ارتباطات» فعال است. با افزودن اولین درگاه در این صفحه، همین‌جا جایگزین آن می‌شود.</p><?php endif; ?>
    <form class="gw-filter" method="get" action="/payment-gateways" data-keep-label>
        <input class="input" type="search" name="q" placeholder="جستجوی نام درگاه…" aria-label="جستجو" value="<?= e($filters['q']) ?>">
        <select class="input" name="st" aria-label="وضعیت"><?php foreach (['' => 'همه‌ی وضعیت‌ها', 'active' => 'فعال', 'off' => 'غیرفعال', 'nodriver' => 'فقط تعریف (بدون درایور)'] as $k => $l): ?><option value="<?= e($k) ?>"<?= $filters['st'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <button class="btn btn--secondary btn--sm" type="submit" data-keep-label>فیلتر</button>
    </form>
    <?php if (!$rows): ?>
        <p class="empty"><?= $total === 0 ? 'هنوز درگاهی تعریف نشده است.' : 'درگاهی با این فیلتر پیدا نشد.' ?> <a href="/payment-gateways/new">افزودن درگاه</a></p>
    <?php else: ?>
    <div class="ch-grid ch-grid--wide">
        <?php foreach ($rows as $a): $p = $a['p']; ?>
        <article class="ch-card gw-card<?= (int) $a['is_default'] === 1 ? ' is-current' : '' ?>">
            <div class="gw-card__head"><?= gw_logo($a, 48) ?><div><h3><?= e($a['label']) ?></h3><small class="muted"><?= e($p['label'] ?? $a['provider']) ?> · <?= e($groups[$p['group'] ?? ''] ?? '') ?></small></div></div>
            <p class="gw-badges">
                <?= (int) $a['is_active'] === 1 ? badge('فعال', 'success') : badge('غیرفعال', 'muted') ?>
                <?= (int) $a['is_default'] === 1 ? badge('پیش‌فرض', 'info') : '' ?>
                <?= $a['driver'] ? badge('درایور آماده', 'info') : badge('فقط تعریف — بدون درایور', 'warning') ?>
                <?= (int) $a['sandbox'] === 1 ? badge('آزمایشی (sandbox)', 'warning') : '' ?>
                <?php if ($a['last_test_at']): ?><?= (int) $a['last_test_ok'] === 1 ? badge('آزمون موفق', 'success') : badge('آزمون ناموفق', 'danger') ?><?php endif; ?>
            </p>
            <?php if ($a['note']): ?><p class="muted"><?= e($a['note']) ?></p><?php endif; ?>
            <div class="gw-actions">
                <a class="btn btn--ghost btn--sm" href="/payment-gateways/<?= (int) $a['id'] ?>" data-keep-label>ویرایش</a>
                <?php if ($a['driver']): ?><form method="post" action="/payment-gateways/<?= (int) $a['id'] ?>/test"><?= csrf_field() ?><button class="btn btn--secondary btn--sm" type="submit" data-keep-label>آزمون اتصال</button></form><?php endif; ?>
                <form method="post" action="/payment-gateways/<?= (int) $a['id'] ?>/toggle"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit" data-keep-label><?= (int) $a['is_active'] === 1 ? 'غیرفعال‌سازی' : 'فعال‌سازی' ?></button></form>
                <?php if ($a['driver'] && (int) $a['is_active'] === 1 && (int) $a['is_default'] !== 1): ?><form method="post" action="/payment-gateways/<?= (int) $a['id'] ?>/default"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit" data-keep-label>پیش‌فرض‌شود</button></form><?php endif; ?>
                <form method="post" action="/payment-gateways/<?= (int) $a['id'] ?>/delete" data-confirm="این درگاه حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit" data-keep-label>حذف</button></form>
            </div>
        </article>
        <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <p class="hint">«فقط تعریف» یعنی کلیدها ذخیره می‌شود ولی درایور آن درگاه هنوز نوشته نشده و پرداخت نمی‌گیرد؛ درایورهای زرین‌پال، زیبال، آی‌دی‌پی، وندار و پی‌پینگ پیاده‌سازی شده‌اند. هیچ درگاهی با سرویس واقعی آزمون نشده است؛ پیش از انتشار، اتصال را در محیط آزمایشی و سپس با مبلغ کنترل‌شده بررسی کنید. استفاده از درگاه خارجی برای پذیرنده‌ی ایرانی ممکن است محدودیت قانونی/تحریمی داشته باشد.</p>
</section>
<section class="card">
    <div class="card__head"><h2>آخرین درخواست‌های پرداخت</h2></div>
    <?php if (!$recent): ?><p class="empty">هنوز پرداخت آنلاینی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>شناسه</th><th>نوع</th><th>مبلغ (ریال)</th><th>درگاه</th><th>وضعیت</th><th>تاریخ</th></tr></thead><tbody>
    <?php foreach ($recent as $r): ?><tr><td><?= fa((string) $r['id']) ?></td><td><?= e($r['kind']) ?></td><td><?= fa(number_format((int) $r['amount'])) ?></td><td><?= e((string) ($r['acct'] ?: $r['gateway'] ?: '—')) ?></td><td><?= badge($st[$r['status']] ?? $r['status'], $tone[$r['status']] ?? 'muted') ?></td><td><?= jdate($r['created_at'], true) ?></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
</section>
