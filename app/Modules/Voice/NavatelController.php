<?php
declare(strict_types=1);

namespace App\Modules\Voice;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Paginator;
use App\Services\Voice\NavatelService;

/** وب‌هوک رویداد تماس نواتل (عمومی، احراز با هدر ApiKey)، فهرست تماس‌های مرکز تلفن و Click-to-dial از صف پیگیری. */
final class NavatelController extends Controller
{
    private const MAX_BODY = 20000;

    public function webhook(array $p): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $cid = (int) ($p['company'] ?? 0);
        $key = (string) ($_SERVER['HTTP_APIKEY'] ?? '');
        $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
        if (!NavatelService::authorize($cid, $key)) {
            http_response_code(401);
            echo json_encode(['error' => 'unauthorized']);
            exit;
        }
        if ($len > self::MAX_BODY) {
            http_response_code(413);
            echo json_encode(['error' => 'too large']);
            exit;
        }
        $body = json_decode((string) file_get_contents('php://input', false, null, 0, self::MAX_BODY + 1), true);
        if (!is_array($body)) {
            http_response_code(400);
            echo json_encode(['error' => 'invalid json']);
            exit;
        }
        [$code, $out] = NavatelService::handleEvent($cid, $body);
        http_response_code($code);
        echo json_encode($out);
        exit;
    }

    public function index(): void
    {
        $cid = $this->cid();
        $dir = in_array($this->input('dir'), ['in', 'out'], true) ? $this->input('dir') : '';
        $state = isset(NavatelService::STATES[$this->input('state')]) ? $this->input('state') : '';
        $where = 'company_id = ?';
        $params = [$cid];
        if ($dir !== '') {
            $where .= ' AND direction = ?';
            $params[] = $dir;
        }
        if ($state !== '') {
            $where .= ' AND state = ?';
            $params[] = $state;
        }
        $pg = Paginator::make((int) DB::scalar("SELECT COUNT(*) FROM pbx_calls WHERE $where", $params), (int) $this->input('page', '1'));
        $rows = DB::all("SELECT * FROM pbx_calls WHERE $where ORDER BY event_time DESC, id DESC LIMIT ? OFFSET ?", [...$params, $pg['per'], $pg['offset']]);
        // خلاصه‌ی ۷ روز اخیر (فقط تماس‌های ورودیِ پایان‌یافته)
        $since = date('Y-m-d 00:00:00', strtotime('-6 days'));
        $days = [];
        for ($i = 6; $i >= 0; $i--) {
            $days[date('Y-m-d', strtotime("-$i days"))] = ['total' => 0, 'answered' => 0, 'missed' => 0, 'talk' => 0];
        }
        foreach (DB::all("SELECT SUBSTR(event_time, 1, 10) AS d, state, COUNT(*) AS n, SUM(duration) AS dur FROM pbx_calls WHERE company_id = ? AND direction = 'in' AND last_event = 'hangup' AND event_time >= ? GROUP BY SUBSTR(event_time, 1, 10), state", [$cid, $since]) as $r) {
            if (!isset($days[$r['d']])) {
                continue;
            }
            $days[$r['d']]['total'] += (int) $r['n'];
            if ($r['state'] === 'answered') {
                $days[$r['d']]['answered'] += (int) $r['n'];
                $days[$r['d']]['talk'] += (int) $r['dur'];
            } else {
                $days[$r['d']]['missed'] += (int) $r['n'];
            }
        }
        $this->view('pbx/index', ['title' => 'تماس‌های مرکز تلفن', 'days' => $days, 'rows' => $rows, 'pg' => $pg, 'dir' => $dir, 'state' => $state, 'on' => NavatelService::enabled($cid), 'hook' => rtrim((string) \App\Core\Env::get('APP_URL', ''), '/') . '/api/navatel/' . $cid . '/Voip/Call'], 'pbx');
    }

    public function dial(array $p): void
    {
        $cid = $this->cid();
        $cb = DB::one("SELECT id, phone FROM callbacks WHERE id = ? AND company_id = ? AND status = 'open'", [(int) $p['id'], $cid]) ?? $this->notFound();
        [$ok, $msg] = NavatelService::clickToDial($cid, (string) $cb['phone']);
        Audit::log('navatel.dial', 'callback', (int) $cb['id'], ['ok' => $ok]);
        $this->flash($ok ? 'success' : 'error', $msg);
        $this->redirect('/callbacks');
    }
}
