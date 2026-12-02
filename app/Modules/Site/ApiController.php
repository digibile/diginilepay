<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\ApiService;

/** API فقط‌خواندنی نسخه‌ی 1 (JSON، توکن Bearer). هیچ نوشتنی ندارد؛ هر توکن به یک شرکت و چند دامنه محدود است. */
final class ApiController extends Controller
{
    private array $tok = [];

    private function out(int $status, array $body): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    private function auth(string $scope): void
    {
        $h = (string) ($_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        [$t, $code, $msg] = ApiService::authenticate($h);
        if (!$t) {
            if ($code === 401) {
                header('WWW-Authenticate: Bearer');
            }
            $this->out($code, ['error' => $msg]);
        }
        if ($scope !== '' && !ApiService::has($t, $scope)) {
            $this->out(403, ['error' => 'این توکن دامنه‌ی «' . $scope . '» را ندارد.']);
        }
        $this->tok = $t;
    }

    private function co(): int
    {
        return (int) $this->tok['company_id'];
    }

    /** @return array{0:int,1:int,2:int} [صفحه، تعداد، آفست] */
    private function page(): array
    {
        $per = max(1, min(100, (int) $this->input('per', '20')));
        $pg = max(1, (int) $this->input('page', '1'));
        return [$pg, $per, ($pg - 1) * $per];
    }

    private function customerOut(array $c): array
    {
        $pii = ApiService::has($this->tok, 'pii:read');
        return [
            'id' => (int) $c['id'], 'full_name' => $c['full_name'],
            'national_code' => $pii ? $c['national_code'] : ApiService::maskNational((string) $c['national_code']),
            'mobile' => $pii ? $c['mobile'] : ApiService::maskMobile((string) $c['mobile']),
            'credit_limit' => (int) $c['credit_limit'], 'wallet_balance' => (int) $c['wallet_balance'], 'status' => $c['status'], 'created_at' => $c['created_at'],
        ];
    }

    public function ping(): void
    {
        $this->auth('');
        $this->out(200, ['ok' => true, 'company_id' => $this->co(), 'scopes' => explode(',', (string) $this->tok['scopes']), 'time' => date('c')]);
    }

    public function customers(): void
    {
        $this->auth('customers:read');
        [$pg, $per, $off] = $this->page();
        $where = 'company_id = ?';
        $par = [$this->co()];
        if (in_array($this->input('status'), ['active', 'blocked'], true)) {
            $where .= ' AND status = ?';
            $par[] = $this->input('status');
        }
        $total = (int) DB::scalar("SELECT COUNT(*) FROM customers WHERE $where", $par);
        $rows = DB::all("SELECT * FROM customers WHERE $where ORDER BY id LIMIT $per OFFSET $off", $par);
        $this->out(200, ['data' => array_map(fn ($c) => $this->customerOut($c), $rows), 'meta' => ['page' => $pg, 'per' => $per, 'total' => $total]]);
    }

    public function customer(array $p): void
    {
        $this->auth('customers:read');
        $c = DB::one('SELECT * FROM customers WHERE id = ? AND company_id = ?', [$p['id'], $this->co()]);
        $c ? $this->out(200, ['data' => $this->customerOut($c)]) : $this->out(404, ['error' => 'یافت نشد.']);
    }

    private function loanOut(array $l): array
    {
        return ['id' => (int) $l['id'], 'customer_id' => (int) $l['customer_id'], 'principal' => (int) $l['principal'], 'months' => (int) $l['months'],
            'annual_rate_percent' => (float) $l['annual_rate_percent'], 'fee_amount' => (int) $l['fee_amount'], 'total_interest' => (int) $l['total_interest'],
            'total_payable' => (int) $l['total_payable'], 'status' => $l['status'], 'created_at' => $l['created_at']];
    }

    public function loans(): void
    {
        $this->auth('loans:read');
        [$pg, $per, $off] = $this->page();
        $where = 'company_id = ?';
        $par = [$this->co()];
        if (in_array($this->input('status'), ['pending', 'active', 'rejected', 'closed'], true)) {
            $where .= ' AND status = ?';
            $par[] = $this->input('status');
        }
        if ((int) $this->input('customer_id', '0') > 0) {
            $where .= ' AND customer_id = ?';
            $par[] = (int) $this->input('customer_id');
        }
        $total = (int) DB::scalar("SELECT COUNT(*) FROM loans WHERE $where", $par);
        $rows = DB::all("SELECT * FROM loans WHERE $where ORDER BY id LIMIT $per OFFSET $off", $par);
        $this->out(200, ['data' => array_map(fn ($l) => $this->loanOut($l), $rows), 'meta' => ['page' => $pg, 'per' => $per, 'total' => $total]]);
    }

    private function instOut(array $i): array
    {
        return ['id' => (int) $i['id'], 'loan_id' => (int) $i['loan_id'], 'seq' => (int) $i['seq'], 'due_date' => $i['due_date'], 'amount' => (int) $i['amount'],
            'paid_amount' => (int) $i['paid_amount'], 'status' => $i['status'], 'paid_at' => $i['paid_at']];
    }

    public function loan(array $p): void
    {
        $this->auth('loans:read');
        $l = DB::one('SELECT * FROM loans WHERE id = ? AND company_id = ?', [$p['id'], $this->co()]) ?? $this->out(404, ['error' => 'یافت نشد.']);
        $d = $this->loanOut($l);
        if (ApiService::has($this->tok, 'installments:read')) {
            $d['installments'] = array_map(fn ($i) => $this->instOut($i), DB::all('SELECT * FROM installments WHERE loan_id = ? AND company_id = ? ORDER BY seq', [$l['id'], $this->co()]));
        }
        $this->out(200, ['data' => $d]);
    }

    public function installments(): void
    {
        $this->auth('installments:read');
        [$pg, $per, $off] = $this->page();
        $where = 'company_id = ?';
        $par = [$this->co()];
        $st = $this->input('status');
        if ($st === 'overdue') {
            $where .= " AND status <> 'paid' AND due_date < ?";
            $par[] = date('Y-m-d');
        } elseif (in_array($st, ['due', 'partial', 'paid'], true)) {
            $where .= ' AND status = ?';
            $par[] = $st;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $this->input('due_before'))) {
            $where .= ' AND due_date <= ?';
            $par[] = $this->input('due_before');
        }
        $total = (int) DB::scalar("SELECT COUNT(*) FROM installments WHERE $where", $par);
        $rows = DB::all("SELECT * FROM installments WHERE $where ORDER BY due_date, id LIMIT $per OFFSET $off", $par);
        $this->out(200, ['data' => array_map(fn ($i) => $this->instOut($i), $rows), 'meta' => ['page' => $pg, 'per' => $per, 'total' => $total]]);
    }
}
