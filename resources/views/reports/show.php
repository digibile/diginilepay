<section class="card">
    <div class="card__head">
        <h2><?= e($d['title']) ?></h2>
        <span class="card__actions"><a class="btn btn--ghost btn--sm" href="/report-center"><?= icon('arrow-right', 16) ?><span>همه‌ی گزارش‌ها</span></a></span>
    </div>
    <?php if (!empty($d['hint'])): ?><p class="hint"><?= e($d['hint']) ?></p><?php endif; ?>
    <?php if ($fields): \App\Core\View::partial('filter-bar', ['lf' => $lf, 'action' => '/report-center/' . $key, 'fields' => $fields, 'csv' => true]); else: ?>
        <p class="rc-export"><a class="btn btn--secondary btn--sm" href="/report-center/<?= e($key) ?>?format=csv"><?= icon('download', 16) ?><span>CSV</span></a> <a class="btn btn--secondary btn--sm" href="/report-center/<?= e($key) ?>?format=xlsx"><?= icon('download', 16) ?><span>Excel</span></a></p>
    <?php endif; ?>
    <p class="result-bar"><?= fa($total) ?> ردیف<?= $total > 500 ? ' (۵۰۰ ردیف اول نمایش داده می‌شود؛ خروجی کامل را دانلود کنید)' : '' ?></p>
    <?php if (!$rows): ?>
        <p class="empty">داده‌ای برای این گزارش یافت نشد.</p>
    <?php else: ?>
        <div class="table-wrap"><table class="table">
            <thead><tr><?php foreach ($d['cols'] as [$label]): ?><th><?= e($label) ?></th><?php endforeach; ?></tr></thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                <?php foreach ($d['cols'] as $k => [, $type]): $v = $r[$k] ?? ''; ?>
                    <td<?= in_array($type, ['money', 'signed', 'num'], true) ? ' class="num"' : '' ?>><?php
                        echo match ($type) {
                            'money' => $v === '' || $v === null ? '—' : money((int) $v),
                            'signed' => ((int) $v < 0 ? '−' : '+') . money(abs((int) $v)),
                            'num' => fa((string) $v),
                            'date' => jdate((string) $v),
                            'datetime' => jdate($v ? (string) $v : null, true),
                            'loanstatus', 'status', 'wtype', 'method' => e($labels[$type][$v] ?? (string) $v),
                            default => e((string) $v) !== '' ? e((string) $v) : '—',
                        };
                    ?></td>
                <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
    <?php endif; ?>
</section>
