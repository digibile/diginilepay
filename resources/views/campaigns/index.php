<?php /** @var array $rows @var array $pg @var array $counts */
use App\Modules\Site\CampaignController as C;
$tone = ['draft' => 'muted', 'queued' => 'warn', 'cancelled' => 'bad'];
?>
<section class="card">
    <div class="card__head"><h2>کمپین‌های پیامک</h2></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>نام</th><th>مخاطب</th><th>وضعیت</th><th>تعداد</th><th>ساخت</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= e($r['name']) ?></td><td><?= e(C::AUDIENCE[$r['audience']] ?? $r['audience']) ?></td><td><?= badge(C::STATUS[$r['status']] ?? $r['status'], $tone[$r['status']] ?? 'muted') ?></td><td><?= fa((int) $r['total']) ?></td><td><?= jdate($r['created_at'], true) ?></td><td><a class="btn btn--ghost btn--sm" href="/campaigns/<?= (int) $r['id'] ?>">مشاهده</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="muted">کمپینی ساخته نشده است.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
<section class="card">
    <div class="card__head"><h2>کمپین جدید</h2></div>
    <form class="form-grid" method="post" action="/campaigns">
        <?= csrf_field() ?>
        <label class="field"><span>نام کمپین</span><input class="input" name="name" maxlength="120" required></label>
        <label class="field"><span>مخاطب</span><select class="input" name="audience"><?php foreach (C::AUDIENCE as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?> (<?= fa((int) $counts[$k]) ?> نفر)</option><?php endforeach; ?></select></label>
        <?php if (!empty($tpls)): ?><label class="field field--wide"><span>قالب آماده (از «قالب‌های پیامک»)</span><input type="hidden" name="template_code" id="cmp_tpl" value=""><select class="input" data-fill-target="#cmp_body" data-id-target="#cmp_tpl"><option value="">— بدون قالب، متن دلخواه —</option><?php foreach ($tpls as $t): ?><option value="<?= e($t['body']) ?>" data-tpl="<?= e((string) $t['id']) ?>"><?= $t['pattern'] !== '' ? '⚡ ' : '' ?><?= e((string) $t['title']) ?><?= $t['provider'] ? ' — ' . e(\App\Services\Sms\SmsProviderRegistry::all()[$t['provider']]['label'] ?? $t['provider']) : '' ?></option><?php endforeach; ?></select></label><?php else: ?><p class="hint field--wide">قالب آماده ندارید؛ از <a href="/sms-templates?new=1">قالب‌های پیامک ← قالب جدید</a> بسازید.</p><?php endif; ?>
        <label class="field field--wide"><span>متن پیام (جاینگهدار: {name} و {company})</span><textarea class="input" id="cmp_body" name="body" rows="3" maxlength="400" required></textarea></label>
        <?php \App\Core\View::partial('ai-assist', ['target' => 'body', 'purpose' => 'sms_template', 'label' => 'نوشتن با هوش مصنوعی', 'max' => 400, 'placeholders' => ['name', 'company']]); ?>
        <button class="btn btn--primary" type="submit">ساخت پیش‌نویس</button>
    </form>
    <p class="hint">فقط مشتریان فعال دارای تسهیلات فعال و شماره‌ی معتبر انتخاب می‌شوند. شماره‌های «فهرست انصراف» (<a href="/sms/optouts">مدیریت</a>) پیامک کمپین نمی‌گیرند؛ رعایت قوانین ارسال پیامک تبلیغاتی با خود شماست.</p>
</section>
