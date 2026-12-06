<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $r->get('/dp/{slug}', [\App\Modules\Site\LegacyModuleController::class, 'show']);

    // صفحه‌های ویژه (باید پیش از مسیر عمومی ماژول‌ها ثبت شوند)
    $t = \App\Modules\Site\DpToolsController::class;
    $r->get('/m/command', [$t, 'command'], 'dp.view');
    $r->get('/m/server-health', [$t, 'serverHealth'], 'dp.view');
    $r->get('/m/jobs', [$t, 'jobs'], 'dp.view');
    $r->get('/m/backups', [$t, 'backups'], 'dp.view');
    $r->post('/m/backups/run', [$t, 'backupRun'], 'dp.manage');
    $r->get('/m/backups/download', [$t, 'backupDownload'], 'dp.manage');
    $r->post('/m/backups/full/run', [$t, 'backupFullRun'], 'dp.manage');
    $r->get('/m/backups/full/download', [$t, 'backupFullDownload'], 'dp.manage');
    $r->get('/m/role-dashboards', [$t, 'roles'], 'dp.view');
    $r->get('/m/erp', [$t, 'erp'], 'dp.view');

    // ماژول‌های تعریف‌محور: واریز، استعلام، انتقال، متغیر، کارت و عملیات سازمانی
    $m = \App\Modules\Site\ModuleController::class;
    $r->get('/m/{slug}', [$m, 'index'], 'dp.view');
    $r->get('/m/{slug}/create', [$m, 'create'], 'dp.manage');
    $r->post('/m/{slug}', [$m, 'store'], 'dp.manage');
    $r->get('/m/{slug}/{id}/edit', [$m, 'edit'], 'dp.manage');
    $r->post('/m/{slug}/{id}', [$m, 'update'], 'dp.manage');
    $r->post('/m/{slug}/{id}/status', [$m, 'status'], 'dp.manage');
    $r->post('/m/{slug}/{id}/delete', [$m, 'delete'], 'dp.manage');
};
