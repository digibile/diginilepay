<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Fields;
use App\Core\Paginator;
use App\Core\Validator;

/** فهرست انصراف از پیامک تبلیغاتی (کمپین): این شماره‌ها هرگز از کمپین پیامک نمی‌گیرند. کد تأیید و یادآوری اقساط تحت تأثیر نیست. */
final class SmsOptoutController extends Controller
{
    public function index(): void
    {
        $cid = $this->cid();
        $pg = Paginator::make((int) DB::scalar('SELECT COUNT(*) FROM sms_optouts WHERE company_id = ?', [$cid]), (int) $this->input('page', '1'));
        $rows = DB::all('SELECT id, mobile, reason, created_at FROM sms_optouts WHERE company_id = ? ORDER BY id DESC LIMIT ? OFFSET ?', [$cid, $pg['per'], $pg['offset']]);
        $this->view('sms/optouts', ['title' => 'انصراف از پیامک تبلیغاتی', 'rows' => $rows, 'pg' => $pg], 'notifications');
    }

    public function store(): void
    {
        $mobile = Fields::mobile($this->input('mobile'));
        if ($mobile === '') {
            $this->failFields('/sms/optouts', ['mobile' => 'شماره‌ی موبایل معتبر نیست (مثال: 09121234567).']);
        }
        $cid = $this->cid();
        if (!DB::scalar('SELECT 1 FROM sms_optouts WHERE company_id = ? AND mobile = ?', [$cid, $mobile])) {
            DB::insert('INSERT INTO sms_optouts (company_id, mobile, reason, created_by, created_at) VALUES (?, ?, ?, ?, ?)', [$cid, $mobile, mb_substr($this->input('reason'), 0, 120) ?: null, Auth::id(), date('Y-m-d H:i:s')]);
            // پیام‌های کمپین ارسال‌نشده‌ی این شماره متوقف می‌شود
            DB::exec("UPDATE notifications SET status = 'failed', last_error = 'مشتری از دریافت پیامک انصراف داده' WHERE company_id = ? AND recipient = ? AND status = 'queued' AND dedupe_key LIKE 'camp%'", [$cid, $mobile]);
            Audit::log('sms.optout_add', 'company', $cid, []);
        }
        $this->flash('success', 'شماره به فهرست انصراف افزوده شد.');
        $this->redirect('/sms/optouts');
    }

    public function delete(array $p): void
    {
        DB::exec('DELETE FROM sms_optouts WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]);
        Audit::log('sms.optout_remove', 'company', $this->cid(), []);
        $this->redirect('/sms/optouts');
    }
}
