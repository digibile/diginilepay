<?php use App\Core\Auth;
use App\Services\EmailService;
$badge = ['queued' => 'warn', 'sent' => 'ok', 'failed' => 'bad'];
?>
<nav class="tabs nt-tabs" aria-label="بخش‌های پیام‌رسانی">
    <a class="tabs__btn" href="/notifications">گزارش پیامک‌ها</a>
    <a class="tabs__btn is-active" href="/notifications/email">ایمیل</a>
    <a class="tabs__btn" href="/sms-templates">قالب‌های پیامک</a>
    <?php if (Auth::can('integrations.manage')): ?><a class="tabs__btn" href="/integrations">تنظیمات ایمیل و پیام‌رسان‌ها</a><?php endif; ?>
</nav>
<?php if (!$emailOn): ?>
    <div class="notice notice--warning nt-warn">سرویس ایمیل فعال نیست یا ناقص است. در «تنظیمات» بخش ایمیل، سرویس SMTP، میزبان و آدرس فرستنده را تنظیم کنید.</div>
<?php endif; ?>
<section class="card">
    <div class="card__head"><h2>ارسال ایمیل دستی</h2></div>
    <form class="form" method="post" action="/notifications/email/send"><?= csrf_field() ?>
        <div class="field"><label for="em_to">گیرنده</label><input class="input input--ltr" id="em_to" name="to" type="email" maxlength="190" required value="<?= e(\App\Core\View::old('to')) ?>" placeholder="name@example.com"></div>
        <div class="field"><label for="em_subject">موضوع</label><input class="input" id="em_subject" name="subject" maxlength="200" required value="<?= e(\App\Core\View::old('subject')) ?>"></div>
        <div class="field"><label for="em_body">متن</label><textarea class="input" id="em_body" name="body" rows="6" maxlength="20000" required><?= e(\App\Core\View::old('body')) ?></textarea></div>
        <?php \App\Core\View::partial('ai-assist', ['target' => '#em_body', 'purpose' => 'email', 'placeholders' => [], 'label' => 'ایمیل', 'max' => 600]); ?>
        <div class="tpl__actions"><button class="btn btn--primary btn--sm" type="submit"<?= $emailOn ? '' : ' disabled' ?>>ارسال</button></div>
    </form>
</section>
<section class="card">
    <div class="card__head">
        <h2>صف و گزارش ایمیل‌ها</h2>
        <form method="post" action="/notifications/email/flush"><?= csrf_field() ?><button class="btn btn--secondary btn--sm" type="submit"<?= $emailOn ? '' : ' disabled' ?>><?= icon('zap', 16) ?><span>ارسال صف</span></button></form>
    </div>
    <div class="nt-chips" aria-label="فیلتر وضعیت">
        <?php foreach (EmailService::STATUS_LABELS as $k => $l): ?>
            <a class="chip-filter chip-filter--<?= e($badge[$k]) ?><?= $status === $k ? ' is-on' : '' ?>" href="/notifications/email<?= $status === $k ? '' : '?status=' . e($k) ?>"><span class="chip-filter__n"><?= fa($counts[$k] ?? 0) ?></span><?= e($l) ?></a>
        <?php endforeach; ?>
    </div>
    <?php if (!$rows): ?>
        <p class="empty">ایمیلی ثبت نشده است.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table table--stack">
            <thead><tr><th>شماره</th><th>گیرنده</th><th>موضوع</th><th>وضعیت</th><th>تلاش</th><th>تاریخ</th><th>عملیات</th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td>#<?= fa($r['id']) ?></td>
                    <td class="ltr"><?= e($r['to_addr']) ?></td>
                    <td class="nt-body"><?= e($r['subject']) ?><?php if ($r['error']): ?><small class="nt-err"><?= e($r['error']) ?></small><?php endif; ?></td>
                    <td><span class="badge badge--<?= e($badge[$r['status']] ?? 'muted') ?>"><?= e(EmailService::STATUS_LABELS[$r['status']] ?? $r['status']) ?></span></td>
                    <td><?= fa($r['attempts']) ?></td>
                    <td><?= jdate($r['created_at'], true) ?></td>
                    <td><?php if ($r['status'] === 'failed'): ?><form method="post" action="/notifications/email/<?= (int) $r['id'] ?>/retry"><?= csrf_field() ?><button class="rbtn rbtn--warn" type="submit" title="ارسال مجدد" aria-label="ارسال مجدد"><?= icon('refresh', 16) ?></button></form><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
