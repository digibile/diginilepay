<?php /** @var array $rows @var array $pg */ ?>
<nav class="tabs nt-tabs" aria-label="بخش‌های پیامک">
    <a class="tabs__btn" href="/notifications">صف و یادآوری‌ها</a>
    <a class="tabs__btn" href="/sms">گزارش ارسال و سرویس‌دهنده</a>
    <a class="tabs__btn" href="/campaigns">کمپین پیامک</a>
    <a class="tabs__btn is-active" href="/sms/optouts">انصراف از تبلیغات</a>
</nav>
<section class="card">
    <div class="card__head"><h2>افزودن به فهرست انصراف</h2></div>
    <form method="post" action="/sms/optouts" class="form" novalidate data-guard>
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field<?= ferr('mobile') ? ' is-bad' : '' ?>"><label for="oo_m">موبایل</label><input class="input input--ltr" id="oo_m" name="mobile" inputmode="numeric" maxlength="11" data-v="mobile" data-digits value="<?= e(old('mobile')) ?>" data-msg-required="موبایل را وارد کنید." required><small class="field__msg" data-msg><?= e(ferr('mobile')) ?></small></div>
            <div class="field"><label for="oo_r">دلیل (اختیاری)</label><input class="input" id="oo_r" name="reason" maxlength="120"></div>
        </div>
        <button class="btn btn--primary" type="submit">افزودن</button>
    </form>
    <p class="hint">این شماره‌ها از «کمپین» پیامک نمی‌گیرند و پیام‌های در صف‌شان متوقف می‌شود. کد تأیید و یادآوری قسط (پیام‌های ضروری) همچنان می‌رود.</p>
</section>
<section class="card">
    <div class="card__head"><h2>شماره‌های انصراف‌داده</h2></div>
    <?php if (!$rows): ?><p class="empty">موردی ثبت نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>موبایل</th><th>دلیل</th><th>تاریخ</th><th></th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td class="ltr"><?= fa($r['mobile']) ?></td><td><?= e((string) $r['reason']) ?></td><td><?= jdate($r['created_at'], true) ?></td>
        <td><form method="post" action="/sms/optouts/<?= (int) $r['id'] ?>/delete" data-confirm="از فهرست حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">حذف</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div><?php endif; ?>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
