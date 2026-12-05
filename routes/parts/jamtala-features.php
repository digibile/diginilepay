<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $s = \App\Modules\Site\SlideController::class;
    $r->get('/home-slides', [$s, 'index'], 'site.manage');
    $r->post('/home-slides', [$s, 'save'], 'site.manage');
    $r->post('/home-slides/{id}/delete', [$s, 'delete'], 'site.manage');

    $c = \App\Modules\Site\ChecklistController::class;
    $r->get('/checklists', [$c, 'index'], 'integrations.manage');
    $r->post('/checklists', [$c, 'save'], 'integrations.manage');
    $r->post('/checklists/starters', [$c, 'starters'], 'integrations.manage');
    $r->post('/checklists/{id}/delete', [$c, 'delete'], 'integrations.manage');
    $r->post('/checklists/toggle', [$c, 'toggle'], 'dashboard.view');
};
