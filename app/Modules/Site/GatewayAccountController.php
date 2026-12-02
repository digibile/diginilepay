<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\Gateway\GatewayCatalog;
use App\Services\Gateway\Gateways;
use App\Services\GatewayAccountService as S;
use App\Services\Integrations;
use App\Services\MediaService;

/** مدیریت چندنمونه‌ی درگاه‌های پرداخت (ایرانی و خارجی) با نام دلخواه، بانک/لوگو و کلیدهای رمزشده. */
final class GatewayAccountController extends Controller
{
    public function index(): void
    {
        $cid = $this->cid();
        $q = trim((string) ($_GET['q'] ?? ''));
        $st = (string) ($_GET['st'] ?? '');
        $cat = GatewayCatalog::providers();
        $rows = [];
        foreach (S::list($cid) as $a) {
            $p = $cat[$a['provider']] ?? null;
            $a['p'] = $p;
            $a['driver'] = Gateways::driverFor((string) $a['provider'], $cid) !== null;
            if ($q !== '' && mb_stripos($a['label'] . ' ' . ($p['label'] ?? ''), $q) === false) {
                continue;
            }
            if ($st === 'active' && (int) $a['is_active'] !== 1) {
                continue;
            }
            if ($st === 'off' && (int) $a['is_active'] === 1) {
                continue;
            }
            if ($st === 'nodriver' && $a['driver']) {
                continue;
            }
            $rows[] = $a;
        }
        $legacy = Integrations::get('payment_gateway', $cid);
        $recent = DB::all('SELECT pr.id, pr.kind, pr.amount, pr.status, pr.gateway, pr.created_at, a.label AS acct FROM payment_requests pr LEFT JOIN payment_gateway_accounts a ON a.id = pr.gateway_account_id WHERE pr.company_id = ? ORDER BY pr.id DESC LIMIT 12', [$cid]);
        $this->view('channels/gateways', ['title' => 'درگاه‌های پرداخت', 'rows' => $rows, 'total' => count(S::list($cid)), 'filters' => ['q' => $q, 'st' => $st], 'legacy' => $legacy, 'live' => Gateways::available($cid), 'recent' => $recent, 'usable' => count(Gateways::usable($cid))], 'channels');
    }

    /** مرحله‌ی ۱: انتخاب درگاه از فهرست؛ مرحله‌ی ۲ (?provider=): فرم. */
    public function create(): void
    {
        $cat = GatewayCatalog::providers();
        $prov = (string) ($_GET['provider'] ?? '');
        if ($prov !== '' && !isset($cat[$prov])) {
            $this->notFound();
        }
        $this->view('channels/gateway-form', ['title' => 'درگاه جدید', 'cat' => $cat, 'prov' => $prov, 'acct' => null, 'vals' => [], 'filters' => ['q' => trim((string) ($_GET['q'] ?? '')), 'g' => (string) ($_GET['g'] ?? '')]], 'channels');
    }

    public function store(): void
    {
        $prov = $this->input('provider');
        try {
            $id = S::create($this->cid(), (int) Auth::id(), $prov, $this->form());
            $this->logo($id);
        } catch (UserError $e) {
            $this->fail('/payment-gateways/new?provider=' . urlencode($prov), [$e->getMessage()]);
        }
        Audit::log('gateway.create', 'gateway_account', $id, ['provider' => $prov]);
        $this->flash('success', 'درگاه ثبت شد. برای پذیرش پرداخت، آن را آزمون کنید.');
        $this->redirect('/payment-gateways/' . $id);
    }

    public function edit(array $p): void
    {
        $a = S::find($this->cid(), (int) $p['id']) ?? $this->notFound();
        $this->view('channels/gateway-form', ['title' => 'ویرایش درگاه', 'cat' => GatewayCatalog::providers(), 'prov' => (string) $a['provider'], 'acct' => $a, 'vals' => array_keys(S::settings($this->cid(), (int) $a['id'])), 'filters' => ['q' => '', 'g' => '']], 'channels');
    }

