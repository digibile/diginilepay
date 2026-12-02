<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Controller;
use App\Services\SmsWebhookService;

/** نقطه‌ی عمومی دریافت گزارش تحویل پیامک: /sms/webhook/{provider}?t=TOKEN (GET یا POST). پاسخ بدون جزئیات داخلی. */
final class SmsWebhookController extends Controller
{
    public function receive(array $p): void
    {
        $params = array_merge($_GET, $_POST);
        if (!$params && ($raw = file_get_contents('php://input')) !== false && $raw !== '') {
            $j = json_decode($raw, true);
            $params = is_array($j) ? $j : [];
        }
        $token = (string) ($_GET['t'] ?? $_SERVER['HTTP_X_WEBHOOK_TOKEN'] ?? '');
        unset($params['t']);
        $r = SmsWebhookService::handle((string) $p['slug'], $token, array_map(static fn ($v) => is_scalar($v) ? (string) $v : '', $params), $_SERVER['REMOTE_ADDR'] ?? '');
        http_response_code($r['code']);
        header('Content-Type: text/plain; charset=utf-8');
        header('Cache-Control: no-store');
        echo $r['code'] === 200 ? 'ok' : 'error';
        exit;
    }
}
