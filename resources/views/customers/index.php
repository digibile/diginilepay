<?php use App\Core\Auth;
$base = '/customers';
$agentOpts = [];
foreach ($agents as $ag) { $agentOpts[(string) $ag['id']] = $ag['name']; }
$fields = [
    ['key' => 'q', 'label' => 'جست‌وجوی نام، کد ملی، موبایل', 'type' => 'text'],
    ['key' => 'loan_no', 'label' => 'شماره وام', 'type' => 'text'],
    ['key' => 'agent', 'label' => 'نماینده', 'type' => 'select', 'options' => $agentOpts],
    ['key' => 'status', 'label' => 'وضعیت', 'type' => 'select', 'options' => ['active' => 'فعال', 'blocked' => 'مسدود']],
    ['key' => 'type', 'label' => 'نوع مشتری', 'type' => 'select', 'options' => ['real' => 'حقیقی', 'legal' => 'حقوقی'], 'adv' => true],
    ['key' => 'province', 'label' => 'استان / شهر', 'type' => 'text', 'adv' => true],
    ['key' => 'income_min', 'label' => 'حداقل درآمد ماهانه', 'type' => 'money', 'adv' => true],
    ['key' => 'income_max', 'label' => 'حداکثر درآمد ماهانه', 'type' => 'money', 'adv' => true],
    ['key' => 'overdue', 'label' => 'معوقه', 'type' => 'select', 'options' => ['1' => 'دارای قسط معوق'], 'adv' => true],
    ['key' => 'credit_min', 'label' => 'حداقل سقف اعتبار', 'type' => 'money', 'adv' => true],
    ['key' => 'credit_max', 'label' => 'حداکثر سقف اعتبار', 'type' => 'money', 'adv' => true],
    ['key' => 'debt_min', 'label' => 'حداقل بدهی جاری', 'type' => 'money', 'adv' => true],
    ['key' => 'debt_max', 'label' => 'حداکثر بدهی جاری', 'type' => 'money', 'adv' => true],
    ['key' => 'from', 'label' => 'ثبت از تاریخ', 'type' => 'date', 'adv' => true],
    ['key' => 'to', 'label' => 'ثبت تا تاریخ', 'type' => 'date', 'adv' => true],
];
$tabQs = static fn (string $t): string => $base . '?tab=' . $t;
$canManage = Auth::can('customers.manage');
?>
<section class="card">
    <div class="card__head">
        <h2>فهرست مشتریان</h2>
        <?php if ($canManage): ?>
            <a class="btn btn--ghost btn--sm" href="/agents"><?= icon('users', 16) ?><span>نمایندگان</span></a>
            <a class="btn btn--ghost btn--sm" href="/customers/import"><?= icon('upload', 16) ?><span>درون‌ریزی CSV</span></a>
            <a class="btn btn--primary btn--sm" href="/customers/create"><?= icon('plus', 16) ?><span>مشتری جدید</span></a>
        <?php endif; ?>
    </div>
    <nav class="hub-tabs" aria-label="گروه مشتریان">
        <a class="hub-tabs__t<?= $tab === 'active' ? ' is-on' : '' ?>" href="<?= e($tabQs('active')) ?>">دارای وام فعال (<?= fa($nActive) ?>)</a>
        <a class="hub-tabs__t<?= $tab === 'all' ? ' is-on' : '' ?>" href="<?= e($tabQs('all')) ?>">همه (<?= fa($nAll) ?>)</a>
    </nav>
    <?php \App\Core\View::partial('filter-bar', ['lf' => $lf, 'action' => $base, 'fields' => $fields, 'csv' => true, 'hidden' => ['tab' => $tab]]); ?>
    <?php if ($canManage && $rows): \App\Core\View::partial('bulk-bar', ['action' => '/customers/bulk-status', 'options' => ['blocked' => 'مسدود', 'active' => 'فعال']]); endif; ?>
    <p class="result-bar"><?= fa($pg['total']) ?> مشتری یافت شد</p>
    <?php if (!$rows): ?>
        <p class="empty">مشتری‌ای یافت نشد.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table table--stack">
                <thead><tr>
                    <?php if ($canManage): ?><th class="col-check"><input type="checkbox" data-check-all aria-label="انتخاب همه"></th><?php endif; ?>
                    <th>#</th>
                    <th><?= $lf->sortLink($base, 'name', 'نام') ?></th><th>نماینده</th><th>موبایل</th>
                    <th class="num">وام فعال</th>
                    <th class="num"><?= $lf->sortLink($base, 'debt', 'بدهی جاری') ?></th>
                    <th>خوش‌حسابی</th><th>پیامک</th><th>وضعیت</th><th>عملیات</th>
                </tr></thead>
                <tbody>
                <?php foreach ($rows as $n => $r): $id = (int) $r['id']; ?>
                    <tr>
                        <?php if ($canManage): ?><td class="col-check"><input type="checkbox" data-bulk form="bulk-form" name="ids[]" value="<?= $id ?>" aria-label="انتخاب"></td><?php endif; ?>
                        <td class="code"><?= $r['customer_code'] !== null && $r['customer_code'] !== '' ? e($r['customer_code']) : fa($id) ?></td>
                        <td><?php \App\Core\View::partial('cell-name', ['label' => $r['full_name'], 'sub' => $r['national_code'], 'href' => '/customers/' . $id]); ?></td>
                        <td><?= $r['agent_name'] ? e($r['agent_name']) : '<span class="is-empty">—</span>' ?></td>
                        <td class="code"><?= fa($r['mobile']) ?></td>
                        <td class="num"><?= (int) $r['active_loans'] > 0 ? fa((int) $r['active_loans']) : '<span class="is-empty">—</span>' ?></td>
                        <td class="num<?= (int) $r['debt'] > 0 ? '' : ' is-empty' ?>"><?= (int) $r['debt'] > 0 ? money((int) $r['debt']) : '—' ?></td>
                        <td><span class="gp gp--<?= e($r['good']['key']) ?>"<?= $r['good']['days'] > 0 ? ' title="' . e(fa($r['good']['days'])) . ' روز تأخیر"' : '' ?>><?= e($r['good']['label']) ?></span></td>
                        <td><a class="chip-sms" href="/customers/<?= $id ?>/loans?tab=sms" data-modal title="پیامک‌های ارسال‌شده"><?= icon('mail', 14) ?><span><?= fa((int) $r['sms_n']) ?></span></a></td>
                        <td><?= status_badge('entity', $r['status']) ?></td>
                        <td><div class="rbtns">
                            <a class="rbtn rbtn--view" href="/customers/<?= $id ?>/profile" data-modal title="مشخصات مشتری" aria-label="مشخصات مشتری"><?= icon('id-card', 16) ?></a>
                            <a class="rbtn rbtn--ok" href="/customers/<?= $id ?>/loans" data-modal title="مدیریت وام" aria-label="مدیریت وام"><?= icon('banknote', 16) ?></a>
                            <a class="rbtn rbtn--edit" href="/customers/<?= $id ?>" title="پرونده‌ی کامل" aria-label="پرونده‌ی کامل"><?= icon('eye', 16) ?></a>
                            <?php if ($canManage): ?><a class="rbtn rbtn--warn" href="/customers/<?= $id ?>/edit" title="ویرایش" aria-label="ویرایش"><?= icon('edit', 16) ?></a><?php endif; ?>
                            <a class="rbtn rbtn--print" href="/customers/<?= $id ?>/print" target="_blank" rel="noopener" title="چاپ" aria-label="چاپ"><?= icon('printer', 16) ?></a>
                        </div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
