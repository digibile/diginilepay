<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\GithubSyncService;
use App\Services\UpdateService;

/** مرکز کنترل‌شده‌ی دریافت بسته‌ی انتشار از GitHub و ارسال انتخابی تغییرات سرور؛ فقط مدیر ارشد. */
final class GithubSyncController extends Controller
{
    private function guardSuperAdmin(): void
    {
        if (!Auth::can('companies.manage')) {
            throw new \App\Core\HttpException(403);
        }
    }

    private function passwordOk(): bool
    {
        $hash = (string) DB::scalar('SELECT password_hash FROM users WHERE id = ?', [Auth::id()]);
        return $hash !== '' && password_verify((string) ($_POST['current_password'] ?? ''), $hash);
    }

    private function safeFail(array $errors): never
    {
        unset($_POST['current_password'], $_POST['token']);
        $this->fail('/github-sync', $errors);
    }

    private function page(?array $scan = null, array $errors = []): void
    {
        $cfg = GithubSyncService::config();
        $runs = DB::all('SELECT repository, branch_name, status, files_count, commit_sha, summary, created_at FROM system_github_sync_runs ORDER BY id DESC LIMIT 20');
        $this->view('github-sync/index', [
            'title' => 'همگام‌سازی سرور و GitHub',
            'cfg' => ['repository' => $cfg['repository'], 'branch' => $cfg['branch'], 'enabled' => $cfg['enabled'], 'token_set' => $cfg['token_set']],
            'scan' => $scan, 'runs' => $runs, 'errors' => $errors,
        ], 'github-sync');
    }

    public function index(): void
    {
        $this->guardSuperAdmin();
        $this->page();
    }

    public function save(): void
    {
        $this->guardSuperAdmin();
        if (!$this->passwordOk()) $this->safeFail(['رمز عبور فعلی صحیح نیست.']);
        $repo = trim((string) ($_POST['repository'] ?? ''));
        $branch = trim((string) ($_POST['branch'] ?? 'main'));
        $token = trim((string) ($_POST['token'] ?? ''));
        $enabled = isset($_POST['enabled']);
        if (!preg_match('#^[A-Za-z0-9_.-]{1,39}/[A-Za-z0-9_.-]{1,100}$#', $repo)) $this->safeFail(['نام مخزن باید به شکل owner/repository باشد.']);
        if (!preg_match('#^[A-Za-z0-9._/-]{1,120}$#', $branch) || str_contains($branch, '..') || str_starts_with($branch, '/') || str_ends_with($branch, '/')) $this->safeFail(['نام شاخه مقصد معتبر نیست.']);
        if ($token !== '' && (strlen($token) < 20 || strlen($token) > 500)) $this->safeFail(['قالب توکن GitHub معتبر نیست.']);
        $old = GithubSyncService::config();
        if ($token === '' && !$old['token_set']) $this->safeFail(['برای اتصال اولیه، توکن GitHub را وارد کنید.']);
        if ($enabled && !$old['token_set'] && $token === '') $this->safeFail(['برای فعال‌سازی، ابتدا توکن GitHub را وارد کنید.']);
        GithubSyncService::save($repo, $branch, $token !== '' ? $token : null, $enabled, Auth::id());
        Audit::log('github_sync.settings', 'system', null, ['repository' => $repo, 'branch' => $branch, 'enabled' => $enabled, 'token_changed' => $token !== '']);
        $this->flash('success', 'تنظیمات اتصال ذخیره شد. مقدار توکن به‌صورت رمزنگاری‌شده نگهداری می‌شود و دوباره نمایش داده نخواهد شد.');
        $this->redirect('/github-sync');
    }

