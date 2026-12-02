<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Lending\LegalCaseController::class;
    $r->get('/legal', [$c, 'index'], 'collections.view');
    $r->post('/legal', [$c, 'store'], 'collections.manage');
    $r->get('/legal/{id}', [$c, 'show'], 'collections.view');
    $r->post('/legal/{id}/note', [$c, 'note'], 'collections.manage');
    $r->post('/legal/{id}/advance', [$c, 'advance'], 'collections.manage');
    $r->post('/legal/{id}/close', [$c, 'close'], 'collections.manage');
};
