<?php
/**
 * سلول نام با آواتار حرف اول.
 * @var string $label  @var string|null $href  @var string|null $sub (زیرعنوان کم‌رنگ)
 */
$label = trim((string) ($label ?? ""));
$ch = $label !== '' ? mb_substr(ltrim($label, '#'), 0, 1) : '؟';
$tone = 1 + (crc32($label) % 6);
$sub = (string) ($sub ?? '');
$tag = !empty($href) ? 'a' : 'span';
?>
<<?= $tag ?> class="cell-person"<?= !empty($href) ? ' href="' . e($href) . '"' : '' ?>><span class="av av--<?= (int) $tone ?>" aria-hidden="true"><?= e($ch) ?></span><span class="cell-person__txt"><?= e($label !== '' ? $label : "—") ?><?php if ($sub !== ''): ?><small><?= e($sub) ?></small><?php endif; ?></span></<?= $tag ?>>
