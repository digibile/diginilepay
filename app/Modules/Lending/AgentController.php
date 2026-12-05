<?php
declare(strict_types=1);

namespace App\Modules\Lending;

use App\Core\Audit;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\Validator;

/** نمایندگان و بازاریابان (برای ستون «نماینده» و فیلتر مشتریان) */
final class AgentController extends Controller
{
    public function index(): void
    {
        $rows = DB::all('SELECT a.*, (SELECT COUNT(*) FROM customers c WHERE c.agent_id = a.id) AS customers FROM agents a WHERE a.company_id = ? ORDER BY a.is_active DESC, a.name', [$this->cid()]);
        $this->view('agents/index', ['title' => 'نمایندگان و بازاریابان', 'rows' => $rows], 'customers');
    }

    public function store(): void
    {
        $name = trim($this->input('name'));
        $mobile = $this->input('mobile');
        $businessName = trim($this->input('business_name'));
        $phone = trim($this->input('phone'));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 120) {
            $this->flash('error', 'نام نماینده را وارد کنید.');
        } elseif ($mobile !== '' && !Validator::mobile($mobile)) {
            $this->flash('error', 'شماره موبایل معتبر نیست.');
        } elseif (mb_strlen($businessName) > 190 || mb_strlen($phone) > 20) {
            $this->flash('error', 'نام تجاری یا تلفن ثابت بیش از حد مجاز است.');
        } else {
            $id = DB::insert(
                'INSERT INTO agents (company_id, name, mobile, business_name, phone, is_active, created_at) VALUES (?, ?, ?, ?, ?, 1, ?)',
                [$this->cid(), $name, $mobile ?: null, $businessName ?: null, $phone ?: null, date('Y-m-d H:i:s')]
            );
            Audit::log('agent.create', 'agent', $id, ['name' => $name, 'business_name' => $businessName]);
            $this->flash('success', 'نماینده ثبت شد.');
        }
        $this->redirect('/agents');
    }

    public function toggle(array $p): void
    {
        $n = DB::exec('UPDATE agents SET is_active = 1 - is_active WHERE id = ? AND company_id = ?', [$p['id'], $this->cid()]);
        if ($n === 1) {
            Audit::log('agent.toggle', 'agent', (int) $p['id']);
            $this->flash('success', 'وضعیت نماینده تغییر کرد.');
        }
        $this->redirect('/agents');
    }
}
