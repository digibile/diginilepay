<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Site\EmailNotificationController::class;
    $r->get('/notifications/email', [$c, 'index'], 'sms.manage');
    $r->post('/notifications/email/send', [$c, 'send'], 'sms.manage');
    $r->post('/notifications/email/flush', [$c, 'flush'], 'sms.manage');
    $r->post('/notifications/email/{id}/retry', [$c, 'retry'], 'sms.manage');
};
