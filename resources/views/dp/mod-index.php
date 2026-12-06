<?php
use App\Services\ModuleDefs;
$u = '/m/' . $slug;
$tabs = $slug === 'erp-stock' ? [['/m/erp-warehouses', 'انبارها']] : ($slug === 'erp-warehouses' ? [['/m/erp-stock', 'حرکت کالا']] : []);
?>
<section class="card">
    <div class="card__head">
        <h2><?= e($def['title']) ?></h2>
        <div class="dp-head-actions">
            <?php foreach ($tabs as [$tu, $tl]): ?><a class="btn btn--ghost btn--sm" data-keep-label href="<?= e($tu) ?>"><span><?= e($tl) ?></span></a><?php endforeach; ?>
            <?php if ($canManage && \App\Core\Auth::can('dp.manage')): ?><a class="btn btn--ghost btn--sm" data-keep-label href="/exchange?entity=dp-<?= e($slug) ?>"><?= icon('upload', 16) ?><span>ورودی/خروجی Excel</span></a><?php endif; ?>
            <?php if ($canManage): ?><a class="btn btn--primary btn--sm" href="<?= e($u) ?>/create"><?= icon('plus', 16) ?><span><?= e($def['one']) ?> جدید</span></a><?php endif; ?>
        </div>
    </div>
    <p class="hint"><?= e($def['sub']) ?></p>
    <?php
    $ff = [['key' => 'q', 'label' => 'جست‌وجو', 'type' => 'text']];
    if (empty($def['nostatus'])) { $ff[] = ['key' => 'status', 'label' => 'وضعیت', 'type' => 'select', 'options' => $def['status']]; }
    \App\Core\View::partial('filter-bar', ['lf' => $lf, 'action' => $u, 'csv' => true, 'fields' => $ff]); ?>
    <?php if (!empty($extra['stock'])): ?>
        <h3>موجودی فعلی انبارها</h3>
        <div class="table-wrap"><table class="table"><thead><tr><th>انبار</th><th>کالا</th><th>موجودی</th></tr></thead><tbody>
        <?php foreach ($extra['stock'] as $s): ?><tr><td><?= e($s['wh']) ?></td><td><?= e($s['item_name']) ?></td><td><?= num((int) $s['qty']) ?> <?= e((string) $s['unit']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
        <h3>حرکت‌ها</h3>
    <?php endif; ?>
    <?php if (!$rows): ?>
        <p class="empty">موردی ثبت نشده است.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table class="table table--stack">
            <thead><tr><?php foreach ($listFields as $f): ?><th><?= e($f['l']) ?></th><?php endforeach; ?><?php if (empty($def['nostatus'])): ?><th>وضعیت</th><?php endif; ?><th></th></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <?php foreach ($listFields as $f): $v = ModuleDefs::display($f, $r); ?>
                        <td<?= in_array($f['t'], ['money', 'computed', 'int', 'iban', 'last4', 'expiry', 'key', 'ncode', 'date'], true) ? ' class="ltr"' : '' ?>><?= e($v !== '' ? fa($v) : '—') ?></td>
                    <?php endforeach; ?>
                    <?php if (empty($def['nostatus'])): ?><td><?= badge($def['status'][$r['status']] ?? $r['status'], $def['tone'][$r['status']] ?? 'muted') ?></td><?php endif; ?>
                    <td class="table__actions">
                        <?php if ($canManage): ?>
                            <?php foreach ($def['flow'][$r['status'] ?? ''] ?? [] as $to => $label): ?>
                                <form method="post" action="<?= e($u . '/' . (int) $r['id'] . '/status') ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="to" value="<?= e($to) ?>"><button class="btn btn--secondary btn--sm" type="submit"><span><?= e($label) ?></span></button></form>
                            <?php endforeach; ?>
                            <a class="btn btn--secondary btn--sm" href="<?= e($u . '/' . (int) $r['id'] . '/edit') ?>"><?= icon('edit', 16) ?><span>ویرایش</span></a>
                            <?php if (in_array($r['status'] ?? 'posted', $def['deletable'], true)): ?>
                                <form method="post" action="<?= e($u . '/' . (int) $r['id'] . '/delete') ?>" class="inline-form" data-confirm="این مورد حذف شود؟"><?= csrf_field() ?><button class="btn btn--ghost btn--sm" type="submit"><?= icon('trash', 16) ?><span>حذف</span></button></form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
</section>
