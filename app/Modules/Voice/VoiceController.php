<?php
declare(strict_types=1);

namespace App\Modules\Voice;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Env;
use App\Core\Paginator;
use App\Services\Integrations;
use App\Services\Voice\VoiceService;
use App\Services\Voice\VoiceWebhook;

/** گزارش تماس‌های پاسخگوی صوتی، وب‌هوک مرکز تلفن و شبیه‌ساز محلی. متن گفتگو همیشه با e() نمایش داده می‌شود. */
final class VoiceController extends Controller
{
    public const STATUS = ['ringing' => 'در حال زنگ', 'active' => 'در جریان', 'ended' => 'پایان‌یافته', 'transferred' => 'منتقل‌شده', 'failed' => 'ناموفق'];

    /** وب‌هوک عمومی مرکز تلفن؛ احراز با Bearer در VoiceWebhook. */
    public function webhook(): void
    {
        [$code, $body] = VoiceWebhook::handle(
            (int) ($_GET['c'] ?? 0), (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? ''), (string) file_get_contents('php://input', false, null, 0, VoiceService::MAX_BODY + 1),
            (int) ($_SERVER['CONTENT_LENGTH'] ?? 0), (string) ($_SERVER['REMOTE_ADDR'] ?? '')
        );
        http_response_code($code);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        echo json_encode($body, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function index(): void
    {
        $cid = $this->cid();
        $status = $this->input('status');
        $status = isset(self::STATUS[$status]) ? $status : '';
        $q = preg_replace('/\D/', '', $this->input('q')) ?? '';
        $where = 'v.company_id = ?';
        $params = [$cid];
        if ($status !== '') {
            $where .= ' AND v.status = ?';
            $params[] = $status;
        }
        if ($q !== '') {
            $where .= ' AND v.caller_number LIKE ?';
            $params[] = '%' . $q . '%';
        }
        $pg = Paginator::make((int) DB::scalar("SELECT COUNT(*) FROM voice_calls v WHERE $where", $params), (int) $this->input('page', '1'));
        $rows = DB::all("SELECT v.*, c.full_name FROM voice_calls v LEFT JOIN customers c ON c.id = v.customer_id AND c.company_id = v.company_id WHERE $where ORDER BY v.id DESC LIMIT ? OFFSET ?", [...$params, $pg['per'], $pg['offset']]);
        $this->view('voice/index', [
            'title' => 'گزارش تماس‌ها', 'rows' => $rows, 'pg' => $pg, 'status' => $status, 'q' => $q, 'local' => Env::get('APP_ENV') === 'local',
            'on' => VoiceService::enabled($cid), 'webhook' => rtrim((string) Env::get('APP_URL', ''), '/') . '/voice/webhook?c=' . $cid,
        ], 'voice');
    }

    /** راهنمای نصب با تنظیمات آماده‌ی همین شرکت (بدون هیچ رمزی). */
    public function setup(): void
    {
        $cid = $this->cid();
        $url = rtrim((string) Env::get('APP_URL', ''), '/');
        $this->view('voice/setup', [
            'title' => 'راهنمای نصب تلفن', 'cid' => $cid, 'appUrl' => $url, 'hook' => ($url !== '' ? $url : 'https://YOUR-DOMAIN') . '/voice/webhook?c=' . $cid,
            'pbxHost' => Integrations::get('voice_pbx_host', $cid), 'did' => Integrations::get('voice_did', $cid), 'pbx' => Integrations::get('voice_pbx_type', $cid),
            'agi' => BASE_PATH . '/bin/voice-agi.php', 'secretSet' => Integrations::secretIsSet('voice_secret', $cid), 'on' => VoiceService::enabled($cid),
            'human' => Integrations::get('voice_human_number', $cid),
        ], 'voice');
    }

    public function show(array $p): void
    {
        $cid = $this->cid();
        $call = DB::one('SELECT v.*, c.full_name FROM voice_calls v LEFT JOIN customers c ON c.id = v.customer_id AND c.company_id = v.company_id WHERE v.id = ? AND v.company_id = ?', [(int) $p['id'], $cid]) ?? $this->notFound();
        $turns = DB::all('SELECT * FROM voice_turns WHERE call_id = ? AND company_id = ? ORDER BY seq', [(int) $call['id'], $cid]);
        $this->view('voice/show', ['title' => 'تماس ' . (int) $call['id'], 'call' => $call, 'turns' => $turns], 'voice');
    }

    /** پخش فایل صوتی یک نوبت (فقط مسیر مجاز همین شرکت). */
    public function audio(array $p): void
    {
        $cid = $this->cid();
        $t = DB::one('SELECT audio_path FROM voice_turns WHERE id = ? AND company_id = ? AND call_id = ?', [(int) ($_GET['t'] ?? 0), $cid, (int) $p['id']]);
        $full = $t && $t['audio_path'] ? VoiceService::audioFullPath((string) $t['audio_path'], $cid) : null;
        if ($full === null) {
            $this->notFound();
        }
        header('Content-Type: ' . VoiceService::mimeFor($full));
        header('Content-Length: ' . filesize($full));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($full);
        exit;
    }

    public function deleteAudio(array $p): void
    {
        $id = (int) $p['id'];
        DB::one('SELECT id FROM voice_calls WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
        $n = VoiceService::deleteCallAudio($id, $this->cid());
        Audit::log('voice.delete_audio', 'voice_call', $id, ['files' => $n]);
        $this->flash('success', $n > 0 ? 'فایل‌های صوتی حذف شد (متن مکالمه می‌ماند).' : 'فایل صوتی‌ای برای حذف نبود.');
        $this->redirect('/voice-calls/' . $id);
    }

    /** شبیه‌ساز تایپی؛ فقط محیط local و voice_provider=log. */
    public function simulate(): void
    {
        $cid = $this->cid();
        if (Env::get('APP_ENV') !== 'local') {
            $this->notFound();
        }
        $call = null;
        $turns = [];
        $pid = preg_match('/^sim-[a-z0-9]{6,20}$/', (string) ($_GET['call'] ?? '')) ? (string) $_GET['call'] : '';
        if ($pid !== '') {
            $call = DB::one('SELECT * FROM voice_calls WHERE company_id = ? AND provider_call_id = ?', [$cid, $pid]);
            $turns = $call ? DB::all('SELECT * FROM voice_turns WHERE call_id = ? AND company_id = ? ORDER BY seq', [(int) $call['id'], $cid]) : [];
        }
        $this->view('voice/simulate', ['title' => 'شبیه‌ساز تماس', 'call' => $call, 'turns' => $turns, 'pid' => $pid, 'ready' => VoiceService::isSimulator($cid) && VoiceService::enabled($cid)], 'voice');
    }

    public function simulateSend(): void
    {
        $cid = $this->cid();
        if (Env::get('APP_ENV') !== 'local' || !VoiceService::isSimulator($cid) || !VoiceService::enabled($cid)) {
            $this->fail('/voice-calls/simulate', ['شبیه‌ساز فقط با «شبیه‌ساز آزمایشی» و فعال‌بودن پاسخگوی صوتی در محیط توسعه کار می‌کند.']);
        }
        $pid = preg_match('/^sim-[a-z0-9]{6,20}$/', $this->input('call')) ? $this->input('call') : 'sim-' . bin2hex(random_bytes(4));
        $text = mb_substr($this->input('text'), 0, 500);
        if (!DB::one('SELECT id FROM voice_calls WHERE company_id = ? AND provider_call_id = ?', [$cid, $pid])) {
            VoiceWebhook::dispatch($cid, ['event' => 'call.start', 'call_id' => $pid, 'from' => $this->input('from', '09120000000')]);
        }
        if ($this->input('hangup') === '1') {
            VoiceWebhook::dispatch($cid, ['event' => 'call.end', 'call_id' => $pid]);
        } elseif ($text !== '') {
            VoiceWebhook::dispatch($cid, ['event' => 'call.audio', 'call_id' => $pid, 'format' => 'wav', 'audio_base64' => base64_encode($text)]);
        }
        $this->redirect('/voice-calls/simulate?call=' . $pid);
    }
}
