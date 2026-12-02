<?php /** @var array $f @var array $rows @var array $pg */ ?>
<section class="card">
    <div class="card__head"><h2>پاسخ‌های «<?= e($f['title']) ?>»</h2><div class="bld-top"><a class="btn btn--ghost btn--sm" href="/forms/<?= (int) $f['id'] ?>">ویرایش فرم</a><a class="btn btn--secondary btn--sm" href="/forms/<?= (int) $f['id'] ?>/submissions?format=csv">خروجی CSV</a><a class="btn btn--secondary btn--sm" href="/forms/<?= (int) $f['id'] ?>/submissions?format=xlsx">خروجی Excel</a></div></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th>تاریخ</th><th>خلاصه</th><th>صف تماس</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $d = json_decode((string) $r['data_json'], true) ?: ['rows' => []]; $sum = implode(' · ', array_map(static fn ($x) => mb_substr((string) $x['v'], 0, 30), array_slice($d['rows'], 0, 3))); ?>
            <tr><td><?= fa((int) $r['id']) ?></td><td><?= jdate($r['created_at'], true) ?></td><td><?= e($sum) ?></td><td><?= $r['callback_id'] ? '<a href="/callbacks">ثبت شده</a>' : '—' ?></td><td><a class="btn btn--ghost btn--sm" href="/forms/<?= (int) $f['id'] ?>/submissions/<?= (int) $r['id'] ?>">مشاهده</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="5" class="muted">هنوز پاسخی ثبت نشده است.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
