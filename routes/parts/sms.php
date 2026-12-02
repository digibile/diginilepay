<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $r->post('/sms-templates/test', [\App\Modules\Lending\SmsTemplateController::class, 'test'], 'sms.manage');
};
