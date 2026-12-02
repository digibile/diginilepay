<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Voice\CallbackController::class;
    $r->get('/callbacks', [$c, 'index'], 'sms.manage');
    $r->post('/callbacks', [$c, 'store'], 'sms.manage');
    $r->post('/callbacks/{id}/close', [$c, 'close'], 'sms.manage');
    $r->post('/callbacks/{id}/cancel', [$c, 'cancel'], 'sms.manage');
};
