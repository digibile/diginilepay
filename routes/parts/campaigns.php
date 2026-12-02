<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Site\CampaignController::class;
    $r->get('/campaigns', [$c, 'index'], 'sms.manage');
    $r->post('/campaigns', [$c, 'store'], 'sms.manage');
    $r->get('/campaigns/{id}', [$c, 'show'], 'sms.manage');
    $r->post('/campaigns/{id}/send', [$c, 'send'], 'sms.manage');
    $r->post('/campaigns/{id}/cancel', [$c, 'cancel'], 'sms.manage');
};
