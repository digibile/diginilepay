<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $r->get('/go-live', [\App\Modules\Site\GoLiveController::class, 'index'], 'integrations.manage');
};
