<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Paginator;
use App\Services\CsatService;

/** صفحه‌ی عمومی نظرسنجی (فقط با توکن) و گزارش مدیریتی رضایت. */
final class CsatController extends Controller
{
    private function load(): array
    {
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        return CsatService::byToken($this->input('t')) ?? $this->notFound();
    }

    public function form(): void
    {
        $s = $this->load();
        $this->view('csat/form', ['title' => 'نظرسنجی رضایت', 's' => $s, 'state' => $s['answered_at'] !== null ? 'answered' : ($s['expires_at'] < date('Y-m-d H:i:s') ? 'expired' : 'open')], 'csat', 'auth');
    }

    public function submit(): void
    {
        $s = $this->load();
        $res = CsatService::answer($s, (int) $this->input('score', '0'), $this->input('comment'));
        $s = CsatService::byToken($s['token']) ?? $s;
        $this->view('csat/form', ['title' => 'نظرسنجی رضایت', 's' => $s, 'state' => $res === 'ok' ? 'thanks' : ($res === 'invalid' ? 'open' : $res), 'error' => $res === 'invalid' ? 'امتیاز را از ۱ تا ۵ انتخاب کنید.' : null], 'csat', 'auth');
    }

    public function report(): void
    {
        $cid = $this->cid();
        $dist = array_fill(1, 5, 0);
        foreach (DB::all('SELECT score, COUNT(*) AS n FROM csat_surveys WHERE company_id = ? AND score IS NOT NULL GROUP BY score', [$cid]) as $r) {
            $dist[(int) $r['score']] = (int) $r['n'];
        }
        $answered = array_sum($dist);
        $sent = (int) DB::scalar('SELECT COUNT(*) FROM csat_surveys WHERE company_id = ?', [$cid]);
        $avg = $answered > 0 ? round(array_sum(array_map(static fn ($k, $v) => $k * $v, array_keys($dist), $dist)) / $answered, 2) : null;
        $pg = Paginator::make((int) DB::scalar('SELECT COUNT(*) FROM csat_surveys WHERE company_id = ? AND score IS NOT NULL', [$cid]), (int) $this->input('page', '1'));
        $rows = DB::all('SELECT s.*, COALESCE(k.subject, \'تماس تلفنی\') AS subject, c.full_name FROM csat_surveys s LEFT JOIN tickets k ON k.id = s.ticket_id AND k.company_id = s.company_id LEFT JOIN customers c ON c.id = s.customer_id AND c.company_id = s.company_id WHERE s.company_id = ? AND s.score IS NOT NULL ORDER BY s.answered_at DESC LIMIT ? OFFSET ?', [$cid, $pg['per'], $pg['offset']]);
        $this->view('csat/report', ['title' => 'رضایت مشتریان', 'dist' => $dist, 'answered' => $answered, 'sent' => $sent, 'avg' => $avg, 'rows' => $rows, 'pg' => $pg, 'on' => CsatService::enabled($cid)], 'csat');
    }
}
