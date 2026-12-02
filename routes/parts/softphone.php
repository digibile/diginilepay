<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Voice\SoftphoneController::class;
    $r->get('/softphone', [$c, 'index'], 'softphone.use');
    $r->get('/softphone/config', [$c, 'config'], 'softphone.use');
};
