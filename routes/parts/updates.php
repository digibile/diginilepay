<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Site\UpdateController::class;
    $r->get('/updates', [$c, 'index'], 'system.update');
    $r->post('/updates/upload', [$c, 'upload'], 'system.update');
    $r->post('/updates/limits', [$c, 'saveLimits'], 'system.update');
    $r->post('/updates/chunk', [$c, 'chunk'], 'system.update');
    $r->post('/updates/abort', [$c, 'abort'], 'system.update');
    $r->post('/updates/finish', [$c, 'finish'], 'system.update');
    $r->post('/updates/local', [$c, 'local'], 'system.update');
    $r->get('/updates/review', [$c, 'review'], 'system.update');
    $r->post('/updates/install', [$c, 'install'], 'system.update');
    $r->get('/updates/{id}/download', [$c, 'download'], 'system.update');
    $r->get('/updates/{id}', [$c, 'show'], 'system.update');
    $r->post('/updates/{id}/rollback', [$c, 'rollback'], 'system.update');
};
