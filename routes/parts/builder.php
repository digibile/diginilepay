<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $fb = \App\Modules\Site\FormBuilderController::class;
    $pb = \App\Modules\Site\PageBuilderController::class;
    $tb = \App\Modules\Site\BuilderTemplateController::class;
    $pub = \App\Modules\Site\PublicBuilderController::class;
    $perm = 'builder.manage';

    $r->get('/forms', [$fb, 'index'], $perm);
    $r->post('/forms', [$fb, 'create'], $perm);
    $r->post('/forms/preview', [$fb, 'preview'], $perm);
    $r->get('/forms/{id}', [$fb, 'edit'], $perm);
    $r->post('/forms/{id}', [$fb, 'save'], $perm);
    $r->post('/forms/{id}/duplicate', [$fb, 'duplicate'], $perm);
    $r->post('/forms/{id}/delete', [$fb, 'delete'], $perm);
    $r->get('/forms/{id}/submissions', [$fb, 'submissions'], $perm);
    $r->get('/forms/{id}/submissions/{sid}', [$fb, 'submission'], $perm);
    $r->post('/forms/{id}/submissions/{sid}/delete', [$fb, 'deleteSubmission'], $perm);

    $r->get('/pages', [$pb, 'index'], $perm);
    $r->post('/pages', [$pb, 'create'], $perm);
    $r->post('/pages/preview', [$pb, 'preview'], $perm);
    $r->post('/pages/image', [$pb, 'image'], $perm);
    $r->get('/pages/{id}', [$pb, 'edit'], $perm);
    $r->post('/pages/{id}', [$pb, 'save'], $perm);
    $r->post('/pages/{id}/duplicate', [$pb, 'duplicate'], $perm);
    $r->post('/pages/{id}/delete', [$pb, 'delete'], $perm);

    $r->get('/builder-templates', [$tb, 'index'], $perm);
    $r->post('/builder-templates', [$tb, 'save'], $perm);
    $r->post('/builder-templates/create', [$tb, 'create'], $perm);
    $r->post('/builder-templates/{id}/delete', [$tb, 'delete'], $perm);

    $r->get('/f/{slug}', [$pub, 'show'], null, true);
    $r->post('/f/{slug}', [$pub, 'submit'], null, true);
    $r->get('/p/{slug}', [$pub, 'page'], null, true);
};
