<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\LimitRequestService;

final class LimitRequestController extends Controller
{
    public function index(): void
    {
        $status = in_array($this->input('status'), ['pending', 'approved', 'rejected', 'cancelled'], true) ? $this->input('status') : 'pending';
        $rows = DB::all(
            'SELECT r.*, cu.full_name, cu.id AS cid, ru.full_name AS requester, du.full_name AS decider FROM limit_requests r
             JOIN customers cu ON cu.id = r.customer_id JOIN users ru ON ru.id = r.requested_by LEFT JOIN users du ON du.id = r.decided_by
             WHERE r.company_id = ? AND r.status = ? ORDER BY r.id DESC LIMIT 100',
            [$this->cid(), $status]
        );
        $this->view('credit-requests/index', ['title' => 'تأیید سقف اعتبار', 'rows' => $rows, 'status' => $status, 'me' => Auth::id(), 'threshold' => LimitRequestService::threshold($this->cid())], 'credit-requests');
    }

    public function decide(array $p): void
    {
        $approve = $this->input('decision') === 'approve';
        try {
            LimitRequestService::decide($this->cid(), (int) $p['id'], $approve, Auth::id(), $this->input('note'));
            $this->flash('success', $approve ? 'تأیید شد و سقف جدید اعمال شد.' : 'درخواست رد شد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/credit-requests');
    }
}
