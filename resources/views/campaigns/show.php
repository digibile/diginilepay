<?php /** @var array $parts @var int $skip @var bool $quiet @var array $c @var array $stat @var int $count @var bool $over @var string $preview */
use App\Modules\Site\CampaignController as C;
?>
<section class="card">
    <div class="card__head"><h2><?= e($c['name']) ?></h2><a class="btn btn--ghost btn--sm" href="/campaigns">بازگشت</a></div>
    <dl class="voice-meta">
        <div><dt>مخاطب</dt><dd><?= e(C::AUDIENCE[$c['audience']] ?? $c['audience']) ?></dd></div>
        <div><dt>وضعیت</dt><dd><?= e(C::STATUS[$c['status']] ?? $c['status']) ?></dd></div>
        <div><dt>ساخت</dt><dd><?= jdate($c['created_at'], true) ?></dd></div>
    </dl>
    <p><strong>نمونه‌ی پیام:</strong> <?= e($preview) ?></p>
    <?php if ($c['status'] === 'draft'): ?>
        <p><?= fa($count) ?> نفر مخاطب فعلی<?= $over ? ' (بیش از سقف مجاز)' : '' ?><?= $skip > 0 ? ' · ' . fa($skip) . ' نفر انصراف داده‌اند و ارسال نمی‌شود' : '' ?>.</p>
        <p class="hint">طول پیام: <?= fa($parts['chars']) ?> نویسه ← <?= fa($parts['parts']) ?> بخش (<?= $parts['unicode'] ? 'یونیکد، ۷۰/۶۷ نویسه' : 'لاتین' ?>)؛ مجموع حدود <?= fa($parts['parts'] * max(0, $count - $skip)) ?> بخش پیامک. هزینه‌ی هر بخش را سرویس‌دهنده‌ی شما تعیین می‌کند.</p>
        <?php if ($quiet): ?><p class="notice notice--warning">اکنون ساعت سکوت پیامک تبلیغاتی است؛ ارسال فوری تا پایان بازه نگه داشته می‌شود.</p><?php endif; ?>
        <form method="post" action="/campaigns/<?= (int) $c['id'] ?>/send">
            <?= csrf_field() ?>
            <div class="form-grid">
                <div class="field"><label for="c_date">تاریخ ارسال (شمسی، اختیاری)</label><input class="input input--ltr" id="c_date" name="send_date" placeholder="1405/02/10" maxlength="10"></div>
                <div class="field"><label for="c_time">ساعت</label><input class="input input--ltr" id="c_time" name="send_time" value="09:00" placeholder="09:30" maxlength="5"></div>
            </div>
            <p class="hint">خالی = همین حالا. حداکثر ۳۰ روز آینده.</p>
            <label class="check"><input type="checkbox" name="confirm" value="1" required> متن و مخاطبان را بررسی کردم و ارسال را تأیید می‌کنم.</label>
            <button class="btn btn--primary" type="submit"<?= $count === 0 || $over ? ' disabled' : '' ?>>ارسال کمپین</button>
        </form>
    <?php else: ?>
        <?php if (!empty($c['scheduled_at'])): ?><p>زمان‌بندی: <?= jdate($c['scheduled_at'], true) ?></p><?php endif; ?>
        <p>صف‌شده: <?= fa((int) $c['total']) ?> · ارسال‌شده: <?= fa($stat['sent']) ?> · در انتظار: <?= fa($stat['queued']) ?> · ناموفق: <?= fa($stat['failed']) ?></p>
    <?php endif; ?>
    <?php if (in_array($c['status'], ['draft', 'queued'], true)): ?>
        <form method="post" action="/campaigns/<?= (int) $c['id'] ?>/cancel" data-confirm="کمپین لغو و پیام‌های ارسال‌نشده متوقف شود؟"><?= csrf_field() ?><button class="btn btn--ghost" type="submit">لغو کمپین</button></form>
    <?php endif; ?>
</section>
