<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Site\ExchangeController::class;
    $r->get('/exchange', [$c, 'index']);
    $r->get('/exchange/errors', [$c, 'errors']);
    $r->post('/exchange/chunk', [$c, 'chunk']);
    $r->post('/exchange/finish', [$c, 'finish']);
    $r->post('/exchange/run', [$c, 'run']);
    $r->get('/exchange/{slug}/template', [$c, 'template']);
    $r->get('/exchange/{slug}/export', [$c, 'export']);
};