    public function test(): void
    {
        $this->guardSuperAdmin();
        try {
            $r = GithubSyncService::probe();
            if (empty($r['permissions']['push'])) throw new \RuntimeException('اتصال برقرار است اما حساب/توکن مجوز نوشتن در مخزن را ندارد؛ Contents: Read and write لازم است.');
            Audit::log('github_sync.test', 'system', null, ['repository' => $r['full_name'], 'push' => true]);
            $this->flash('success', 'اتصال موفق است. مخزن ' . $r['full_name'] . ' قابل دسترسی و مجوز ارسال فعال است.');
        } catch (\Throwable $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect('/github-sync');
    }

    /** دریافت آخرین ZIP رسمی انتشار از GitHub و فرستادن آن به بازبینی امن؛ نصب خودکار انجام نمی‌شود. */
    public function fetchPackage(): void
    {
        $this->guardSuperAdmin();
        if (!$this->passwordOk()) {
            $this->safeFail(['رمز عبور فعلی صحیح نیست؛ دریافت بسته انجام نشد.']);
        }
        if (!UpdateService::signingRequired()) {
            $this->safeFail(['برای دریافت بسته از GitHub، کلید مشترک UPDATE_SIGNING_KEY با حداقل ۳۲ نویسه باید هم در تنظیمات امن GitHub Actions و هم در فایل .env سرور تنظیم شود؛ بسته‌ی بدون امضای معتبر وارد صف نصب نمی‌شود.']);
        }
        $download = null;
        try {
            $download = GithubSyncService::downloadLatestUpdatePackage();
            $review = UpdateService::inspect($download['file']);
            @unlink($download['file']);
            if (empty($review['ok'])) {
                throw new \RuntimeException('بسته‌ی دریافت‌شده از آزمون امنیتی و ساختاری عبور نکرد: ' . implode(' | ', array_slice($review['errors'] ?? [], 0, 5)));
            }
            Audit::log('github_sync.package_fetch', 'system', null, [
                'repository' => GithubSyncService::config()['repository'],
                'tag' => $download['tag'],
                'asset' => $download['asset'],
                'sha256' => $download['sha256'],
                'version' => $download['version'],
            ]);
            $this->flash('success', 'بسته‌ی انتشار ' . $download['version'] . ' دریافت و بررسی اولیه شد؛ نصب فقط پس از بازبینی و تأیید رمز در مرحله بعد انجام می‌شود.');
            $this->redirect('/updates/review?t=' . rawurlencode($review['token']));
        } catch (\Throwable $e) {
            if (is_array($download) && !empty($download['file'])) {
                @unlink((string) $download['file']);
            }
            $this->safeFail(['دریافت یا بررسی بسته از GitHub ناموفق بود: ' . $e->getMessage()]);
        }
    }

    public function scan(): void
    {
        $this->guardSuperAdmin();
        try {
            $scan = GithubSyncService::scan();
            Audit::log('github_sync.scan', 'system', null, ['repository' => $scan['repository'], 'branch' => $scan['branch'], 'different_files' => count($scan['items'])]);
            $this->page($scan);
        } catch (\Throwable $e) {
            $this->page(null, [$e->getMessage()]);
        }
    }

    public function publish(): void
    {
        $this->guardSuperAdmin();
        if (!$this->passwordOk()) $this->safeFail(['رمز عبور فعلی صحیح نیست؛ ارسال انجام نشد.']);
        $paths = $_POST['paths'] ?? [];
        if (!is_array($paths)) $this->safeFail(['فهرست فایل‌های انتخابی معتبر نیست.']);
        $head = trim((string) ($_POST['base_sha'] ?? ''));
        $message = trim((string) ($_POST['message'] ?? ''));
        try {
            $result = GithubSyncService::publish($paths, $head, $message);
            GithubSyncService::record('success', $result['files'], $result['sha'], 'ارسال انتخابی فایل‌های سرور به GitHub', Auth::id());
            Audit::log('github_sync.publish', 'system', null, ['repository' => GithubSyncService::config()['repository'], 'branch' => GithubSyncService::config()['branch'], 'files' => $result['files'], 'commit' => $result['sha']]);
            $this->flash('success', 'ارسال انجام شد. Commit: ' . substr($result['sha'], 0, 12));
            $this->redirect('/github-sync');
        } catch (\Throwable $e) {
            try { GithubSyncService::record('failed', is_array($paths) ? count($paths) : 0, null, $e->getMessage(), Auth::id()); } catch (\Throwable) {}
            $this->safeFail([$e->getMessage()]);
        }
    }
}
