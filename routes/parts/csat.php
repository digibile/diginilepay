<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Site\CsatController::class;
    $r->get('/csat', [$c, 'form'], null, true);
    $r->post('/csat', [$c, 'submit'], null, true);
    $r->get('/csat-report', [$c, 'report'], 'sms.manage');
};
