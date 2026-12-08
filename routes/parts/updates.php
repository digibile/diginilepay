<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Site\UpdateController::class;
    $r->get('/updates', [$c, 'index'], 'system.update');
    $r->post('/updates/latest', [$c, 'latest'], 'system.update');
    $g = \App\Modules\Site\GithubSyncController::class;
    $r->get('/github-sync', [$g, 'index'], 'system.update');
    $r->post('/github-sync/settings', [$g, 'save'], 'system.update');
    $r->post('/github-sync/test', [$g, 'test'], 'system.update');
    $r->post('/github-sync/fetch-package', [$g, 'fetchPackage'], 'system.update');
    $r->post('/github-sync/scan', [$g, 'scan'], 'system.update');
    $r->post('/github-sync/publish', [$g, 'publish'], 'system.update');
    $m = \App\Modules\Site\MaintenanceController::class;
    $r->post('/maintenance/clear-cache', [$m, 'clear'], 'system.update');
    $r->post('/maintenance/sync-assets', [$m, 'sync'], 'system.update');
    $r->post('/maintenance/verify', [$m, 'verify'], 'system.update');
    $r->post('/updates/upload', [$c, 'upload'], 'system.update');
    $r->post('/updates/limits', [$c, 'saveLimits'], 'system.update');
    $r->post('/updates/chunk', [$c, 'chunk'], 'system.update');
    $r->post('/updates/finish', [$c, 'finish'], 'system.update');
    $r->post('/updates/local', [$c, 'local'], 'system.update');
    $r->get('/updates/review', [$c, 'review'], 'system.update');
    $r->post('/updates/install', [$c, 'install'], 'system.update');
    if (method_exists($c, 'downloadPackage')) {
        // نسخه‌های قدیمی‌تر این متد را ندارند؛ در درخواست نصب، کلاس کنترلر از قبل بارگذاری شده است.
        // مسیر پس از شروع درخواست بعدی و بارگذاری نسخه‌ی جدید کنترلر فعال می‌شود.
        $r->get('/updates/{id}/package', [$c, 'downloadPackage'], 'system.update');
    }
    $r->get('/updates/{id}', [$c, 'show'], 'system.update');
    $r->post('/updates/{id}/rollback', [$c, 'rollback'], 'system.update');
};