    public function update(array $p): void
    {
        $id = (int) $p['id'];
        S::find($this->cid(), $id) ?? $this->notFound();
        try {
            S::update($this->cid(), $id, $this->form());
            if ($this->input('remove_logo') === '1') {
                MediaService::remove($this->cid(), 'gwlogo', $id);
            }
            $this->logo($id);
        } catch (UserError $e) {
            $this->fail('/payment-gateways/' . $id, [$e->getMessage()]);
        }
        Audit::log('gateway.update', 'gateway_account', $id, []);
        $this->flash('success', 'ذخیره شد.');
        $this->redirect('/payment-gateways/' . $id);
    }

    public function toggle(array $p): void
    {
        $a = S::find($this->cid(), (int) $p['id']) ?? $this->notFound();
        S::setActive($this->cid(), (int) $a['id'], (int) $a['is_active'] !== 1);
        Audit::log('gateway.toggle', 'gateway_account', (int) $a['id'], ['on' => (int) $a['is_active'] !== 1]);
        $this->redirect('/payment-gateways');
    }

    public function makeDefault(array $p): void
    {
        try {
            S::setDefault($this->cid(), (int) $p['id']);
            Audit::log('gateway.default', 'gateway_account', (int) $p['id'], []);
            $this->flash('success', 'درگاه پیش‌فرض تغییر کرد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/payment-gateways');
    }

    public function delete(array $p): void
    {
        try {
            S::delete($this->cid(), (int) $p['id']);
            Audit::log('gateway.delete', 'gateway_account', (int) $p['id'], []);
            $this->flash('success', 'درگاه حذف شد.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/payment-gateways');
    }

    /** آزمون اتصال: فقط ساخت درخواست آزمایشی (مبلغی کسر نمی‌شود)؛ درگاه‌های بدون درایور آزمون‌پذیر نیستند. */
    public function test(array $p): void
    {
        $cid = $this->cid();
        $a = S::find($cid, (int) $p['id']) ?? $this->notFound();
        $res = Gateways::resolve($cid, (int) $a['id']);
        if (!$res) {
            $this->flash('error', 'برای این درگاه هنوز درایور نوشته نشده است؛ فقط کلیدها ذخیره می‌شود و نمی‌تواند پرداخت بگیرد.');
            $this->redirect('/payment-gateways');
        }
        $base = rtrim((string) \App\Core\Env::get('APP_URL', ''), '/');
        if ($base === '') {
            $this->flash('error', 'برای آزمون، APP_URL را در فایل .env تنظیم کنید.');
            $this->redirect('/payment-gateways');
        }
        try {
            $r = Gateways::run($cid, $res, static fn ($g) => $g->request(['amount' => 10000, 'id' => 0], $base . '/pay/return?t=test', 'آزمون اتصال درگاه'));
            $ok = !empty($r['authority']);
        } catch (\Throwable) {
            $ok = false;
        }
        S::markTest($cid, (int) $a['id'], $ok);
        Audit::log('gateway.test', 'gateway_account', (int) $a['id'], ['ok' => $ok]);
        $this->flash($ok ? 'success' : 'error', $ok ? 'اتصال برقرار است (درخواست آزمایشی ساخته شد؛ مبلغی کسر نمی‌شود).' : 'اتصال برقرار نشد؛ کلیدها، حالت آزمایشی و APP_URL را بررسی کنید (جزئیات: storage/logs/gateway.log).');
        $this->redirect('/payment-gateways');
    }

    /** @return array<string,mixed> */
    private function form(): array
    {
        return ['label' => $this->input('label'), 'bank' => $this->input('bank'), 'sandbox' => $this->input('sandbox'), 'note' => $this->input('note'), 'sort_order' => $this->input('sort_order', '100'), 'f' => is_array($_POST['f'] ?? null) ? $_POST['f'] : []];
    }

    private function logo(int $id): void
    {
        if (!empty($_FILES['logo']['name'])) {
            MediaService::store($this->cid(), 'gwlogo', $id, $_FILES['logo'], false);
        }
    }
}
