<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\ApprovalService;

final class ApprovalController extends Controller
{
    public function index(): void
    {
        $status = array_key_exists($this->input('status'), ApprovalService::STATUS) ? $this->input('status') : 'pending';
        $rows = DB::all(
            "SELECT a.*, ru.full_name AS requester, du.full_name AS decider,
                    CASE WHEN a.kind = 'customer_block' THEN (SELECT full_name FROM customers WHERE id = a.target_id) WHEN a.kind = 'settlement' THEN (SELECT name FROM merchants WHERE id = a.target_id) ELSE NULL END AS target_name
             FROM approvals a JOIN users ru ON ru.id = a.requested_by LEFT JOIN users du ON du.id = a.decided_by
             WHERE a.company_id = ? AND a.status = ? ORDER BY a.id DESC LIMIT 100",
            [$this->cid(), $status]
        );
        $this->view('approvals/index', ['title' => 'تأییدهای دومرحله‌ای', 'rows' => $rows, 'status' => $status, 'me' => Auth::id()], 'approvals');
    }

    public function decide(array $p): void
    {
        $approve = $this->input('decision') === 'approve';
        try {
            $this->flash('success', ApprovalService::decide($this->cid(), (int) $p['id'], $approve, Auth::id(), $this->input('note')));
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/approvals');
    }
}
