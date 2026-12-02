<?php use App\Modules\Lending\TicketController as T; /** @var list<array> $rows @var array $pg @var string $status @var array $counts @var bool $mine */
$tone = ['low' => 'muted', 'normal' => 'info', 'high' => 'warn', 'urgent' => 'bad']; ?>
<section class="card">
    <div class="card__head"><h2>تیکت‌های پشتیبانی</h2>
        <?php if (\App\Core\Auth::can('tickets.manage')): ?><a class="btn btn--primary btn--sm" href="/tickets/create"><?= icon('plus', 16) ?><span>تیکت جدید</span></a><?php endif; ?></div>
    <div class="tabs">
        <?php foreach (T::STATUSES as $k => $l): ?><a class="tabs__link<?= $status === $k ? ' is-active' : '' ?>" href="/tickets?status=<?= e($k) ?><?= $mine ? '&mine=1' : '' ?>"><?= e($l) ?> (<?= num((int) ($counts[$k] ?? 0)) ?>)</a><?php endforeach; ?>
        <a class="tabs__link<?= $mine ? ' is-active' : '' ?>" href="/tickets?status=<?= e($status) ?><?= $mine ? '' : '&mine=1' ?>">تیکت‌های من</a>
    </div>
    <?php if (!$rows): ?><p class="empty">تیکتی در این وضعیت وجود ندارد.</p><?php else: ?>
    <div class="table-wrap"><table class="table table--stack"><thead><tr><th>شماره</th><th>موضوع</th><th>مشتری</th><th>دسته</th><th>اولویت</th><th>مسئول</th><th>آخرین فعالیت</th></tr></thead><tbody>
    <?php foreach ($rows as $r): ?><tr><td data-label="شماره"><a href="/tickets/<?= (int) $r['id'] ?>">#<?= fa((string) $r['id']) ?></a></td><td data-label="موضوع"><a href="/tickets/<?= (int) $r['id'] ?>"><?= e($r['subject']) ?></a><?= ($r['source'] ?? 'staff') === 'portal' ? ' ' . badge('از پرتال', 'info') : '' ?></td><td data-label="مشتری"><?= $r['customer_id'] ? '<a href="/customers/' . (int) $r['customer_id'] . '">' . e($r['customer_name']) . '</a>' : '—' ?></td><td data-label="دسته"><?= e(T::CATEGORIES[$r['category']] ?? $r['category']) ?></td><td data-label="اولویت"><?= badge(T::PRIORITIES[$r['priority']] ?? $r['priority'], $tone[$r['priority']] ?? 'muted') ?></td><td data-label="مسئول"><?= e((string) ($r['assignee'] ?? '—')) ?></td><td data-label="آخرین فعالیت"><?= jdate($r['updated_at'], true) ?></td></tr>
    <?php endforeach; ?></tbody></table></div>
    <?php \App\Core\View::partial('pagination', ['pg' => $pg]); ?>
    <?php endif; ?>
</section>
