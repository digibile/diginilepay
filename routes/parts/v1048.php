<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Site\SlideController::class;
    $r->get('/home-slides', [$c, 'index'], 'site.manage');
    $r->post('/home-slides', [$c, 'save'], 'site.manage');
    $r->post('/home-slides/{id}/delete', [$c, 'delete'], 'site.manage');
    $r->get('/contracts', [\App\Modules\Lending\ContractController::class, 'index'], 'contracts.manage');
    $k = \App\Modules\Site\ChecklistController::class;
    $r->get('/checklists', [$k, 'index'], 'integrations.manage');
    $r->post('/checklists', [$k, 'save'], 'integrations.manage');
    $r->post('/checklists/starters', [$k, 'starters'], 'integrations.manage');
    $r->post('/checklists/{id}/delete', [$k, 'delete'], 'integrations.manage');
    $r->post('/checklists/toggle', [$k, 'toggle'], 'dashboard.view');
    $a = \App\Modules\Site\AiHubController::class;
    $r->get('/ai-providers', [$a, 'index'], 'integrations.manage');
    $r->post('/ai-providers/install', [$a, 'install'], 'integrations.manage');
    $r->post('/ai-providers/test', [$a, 'test'], 'integrations.manage');
    $r->post('/ai-providers/disable', [$a, 'disable'], 'integrations.manage');
    $r->post('/ai-providers/remove-key', [$a, 'removeKey'], 'integrations.manage');
    $r->post('/ai-providers/settings', [$a, 'settings'], 'integrations.manage');
};
