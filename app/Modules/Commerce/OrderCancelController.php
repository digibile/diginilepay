<?php
declare(strict_types=1);

namespace App\Modules\Commerce;

use App\Core\Controller;
use App\Core\UserError;
use App\Services\RefundService;

final class OrderCancelController extends Controller
{
    public function cancel(array $p): void
    {
        try {
            $o = \App\Core\Database::one('SELECT id, total, payment_type, status FROM orders WHERE id = ? AND company_id = ?', [(int) $p['id'], $this->cid()]) ?? $this->notFound();
            if ($o['payment_type'] === 'cash' && $o['status'] === 'confirmed' && \App\Services\ApprovalService::refundNeeds($this->cid(), (int) $o['total'])) {
                $reason = trim($this->input('reason'));
                if ($reason === '') {
                    throw new UserError('دلیل لغو را بنویسید.');
                }
                \App\Services\ApprovalService::request($this->cid(), 'order_refund', (int) $o['id'], (int) $o['total'], $reason, \App\Core\Auth::id());
                $this->flash('success', 'مبلغ بازپرداخت از آستانه بالاتر است؛ لغو پس از تأیید کاربر دیگری اجرا می‌شود.');
                $this->redirect('/orders/' . (int) $p['id']);
            }
            $this->flash('success', RefundService::cancel($this->cid(), (int) $p['id'], $this->input('reason')));
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/orders/' . (int) $p['id']);
    }
}
