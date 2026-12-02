<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\UserError;
use App\Services\AiService;

/** نقطه‌ی JSON دستیار نوشتن؛ فقط متن برمی‌گرداند و چیزی ذخیره یا ارسال نمی‌کند. */
final class AiController extends Controller
{
    public function generate(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $ph = array_filter(explode(',', $this->input('placeholders')), static fn ($p) => $p !== '');
        try {
            $r = AiService::generate($this->cid(), Auth::id(), $this->input('purpose'), $this->input('mode') === 'improve' ? 'improve' : 'write', [
                'instruction' => $this->input('instruction'), 'current' => $this->input('current'), 'context' => $this->input('context'),
                'placeholders' => array_values($ph), 'max' => (int) $this->input('max', '0'), 'label' => $this->input('label'),
            ]);
            echo json_encode(['ok' => true, 'text' => $r['text'], 'remaining' => $r['remaining']], JSON_UNESCAPED_UNICODE);
        } catch (UserError $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}
