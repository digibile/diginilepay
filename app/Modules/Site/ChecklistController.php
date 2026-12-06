<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\UserError;
use App\Services\ChecklistService as CS;

/** مدیریت چک‌لیست‌های داینامیک و ثبت پیشرفت (تیک زدن موردها) */
final class ChecklistController extends Controller
{
    public function index(): void
    {
        $cid = $this->cid();
        $lists = CS::all($cid);
        $edit = (int) $this->input('edit', '0');
        $cur = null;
        foreach ($lists as $l) {
            if ((int) $l['id'] === $edit) {
                $cur = $l;
            }
        }
        $this->view('checklists/index', ['title' => 'چک‌لیست‌ها', 'lists' => $lists, 'cur' => $cur, 'scopes' => CS::SCOPES, 'starters' => CS::STARTERS], 'checklists');
    }

    public function save(): void
    {
        $id = (int) $this->input('id', '0');
        try {
            $id = CS::save($this->cid(), $id, $this->input('name'), $this->input('scope', 'general'), (string) ($_POST['items'] ?? ''), $this->input('is_active') === '1');
        } catch (UserError $e) {
            $_SESSION['old'] = ['name' => $this->input('name'), 'items' => (string) ($_POST['items'] ?? '')];
            $this->fail('/checklists' . ($id ? '?edit=' . $id : ''), [$e->getMessage()]);
        }
        Audit::log('checklist.save', 'checklist', $id);
        $this->flash('success', 'چک‌لیست ذخیره شد.');
        $this->redirect('/checklists');
    }

    public function starters(): void
    {
        $n = 0;
        foreach (CS::STARTERS as $s) {
            try {
                CS::save($this->cid(), 0, $s['name'], $s['scope'], $s['items'], true);
                $n++;
            } catch (UserError) {
                break;
            }
        }
        $this->flash('success', $n . ' چک‌لیست نمونه اضافه شد؛ هر کدام را می‌توانید ویرایش کنید.');
        $this->redirect('/checklists');
    }

    public function delete(array $p): void
    {
        $id = (int) ($p['id'] ?? 0);
        CS::delete($this->cid(), $id);
        Audit::log('checklist.delete', 'checklist', $id);
        $this->flash('success', 'چک‌لیست حذف شد.');
        $this->redirect('/checklists');
    }

    /** POST /checklists/toggle  (JSON) */
    public function toggle(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $scope = $this->input('scope');
        $need = ['loan' => 'loans.create', 'customer' => 'customers.manage', 'general' => 'integrations.manage'][$scope] ?? null;
        if ($need === null || !Auth::can($need)) {
            http_response_code(403);
            echo json_encode(['ok' => false, 'error' => 'اجازه‌ی تیک‌زدن این چک‌لیست را ندارید.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        try {
            $r = CS::toggle($this->cid(), (int) $this->input('list', '0'), (int) $this->input('ref', '0'), $this->input('item'), $this->input('done') === '1');
            echo json_encode(['ok' => true] + $r, JSON_UNESCAPED_UNICODE);
        } catch (UserError $e) {
            http_response_code(422);
            echo json_encode(['ok' => false, 'error' => $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
        exit;
    }
}
