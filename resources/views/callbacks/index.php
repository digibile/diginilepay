<?php /** @var array $rows @var array $pg @var string $status @var bool $mine @var string $now @var array $users @var int $overdue @var bool $dial */
use App\Modules\Voice\CallbackController as C;
?>
<?php if ($overdue > 0): ?><div class="notice notice--warning"><?= fa($overdue) ?> پیگیری از موعد گذشته است.</div><?php endif; ?>
<section class="card">
    <div class="card__head"><h2>صف پیگیری تماس</h2></div>
    <form class="filter-bar" method="get" action="/callbacks">
        <select class="input" name="status" aria-label="وضعیت"><?php foreach (C::STATUS as $k => $l): ?><option value="<?= e($k) ?>"<?= $status === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
        <label class="check"><input type="checkbox" name="mine" value="1"<?= $mine ? ' checked' : '' ?>> فقط واگذارشده به من</label>
        <button class="btn btn--secondary" type="submit">اعمال فیلتر</button>
    </form>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>شماره</th><th>مشتری</th><th>دلیل</th><th>مسئول</th><th>موعد</th><th>وضعیت</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $late = $r['status'] === 'open' && $r['due_at'] < $now; ?>
            <tr><td class="ltr"><?= e($r['phone']) ?></td>
                <td><?= $r['customer_id'] ? '<a href="/customers/' . (int) $r['customer_id'] . '">' . e((string) $r['customer_name']) . '</a>' : '—' ?></td>
                <td><?= e($r['reason']) ?><?= $r['call_id'] ? ' <a href="/voice-calls/' . (int) $r['call_id'] . '">(تماس ' . fa((int) $r['call_id']) . ')</a>' : '' ?><?= $r['result'] ? '<br><small class="muted">نتیجه: ' . e($r['result']) . '</small>' : '' ?></td>
                <td><?= e((string) ($r['assignee_name'] ?? '—')) ?></td>
                <td><?= jdate($r['due_at'], true) ?><?= $late ? ' ' . badge('معوق', 'bad') : '' ?></td>
                <td><?= badge(C::STATUS[$r['status']] ?? $r['status'], $r['status'] === 'done' ? 'ok' : ($r['status'] === 'open' ? 'warn' : 'muted')) ?></td>
                <td><?php if ($r['status'] === 'open'): ?>
                    <form class="cb-close" method="post" action="/callbacks/<?= (int) $r['id'] ?>/close"><?= csrf_field() ?><input class="input" name="result" maxlength="500" placeholder="نتیجه‌ی پیگیری" aria-label="نتیجه" required><button class="btn btn--primary btn--sm" type="submit" data-keep-label>ثبت نتیجه</button></form>
                    <?php if ($dial): ?><form method="post" action="/callbacks/<?= (int) $r['id'] ?>/dial"><?= csrf_field() ?><button class="btn btn--secondary btn--sm" type="submit" data-keep-label>تماس از طریق مرکز تلفن</button></form><?php endif; ?>
                    <form method="post" action="/callbacks/<?= (int) $r['id'] ?>/cancel" data-confirm="این پیگیری لغو شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit">لغو</button></form>
                <?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="7" class="muted">موردی نیست.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
<section class="card">
    <div class="card__head"><h2>پیگیری جدید</h2></div>
    <form class="form-grid" method="post" action="/callbacks">
        <?= csrf_field() ?>
        <label class="field"><span>شماره‌ی تماس</span><input class="input input--ltr" name="phone" inputmode="tel" maxlength="15" required></label>
        <label class="field"><span>موعد</span><select class="input" name="due"><?php foreach (C::DUE as $h => $l): ?><option value="<?= e((string) $h) ?>"<?= $h === '24' ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
        <label class="field"><span>مسئول</span><select class="input" name="assignee_id"><option value="0">بدون مسئول</option><?php foreach ($users as $u): ?><option value="<?= (int) $u['id'] ?>"><?= e($u['full_name']) ?></option><?php endforeach; ?></select></label>
        <label class="field field--wide"><span>دلیل پیگیری</span><input class="input" name="reason" maxlength="500" required></label>
        <button class="btn btn--primary" type="submit">ثبت پیگیری</button>
    </form>
</section>
