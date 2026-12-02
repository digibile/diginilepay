<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Validator;
use App\Services\CreditService;

/** سیاست اعتباری شرکت: سقف تعداد تسهیلات، تأخیر مجاز، سهم هر تسهیلات از سقف و آستانه‌ی ضامن. */
final class CreditPolicyController extends Controller
{
    public function form(): void
    {
        $this->view('credit-policy/form', ['title' => 'سیاست اعتباری', 'p' => CreditService::policy($this->cid())], 'credit-policy');
    }

    public function save(): void
    {
        $maxLoans = ctype_digit($this->input('max_active_loans', '0')) ? (int) $this->input('max_active_loans', '0') : -1;
        $days = ctype_digit($this->input('block_overdue_days', '0')) ? (int) $this->input('block_overdue_days', '0') : -1;
        $pct = ctype_digit($this->input('max_pct_of_limit', '100')) ? (int) $this->input('max_pct_of_limit', '100') : -1;
        $gRaw = $this->input('guarantor_above', '0');
        $g = in_array(trim(strtr($gRaw, ['۰' => '0', '٠' => '0', ',' => '', '،' => ''])), ['', '0'], true) ? 0 : Validator::amount($gRaw);
        $aRaw = $this->input('limit_approval_above', '0');
        $a = in_array(trim(strtr($aRaw, ['۰' => '0', '٠' => '0', ',' => '', '،' => ''])), ['', '0'], true) ? 0 : Validator::amount($aRaw);
        $errors = [];
        if ($a === null) {
            $errors[] = 'آستانه‌ی تأیید سقف معتبر نیست.';
        }
        if ($maxLoans < 0 || $maxLoans > 50) {
            $errors[] = 'حداکثر تعداد تسهیلات باید بین 0 تا 50 باشد (0 یعنی نامحدود).';
        }
        if ($days < 0 || $days > 365) {
            $errors[] = 'تأخیر مجاز باید بین 0 تا 365 روز باشد (0 یعنی غیرفعال).';
        }
        if ($pct < 1 || $pct > 100) {
            $errors[] = 'سهم مجاز از سقف اعتبار باید بین 1 تا 100 درصد باشد.';
        }
        if ($g === null) {
            $errors[] = 'آستانه‌ی ضامن معتبر نیست.';
        }
        if ($errors) {
            $this->fail('/credit-policy', $errors);
        }
        $old = CreditService::policy($this->cid());
        $rd = $this->input('require_docs') === '1' ? 1 : 0;
        $reqDocs = array_values(array_intersect(array_keys(\App\Services\DocumentService::TYPES), array_map('strval', (array) ($_POST['required_docs'] ?? []))));
        $reqCsv = implode(',', $reqDocs ?: ['national_card']);
        $vals = [$maxLoans, $days, $pct, $g, $a, $rd, $reqCsv, Auth::id(), date('Y-m-d H:i:s')];
        if (DB::scalar('SELECT 1 FROM credit_policies WHERE company_id = ?', [$this->cid()])) {
            DB::exec('UPDATE credit_policies SET max_active_loans = ?, block_overdue_days = ?, max_pct_of_limit = ?, guarantor_above = ?, limit_approval_above = ?, require_docs = ?, required_docs = ?, updated_by = ?, updated_at = ? WHERE company_id = ?', [...$vals, $this->cid()]);
        } else {
            DB::exec('INSERT INTO credit_policies (max_active_loans, block_overdue_days, max_pct_of_limit, guarantor_above, limit_approval_above, require_docs, required_docs, updated_by, updated_at, company_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [...$vals, $this->cid()]);
        }
        Audit::log('credit_policy.update', 'company', $this->cid(), ['changes' => Audit::diff($old, ['max_active_loans' => $maxLoans, 'block_overdue_days' => $days, 'max_pct_of_limit' => $pct, 'guarantor_above' => $g, 'limit_approval_above' => $a, 'require_docs' => $rd], ['max_active_loans', 'block_overdue_days', 'max_pct_of_limit', 'guarantor_above', 'limit_approval_above', 'require_docs'])]);
        $this->flash('success', 'سیاست اعتباری ذخیره شد و از این لحظه روی درخواست‌های جدید و تأییدها اعمال می‌شود.');
        $this->redirect('/credit-policy');
    }
}
