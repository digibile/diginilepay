<?php /** @var array $c @var array $events @var int $now */
use App\Core\Auth;
use App\Modules\Lending\LegalCaseController as L;
$keys = array_keys(L::STAGES);
$idx = (int) array_search($c['stage'], $keys, true);
$next = $keys[$idx + 1] ?? null;
$open = $c['status'] === 'open';
$can = Auth::can('collections.manage');
?>
<section class="card">
    <div class="card__head"><h2>پرونده‌ی حقوقی #<?= fa((int) $c['id']) ?> <?= $open ? badge('باز', 'warn') : badge('بسته', 'ok') ?></h2><a class="btn btn--ghost btn--sm" href="/legal">بازگشت</a></div>
    <dl class="legal-facts">
        <div><dt>مشتری</dt><dd><a href="/customers/<?= (int) $c['customer_id'] ?>"><?= e((string) ($c['full_name'] ?? '—')) ?></a></dd></div>
        <div><dt>تسهیلات</dt><dd><a href="/loans/<?= (int) $c['loan_id'] ?>">#<?= fa((int) $c['loan_id']) ?></a></dd></div>
        <div><dt>مبلغ مطالبه (هنگام باز شدن)</dt><dd><?= money((int) $c['claimed_amount']) ?></dd></div>
        <div><dt>معوق فعلی</dt><dd><?= money($now) ?></dd></div>
        <div><dt>وکیل</dt><dd><?= e((string) ($c['lawyer'] ?? '—')) ?></dd></div>
        <div><dt>شماره‌ی پرونده‌ی قضایی</dt><dd class="ltr"><?= e((string) ($c['case_number'] ?? '—')) ?></dd></div>
        <?php if ($c['result']): ?><div><dt>نتیجه</dt><dd><?= e($c['result']) ?></dd></div><?php endif; ?>
    </dl>
    <ol class="legal-steps"><?php foreach (L::STAGES as $k => $l): $i = (int) array_search($k, $keys, true); ?><li class="<?= $i < $idx ? 'is-done' : ($i === $idx ? 'is-now' : '') ?>"><?= e($l) ?></li><?php endforeach; ?></ol>
</section>
<?php if ($open && $can): ?>
<section class="card">
    <div class="card__head"><h3>اقدام</h3></div>
    <?php if ($next): ?>
    <form class="form-grid" method="post" action="/legal/<?= (int) $c['id'] ?>/advance"><?= csrf_field() ?><input type="hidden" name="stage" value="<?= e($next) ?>">
        <label class="field"><span>شماره‌ی پرونده‌ی قضایی (اختیاری)</span><input class="input input--ltr" name="case_number" maxlength="60"></label>
        <label class="field field--wide"><span>توضیح</span><input class="input" name="body" maxlength="500"></label>
        <button class="btn btn--primary" type="submit">انتقال به «<?= e(L::STAGES[$next]) ?>»</button>
    </form>
    <?php endif; ?>
    <form class="form-grid" method="post" action="/legal/<?= (int) $c['id'] ?>/note"><?= csrf_field() ?>
        <label class="field field--wide"><span>یادداشت</span><input class="input" name="body" maxlength="1000" required></label>
        <button class="btn btn--secondary" type="submit">ثبت یادداشت</button>
    </form>
    <form class="form-grid" method="post" action="/legal/<?= (int) $c['id'] ?>/close" data-confirm="پرونده بسته شود؟"><?= csrf_field() ?>
        <label class="field"><span>نوع نتیجه</span><select class="input" name="how"><?php foreach (L::CLOSE as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?></select></label>
        <label class="field field--wide"><span>شرح نتیجه</span><input class="input" name="result" maxlength="500" required></label>
        <button class="btn btn--ghost" type="submit">بستن پرونده</button>
    </form>
</section>
<?php endif; ?>
<section class="card">
    <div class="card__head"><h3>خط زمانی</h3></div>
    <ul class="legal-tl"><?php foreach ($events as $e): ?><li><small class="muted"><?= jdate($e['created_at'], true) ?> · <?= e((string) ($e['full_name'] ?? '—')) ?></small><span><?= e($e['body']) ?></span></li><?php endforeach; ?></ul>
</section>
