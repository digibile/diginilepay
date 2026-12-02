<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Validator;

/** ضامن تسهیلات؛ فقط تا زمانی که تسهیلات در انتظار تأیید است قابل افزودن/حذف است. */
final class GuarantorController extends Controller
{
    private function pendingLoan(int $id): array
    {
        $l = DB::one('SELECT id, status, customer_id FROM loans WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
        if ($l['status'] !== 'pending') {
            $this->flash('error', 'ضامن فقط پیش از تأیید تسهیلات قابل تغییر است.');
            $this->redirect('/loans/' . $l['id']);
        }
        return $l;
    }

    public function store(array $p): void
    {
        $l = $this->pendingLoan((int) $p['id']);
        $name = $this->input('full_name');
        $nc = $this->input('national_code');
        $mobile = $this->input('mobile');
        $errors = [];
        if (mb_strlen($name) < 3) {
            $errors[] = 'نام ضامن را وارد کنید.';
        }
        if (!Validator::nationalCode($nc)) {
            $errors[] = 'کد ملی ضامن معتبر نیست.';
        }
        if ($mobile !== '' && !Validator::mobile($mobile)) {
            $errors[] = 'موبایل ضامن معتبر نیست.';
        }
        $own = DB::scalar('SELECT national_code FROM customers WHERE id = ? AND company_id = ?', [$l['customer_id'], $this->cid()]);
        if ($own === $nc) {
            $errors[] = 'مشتری نمی‌تواند ضامن خودش باشد.';
        }
        if (DB::scalar('SELECT 1 FROM loan_guarantors WHERE loan_id = ? AND company_id = ? AND national_code = ?', [$l['id'], $this->cid(), $nc])) {
            $errors[] = 'این ضامن قبلاً ثبت شده است.';
        }
        if ($errors) {
            $this->fail('/loans/' . $l['id'], $errors);
        }
        $id = DB::insert(
            'INSERT INTO loan_guarantors (company_id, loan_id, full_name, national_code, mobile, relation, created_by, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
            [$this->cid(), $l['id'], mb_substr($name, 0, 120), $nc, $mobile !== '' ? $mobile : null, mb_substr($this->input('relation'), 0, 60) ?: null, Auth::id(), date('Y-m-d H:i:s')]
        );
        Audit::log('loan.guarantor_add', 'loan', (int) $l['id'], ['guarantor' => $id]);
        $this->flash('success', 'ضامن ثبت شد.');
        $this->redirect('/loans/' . $l['id']);
    }

    public function delete(array $p): void
    {
        $l = $this->pendingLoan((int) $p['id']);
        $gid = (int) $this->input('guarantor_id', '0');
        if (DB::exec('DELETE FROM loan_guarantors WHERE id = ? AND loan_id = ? AND company_id = ?', [$gid, $l['id'], $this->cid()]) === 1) {
            Audit::log('loan.guarantor_remove', 'loan', (int) $l['id'], ['guarantor' => $gid]);
            $this->flash('success', 'ضامن حذف شد.');
        }
        $this->redirect('/loans/' . $l['id']);
    }
}
