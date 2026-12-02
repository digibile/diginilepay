<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Voice\NavatelController::class;
    // نواتل به آدرس پایه، پسوندهایی مثل /answer و /hangup اضافه می‌کند؛ هر دو شکل پذیرفته می‌شود.
    $r->postExternal('/api/navatel/{company}/Voip/Call', [$c, 'webhook']);
    $r->postExternal('/api/navatel/{company}/Voip/Call/{slug}', [$c, 'webhook']);
    $r->get('/pbx-calls', [$c, 'index'], 'sms.manage');
    $r->post('/callbacks/{id}/dial', [$c, 'dial'], 'sms.manage');
};
