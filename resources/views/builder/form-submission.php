<?php /** @var array $f @var array $s @var array $answers */ ?>
<section class="card">
    <div class="card__head"><h2>پاسخ #<?= fa((int) $s['id']) ?></h2><a class="btn btn--ghost btn--sm" href="/forms/<?= (int) $f['id'] ?>/submissions">بازگشت</a></div>
    <p class="muted">فرم «<?= e($f['title']) ?>» · <?= jdate($s['created_at'], true) ?></p>
    <dl class="bld-dl"><?php foreach ($answers as $x): ?><div><dt><?= e((string) $x['l']) ?></dt><dd><?= nl2br(e((string) $x['v'])) ?></dd></div><?php endforeach; ?></dl>
    <form method="post" action="/forms/<?= (int) $f['id'] ?>/submissions/<?= (int) $s['id'] ?>/delete" data-confirm="این پاسخ حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost" type="submit">حذف پاسخ</button></form>
</section>
