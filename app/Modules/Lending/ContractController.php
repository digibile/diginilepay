<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\ContractService;

/** قالب‌های نسخه‌دار قرارداد وام و صدور/چاپ قرارداد هر تسهیلات. */
final class ContractController extends Controller
{
    public function templates(): void
    {
        $e = ContractService::ensure($this->cid(), Auth::id());
        $versions = DB::all('SELECT v.id, v.version, v.changelog, v.is_active, v.created_at, u.full_name AS author, v.body FROM contract_versions v LEFT JOIN users u ON u.id = v.created_by WHERE v.template_id = ? ORDER BY v.version DESC LIMIT 50', [$e['template']['id']]);
        $issued = (int) DB::scalar('SELECT COUNT(*) FROM loan_contracts WHERE company_id = ?', [$this->cid()]);
        $this->view('contracts/templates', [
            'title' => 'قالب قرارداد', 'active' => $e['active'], 'versions' => $versions, 'issued' => $issued,
            'preview' => ContractService::render((string) $e['active']['body'], ContractService::sample()),
        ], 'contracts');
    }

    public function save(): void
    {
        try {
            $v = ContractService::newVersion($this->cid(), $this->input('body'), trim($this->input('changelog')), Auth::id());
            $this->flash('success', 'نسخه‌ی ' . fa((string) $v) . ' ساخته و فعال شد. قراردادهای صادرشده تغییر نمی‌کنند.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
            $_SESSION['old'] = ['body' => $this->input('body'), 'changelog' => $this->input('changelog')];
        }
        $this->redirect('/contract-templates');
    }

    public function activate(array $p): void
    {
        try {
            ContractService::activate($this->cid(), (int) $p['id'], Auth::id());
            $this->flash('success', 'نسخه‌ی انتخاب‌شده فعال شد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/contract-templates');
    }

    public function issue(array $p): void
    {
        try {
            ContractService::issue($this->cid(), (int) $p['id'], Auth::id());
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect('/loans/' . (int) $p['id']);
        }
        $this->redirect('/loans/' . (int) $p['id'] . '/contract');
    }

    public function show(array $p): void
    {
        $c = ContractService::get($this->cid(), (int) $p['id']);
        if (!$c) {
            $this->flash('error', 'قراردادی برای این تسهیلات صادر نشده است.');
            $this->redirect('/loans/' . (int) $p['id']);
        }
        $this->view('contracts/show', ['title' => 'قرارداد تسهیلات ' . fa((string) $p['id']), 'c' => $c, 'loanId' => (int) $p['id']], 'contracts');
    }
}
