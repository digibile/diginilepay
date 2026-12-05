<?php
declare(strict_types=1);
return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Lending\ContractController::class;
    $r->get('/contracts', [$c, 'index'], 'contracts.manage');
    $a = \App\Modules\Site\AiHubController::class;
    $r->get('/ai-providers', [$a, 'index'], 'integrations.manage');
    $r->post('/ai-providers/install', [$a, 'install'], 'integrations.manage');
    $r->post('/ai-providers/test', [$a, 'test'], 'integrations.manage');
    $r->post('/ai-providers/disable', [$a, 'disable'], 'integrations.manage');
    $r->post('/ai-providers/remove-key', [$a, 'removeKey'], 'integrations.manage');
    $r->post('/ai-providers/settings', [$a, 'settings'], 'integrations.manage');
};
