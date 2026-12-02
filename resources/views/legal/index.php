<?php /** @var array $rows @var array $pg @var string $status @var string $stage @var int $sum */
use App\Modules\Lending\LegalCaseController as L;
?>
<section class="card">
    <div class="card__head"><h2>پیگیری حقوقی</h2></div>
    <p class="muted">مجموع مبلغ مطالبه در پرونده‌های باز: <strong><?= money($sum) ?></strong>. برای باز کردن پرونده از صفحه‌ی تسهیلات معوق استفاده کنید.</p>
    <form class="filter-bar" method="get" action="/legal">
        <select class="input" name="status" aria-label="وضعیت"><option value="open"<?= $status === 'open' ? ' selected' : '' ?>>باز</option><option value="closed"<?= $status === 'closed' ? ' selected' : '' ?>>بسته‌شده</option></select>
        <select class="input" name="stage" aria-label="مرحله"><option value="">همه‌ی مرحله‌ها</option><?php foreach (L::STAGES as $k => $l): ?><option value="<?= e($k) ?>"<?= $stage === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <button class="btn btn--secondary" type="submit">اعمال فیلتر</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>#</th><th>مشتری</th><th>تسهیلات</th><th>مرحله</th><th>مبلغ مطالبه</th><th>وکیل</th><th>باز شده</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr><td><?= fa((int) $r['id']) ?></td><td><?= e((string) ($r['full_name'] ?? '—')) ?></td><td><a href="/loans/<?= (int) $r['loan_id'] ?>"><?= fa((int) $r['loan_id']) ?></a></td>
                <td><?= badge(L::STAGES[$r['stage']] ?? $r['stage'], $r['status'] === 'closed' ? 'ok' : 'warn') ?></td><td><?= money((int) $r['claimed_amount']) ?></td><td><?= e((string) ($r['lawyer'] ?? '—')) ?></td><td><?= jdate($r['opened_at']) ?></td>
                <td><a class="btn btn--ghost btn--sm" href="/legal/<?= (int) $r['id'] ?>">مشاهده</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="8" class="muted">پرونده‌ای نیست.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
