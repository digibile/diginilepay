<?php
/** @var string $type @var array $row @var string $href @var string $perm @var string $label @var string $size */
use App\Core\Auth;
use App\Services\EditLock;
if (!Auth::can($perm)) { return; }
$label = $label ?? 'ویرایش';
$size = $size ?? 'sm';
$lock = EditLock::check(Auth::companyId(), $type, $row);
if ($lock === null): ?>
<a class="btn btn--ghost btn--<?= e($size) ?>" href="<?= e($href) ?>"><?= icon('edit', 16) ?><span><?= e($label) ?></span></a>
<?php else: ?>
<a class="btn btn--ghost btn--<?= e($size) ?> is-locked" href="<?= e($lock['via'][1]) ?>" title="<?= e($lock['reason'] . ' ویرایش از طریق: ' . $lock['via'][0]) ?>"><?= icon('lock', 16) ?><span><?= e($label) ?></span></a>
<?php endif; ?>
