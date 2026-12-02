<?php use App\Core\Auth; use App\Services\RecurringService;
$can = Auth::can('accounting.post'); $edit = $row !== null;
$val = static fn (string $k, string $d = '') => old($k, $edit ? (string) ($row[$k] ?? $d) : $d);
$stLabel = ['active' => 'فعال', 'paused' => 'متوقف', 'finished' => 'پایان‌یافته'];
?>
<?php if ($can): ?>
<section class="card">
    <div class="card__head"><h2><?= $edit ? 'ویرایش سند دوره‌ای' : 'ثبت سند دوره‌ای' ?></h2></div>
    <?php if (!$templates): ?>
        <p class="empty">ابتدا از صفحه‌ی یک سند «ذخیره به‌عنوان قالب» را بزنید، سپس اینجا برایش تکرار تعریف کنید.</p>
    <?php else: ?>
    <form class="form" method="post" action="<?= $edit ? '/recurring/' . (int) $row['id'] : '/recurring' ?>">
        <?= csrf_field() ?>
        <div class="form-grid">
            <div class="field"><label for="title">عنوان (مثلاً اجاره‌ی ماهانه)</label><input class="input" id="title" name="title" value="<?= e($val('title')) ?>" maxlength="150" required></div>
            <div class="field"><label for="template_id">قالب سند</label><select class="input" id="template_id" name="template_id" required>
                <?php foreach ($templates as $t): ?><option value="<?= (int) $t['id'] ?>" <?= $val('template_id') === (string) $t['id'] ? 'selected' : '' ?>><?= e($t['title']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="period_kind">دوره</label><select class="input" id="period_kind" name="period_kind">
                <?php foreach (RecurringService::PERIODS as $k => $l): ?><option value="<?= e($k) ?>" <?= $val('period_kind', 'monthly') === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="next_date">تاریخ اولین سند (شمسی)</label><input class="input input--ltr" id="next_date" name="next_date" value="<?= e($edit ? old('next_date', \App\Core\Jalali::format((string) $row['next_date'])) : old('next_date', \App\Core\Jalali::format(date('Y-m-d')))) ?>" placeholder="1405/08/10" required></div>
            <div class="field"><label for="end_date">تاریخ پایان (اختیاری)</label><input class="input input--ltr" id="end_date" name="end_date" value="<?= e($edit && $row['end_date'] ? old('end_date', \App\Core\Jalali::format((string) $row['end_date'])) : old('end_date')) ?>" placeholder="1406/08/10"></div>
        </div>
        <div class="form__actions"><button class="btn btn--primary" type="submit"><?= icon('save', 18) ?><span><?= $edit ? 'ذخیره' : 'ثبت سند دوره‌ای' ?></span></button><?php if ($edit): ?><a class="btn btn--ghost" href="/recurring">انصراف</a><?php endif; ?></div>
    </form>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php if (!$edit): ?>
<section class="card">
    <div class="card__head"><h2>فهرست اسناد دوره‌ای</h2>
        <?php if ($can): ?><form method="post" action="/recurring/run" data-confirm="پیش‌نویس همه‌ی اسناد سررسیدشده تا امروز ساخته شود؟"><?= csrf_field() ?><button class="btn btn--primary btn--sm" type="submit"><?= icon('play', 16) ?><span>اجرای اسناد سررسیدشده</span></button></form><?php endif; ?></div>
    <p class="hint">اسناد همیشه به‌صورت پیش‌نویس ساخته می‌شوند تا پیش از قطعی‌شدن بازبینی شوند. می‌توانید با Cron روزانه <code class="ltr">php bin/run-recurring.php</code> را هم اجرا کنید.</p>
    <?php if (!$rows): ?><p class="empty">سند دوره‌ای تعریف نشده است.</p><?php else: ?>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>عنوان</th><th>قالب</th><th>دوره</th><th>سررسید بعدی</th><th>پایان</th><th class="num">دفعات اجرا</th><th>وضعیت</th><th></th></tr></thead>
        <tbody><?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['title']) ?></td><td><?= e($r['template_title']) ?></td><td><?= e(RecurringService::PERIODS[$r['period_kind']] ?? $r['period_kind']) ?></td>
                <td><?= e(jdate($r['next_date'])) ?></td><td><?= $r['end_date'] ? e(jdate($r['end_date'])) : '—' ?></td><td class="num"><?= (int) $r['runs'] ?></td>
                <td><?= badge($stLabel[$r['status']] ?? $r['status'], $r['status'] === 'active' ? 'ok' : 'neutral') ?></td>
                <td class="table__actions"><?php if ($can): ?>
                    <a class="btn btn--c-edit btn--sm" href="/recurring/<?= (int) $r['id'] ?>/edit"><?= icon('edit', 16) ?><span>ویرایش</span></a>
                    <?php if ($r['status'] !== 'finished'): ?><form method="post" action="/recurring/<?= (int) $r['id'] ?>/toggle"><?= csrf_field() ?><button class="btn btn--c-print btn--sm" type="submit"><span><?= $r['status'] === 'active' ? 'توقف' : 'ازسرگیری' ?></span></button></form><?php endif; ?>
                    <form method="post" action="/recurring/<?= (int) $r['id'] ?>/delete" data-confirm="سند دوره‌ای حذف شود؟"><?= csrf_field() ?><button class="btn btn--danger btn--sm" type="submit"><?= icon('trash', 16) ?><span>حذف</span></button></form>
                <?php endif; ?></td>
            </tr>
        <?php endforeach; ?></tbody>
    </table></div>
    <?php endif; ?>
</section>
<?php endif; ?>
