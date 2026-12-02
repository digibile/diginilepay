<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Audit;
use App\Core\Database as DB;
use App\Core\UserError;

/**
 * تأیید دومرحله‌ای: ثبت‌کننده نمی‌تواند درخواست خودش را تأیید کند. اجرا فقط پس از تأیید و با بررسی دوباره‌ی وضعیت انجام می‌شود.
 * kind: customer_block (مسدودسازی مشتری) | settlement (تسویه‌ی فروشنده بالاتر از آستانه)
 */
final class ApprovalService
{
    public const KINDS = ['customer_block' => 'مسدودسازی مشتری', 'settlement' => 'تسویه‌ی فروشنده', 'order_refund' => 'لغو و بازپرداخت سفارش', 'journal_reverse' => 'ابطال سند حسابداری'];
    public const STATUS = ['pending' => 'در انتظار', 'approved' => 'اجراشده', 'rejected' => 'ردشده', 'cancelled' => 'جایگزین‌شده', 'failed' => 'تأیید شد ولی اجرا نشد'];

    public static function blockNeeds(int $cid): bool
    {
        return Integrations::get('approve_block', $cid) === '1';
    }

    public static function settleThreshold(int $cid): int
    {
        return max(0, (int) Integrations::get('approve_settle_above', $cid));
    }

    public static function settleNeeds(int $cid, int $net): bool
    {
        $t = self::settleThreshold($cid);
        return $t > 0 && $net >= $t;
    }

    public static function refundNeeds(int $cid, int $total): bool
    {
        $t = max(0, (int) Integrations::get('approve_refund_above', $cid));
        return $t > 0 && $total >= $t;
    }

    public static function journalNeeds(int $cid): bool
    {
        return Integrations::get('approve_journal_reverse', $cid) === '1';
    }

    public static function pendingFor(int $cid, string $kind, int $target): ?array
    {
        return DB::one("SELECT a.*, u.full_name AS requester FROM approvals a JOIN users u ON u.id = a.requested_by WHERE a.company_id = ? AND a.kind = ? AND a.target_id = ? AND a.status = 'pending'", [$cid, $kind, $target]);
    }

    public static function request(int $cid, string $kind, int $target, int $amount, string $reason, int $userId, ?string $payload = null): int
    {
        if (!isset(self::KINDS[$kind])) {
            throw new UserError('نوع درخواست نامعتبر است.');
        }
        DB::exec("UPDATE approvals SET status = 'cancelled', decided_at = ? WHERE company_id = ? AND kind = ? AND target_id = ? AND status = 'pending'", [date('Y-m-d H:i:s'), $cid, $kind, $target]);
        $id = DB::insert('INSERT INTO approvals (company_id, kind, target_id, amount, reason, payload, status, requested_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$cid, $kind, $target, $amount, $reason !== '' ? mb_substr($reason, 0, 500) : null, $payload, 'pending', $userId, date('Y-m-d H:i:s')]);
        Audit::log('approval.request', ['customer_block' => 'customer', 'settlement' => 'merchant', 'order_refund' => 'order', 'journal_reverse' => 'journal_entry'][$kind], $target, ['approval' => $id, 'kind' => $kind, 'amount' => $amount], $cid);
        MessengerService::alert($cid, 'approval', 'درخواست تأیید دومرحله‌ای #' . $id . ' (' . self::KINDS[$kind] . ') — /approvals');
        return $id;
    }

    /** @return string پیام نتیجه @throws UserError */
    public static function decide(int $cid, int $id, bool $approve, int $userId, string $note): string
    {
        $a = DB::one('SELECT * FROM approvals WHERE id = ? AND company_id = ?', [$id, $cid]) ?? throw new UserError('درخواست یافت نشد.');
        if ($a['status'] !== 'pending') {
            throw new UserError('این درخواست دیگر در انتظار نیست.');
        }
        if ((int) $a['requested_by'] === $userId) {
            throw new UserError('ثبت‌کننده نمی‌تواند درخواست خودش را تأیید یا رد کند؛ کاربر دیگری لازم است.');
        }
        $note = trim($note);
        if (!$approve && mb_strlen($note) < 3) {
            throw new UserError('برای رد کردن، دلیل را بنویسید.');
        }
        // فقط یک تصمیم‌گیرنده‌ی هم‌زمان
        $n = DB::exec("UPDATE approvals SET status = ?, decided_by = ?, decision_note = ?, decided_at = ? WHERE id = ? AND status = 'pending'",
            [$approve ? 'approved' : 'rejected', $userId, $note !== '' ? mb_substr($note, 0, 250) : null, date('Y-m-d H:i:s'), $id]);
        if ($n !== 1) {
            throw new UserError('هم‌زمان توسط کاربر دیگری تصمیم‌گیری شد.');
        }
        Audit::log('approval.' . ($approve ? 'approve' : 'reject'), 'approval', $id, ['kind' => $a['kind'], 'requested_by' => (int) $a['requested_by']], $cid);
        if (!$approve) {
            return 'درخواست رد شد.';
        }
        try {
            return self::execute($cid, $a);
        } catch (UserError $e) {
            DB::exec("UPDATE approvals SET status = 'failed', decision_note = ? WHERE id = ?", [mb_substr(trim(($note !== '' ? $note . ' | ' : '') . 'اجرا نشد: ' . $e->getMessage()), 0, 250), $id]);
            throw new UserError('تأیید ثبت شد اما اجرا نشد: ' . $e->getMessage());
        }
    }

    private static function execute(int $cid, array $a): string
    {
        if ($a['kind'] === 'customer_block') {
            StatusService::change($cid, 'customer', (int) $a['target_id'], 'blocked', (string) ($a['reason'] ?: 'مسدودسازی با تأیید دوم'), ['active', 'blocked']);
            return 'مشتری مسدود شد.';
        }
        if ($a['kind'] === 'order_refund') {
            return RefundService::cancel($cid, (int) $a['target_id'], (string) ($a['reason'] ?: 'لغو با تأیید دوم'));
        }
        if ($a['kind'] === 'journal_reverse') {
            $date = (string) ($a['payload'] ?: date('Y-m-d'));
            $newId = DB::tx(static function () use ($cid, $a, $date) {
                $id = Accounting::reverse($cid, (int) $a['target_id'], $date, (int) $a['requested_by']);
                Audit::log('journal.reverse', 'journal_entry', (int) $a['target_id'], ['reversal' => $id, 'approval' => (int) $a['id']], $cid);
                return $id;
            });
            return 'سند معکوس صادر شد (شناسه ' . $newId . ').';
        }
        $m = DB::one('SELECT * FROM merchants WHERE id = ? AND company_id = ?', [$a['target_id'], $cid]) ?? throw new UserError('فروشنده یافت نشد.');
        $p = SettlementService::preview($cid, (int) $m['id']);
        if ($p['net'] !== (int) $a['amount']) {
            throw new UserError('مبلغ قابل تسویه از زمان درخواست تغییر کرده است (' . number_format($p['net']) . ' ریال)؛ درخواست جدید ثبت کنید.');
        }
        $net = SettlementService::settle($cid, $m, (int) $a['requested_by']);
        return 'تسویه ثبت شد: ' . number_format($net) . ' ریال.';
    }
}
