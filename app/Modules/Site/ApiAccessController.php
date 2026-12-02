<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\UserError;
use App\Services\ApiService;
use App\Services\WebhookService;

/** مدیریت توکن API و وب‌هوک (مجوز api.manage). توکن و راز وب‌هوک فقط یک‌بار نمایش داده می‌شوند. */
final class ApiAccessController extends Controller
{
    public function index(): void
    {
        $once = $_SESSION['api_once'] ?? null;
        unset($_SESSION['api_once']);
        $tokens = DB::all('SELECT t.*, u.full_name AS creator FROM api_tokens t LEFT JOIN users u ON u.id = t.created_by WHERE t.company_id = ? ORDER BY t.id DESC LIMIT 50', [$this->cid()]);
        $hooks = DB::all('SELECT * FROM webhook_endpoints WHERE company_id = ? ORDER BY id DESC', [$this->cid()]);
        $deliveries = DB::all('SELECT d.id, d.event, d.status, d.attempts, d.http_status, d.last_error, d.created_at, d.sent_at, e.url FROM webhook_deliveries d JOIN webhook_endpoints e ON e.id = d.endpoint_id WHERE d.company_id = ? ORDER BY d.id DESC LIMIT 20', [$this->cid()]);
        $this->view('api-access/index', ['title' => 'API و وب‌هوک', 'tokens' => $tokens, 'hooks' => $hooks, 'deliveries' => $deliveries, 'once' => $once, 'base' => rtrim((string) \App\Core\Env::get('APP_URL', ''), '/')], 'api-access');
    }

    public function createToken(): void
    {
        try {
            $r = ApiService::create($this->cid(), $this->input('name'), array_map('strval', (array) ($_POST['scopes'] ?? [])), (int) $this->input('expire_days', '0'), Auth::id());
            $_SESSION['api_once'] = ['kind' => 'token', 'value' => $r['token']];
            $this->flash('success', 'توکن ساخته شد؛ آن را همین حالا کپی کنید، دوباره نمایش داده نمی‌شود.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/api-access');
    }

    public function revokeToken(array $p): void
    {
        ApiService::revoke($this->cid(), (int) $p['id']) ? $this->flash('success', 'توکن باطل شد.') : $this->flash('error', 'توکن یافت نشد یا قبلاً باطل شده است.');
        $this->redirect('/api-access');
    }

    public function createHook(): void
    {
        try {
            $r = WebhookService::createEndpoint($this->cid(), $this->input('url'), array_map('strval', (array) ($_POST['events'] ?? [])), Auth::id());
            $_SESSION['api_once'] = ['kind' => 'secret', 'value' => $r['secret']];
            $this->flash('success', 'وب‌هوک ساخته شد؛ راز امضا را همین حالا کپی کنید، دوباره نمایش داده نمی‌شود.');
        } catch (UserError $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/api-access');
    }

    private function hook(int $id): array
    {
        return DB::one('SELECT * FROM webhook_endpoints WHERE id = ? AND company_id = ?', [$id, $this->cid()]) ?? $this->notFound();
    }

    public function toggleHook(array $p): void
    {
        $h = $this->hook((int) $p['id']);
        DB::exec('UPDATE webhook_endpoints SET is_active = ? WHERE id = ?', [(int) $h['is_active'] === 1 ? 0 : 1, $h['id']]);
        Audit::log('webhook.toggle', 'webhook', (int) $h['id'], ['active' => (int) $h['is_active'] === 1 ? 0 : 1]);
        $this->redirect('/api-access');
    }

    public function deleteHook(array $p): void
    {
        $h = $this->hook((int) $p['id']);
        DB::exec('DELETE FROM webhook_deliveries WHERE endpoint_id = ?', [$h['id']]);
        DB::exec('DELETE FROM webhook_endpoints WHERE id = ?', [$h['id']]);
        Audit::log('webhook.delete', 'webhook', (int) $h['id'], []);
        $this->flash('success', 'وب‌هوک حذف شد.');
        $this->redirect('/api-access');
    }

    public function testHook(array $p): void
    {
        $h = $this->hook((int) $p['id']);
        WebhookService::emit($this->cid(), 'ping', ['message' => 'آزمون اتصال'], (int) $h['id']);
        $this->flash('success', 'رویداد آزمایشی در صف قرار گرفت؛ نتیجه در «آخرین ارسال‌ها» دیده می‌شود (ارسال پس از پاسخ به شما انجام می‌شود).');
        $this->redirect('/api-access');
    }
}
