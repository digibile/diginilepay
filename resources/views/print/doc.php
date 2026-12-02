<?php /** @var array $doc */
foreach ($doc['sections'] as $s): ?>
<section class="psec">
    <?php if (!empty($s['title'])): ?><h2><?= e($s['title']) ?></h2><?php endif; ?>
    <?php if (!empty($s['pairs'])): ?>
        <div class="pgrid"><?php foreach ($s['pairs'] as [$k, $v]): ?><div><span><?= e((string) $k) ?></span><b><?= e((string) $v) ?></b></div><?php endforeach; ?></div>
    <?php endif; ?>
    <?php if (!empty($s['table'])): $t = $s['table']; $num = $t['num'] ?? []; ?>
        <table class="ptable">
            <thead><tr><?php foreach ($t['head'] as $i => $h): ?><th class="<?= in_array($i, $num, true) ? 'num' : '' ?>"><?= e((string) $h) ?></th><?php endforeach; ?></tr></thead>
            <tbody><?php foreach ($t['rows'] as $row): ?><tr><?php foreach ($row as $i => $c): ?><td class="<?= in_array($i, $num, true) ? 'num' : '' ?>"><?= e((string) $c) ?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody>
            <?php if (!empty($t['foot'])): ?><tfoot><tr><?php foreach ($t['foot'] as $i => $c): ?><th class="<?= in_array($i, $num, true) ? 'num' : '' ?>"><?= e((string) $c) ?></th><?php endforeach; ?></tr></tfoot><?php endif; ?>
        </table>
    <?php endif; ?>
    <?php if (!empty($s['note'])): ?><p class="pnote"><?= e($s['note']) ?></p><?php endif; ?>
</section>
<?php endforeach; ?>
<div class="psign"><?php foreach (($doc['signs'] ?? ['تنظیم‌کننده', 'تأییدکننده', 'مهر و امضا']) as $sg): ?><div><?= e($sg) ?></div><?php endforeach; ?></div>
