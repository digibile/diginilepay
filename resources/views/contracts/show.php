<?php /** @var array $c @var int $loanId */ ?>
<section class="card ct-doc">
    <div class="card__head"><h2>قرارداد تسهیلات #<?= fa((string) $loanId) ?></h2><?= badge('نسخه‌ی قالب: ' . fa((string) $c['version']), 'info') ?></div>
    <p class="hint no-print">صادرشده در <?= jdate($c['issued_at'], true) ?>؛ متن ثابت است و با تغییر بعدی قالب عوض نمی‌شود.</p>
    <pre class="ct-print"><?= e($c['body']) ?></pre>
    <p class="no-print"><a class="btn btn--secondary" href="/loans/<?= (int) $loanId ?>">بازگشت به تسهیلات</a> <button class="btn btn--primary" type="button" data-print>چاپ</button></p>
</section>
