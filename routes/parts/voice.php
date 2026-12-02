<?php
declare(strict_types=1);

return static function (\App\Core\Router $r): void {
    $c = \App\Modules\Voice\VoiceController::class;
    $r->postExternal('/voice/webhook', [$c, 'webhook']);
    $r->get('/voice-calls', [$c, 'index'], 'sms.manage');
    $r->get('/voice-calls/setup', [$c, 'setup'], 'sms.manage');
    $r->get('/voice-calls/simulate', [$c, 'simulate'], 'sms.manage');
    $r->post('/voice-calls/simulate', [$c, 'simulateSend'], 'sms.manage');
    $r->get('/voice-calls/{id}', [$c, 'show'], 'sms.manage');
    $r->get('/voice-calls/{id}/audio', [$c, 'audio'], 'sms.manage');
    $r->post('/voice-calls/{id}/delete-audio', [$c, 'deleteAudio'], 'sms.manage');
};
