<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Core\HttpException;
use App\Services\BackupService;
use App\Services\FullBackupService;
use App\Services\ModuleDefs;

/** صفحه‌های ویژه‌ی منوی دیجی‌پی: مرکز فرمان، کارهای پس‌زمینه، پشتیبان‌گیری، داشبورد نقش‌ها و فهرست عملیات سازمانی. */
final class DpToolsController extends Controller
{
    private function cnt(string $sql, array $p = []): ?int
    {
        try {
            return (int) DB::scalar($sql, $p);
        } catch (\Throwable) {
            return null;
        }
    }

    public function command(): void
    {
        $c = $this->cid();
        $today = date('Y-m-d');
        $kpi = [
            ['مشتریان', $this->cnt('SELECT COUNT(*) FROM customers WHERE company_id = ?', [$c]), '/customers'],
            ['وام‌های فعال', $this->cnt("SELECT COUNT(*) FROM loans WHERE company_id = ? AND status = 'active'", [$c]), '/loans'],
            ['اقساط معوق', $this->cnt("SELECT COUNT(*) FROM installments i JOIN loans l ON l.id = i.loan_id WHERE l.company_id = ? AND i.status <> 'paid' AND i.due_date < ?", [$c, $today]), '/collections'],
            ['تیکت‌های باز', $this->cnt("SELECT COUNT(*) FROM tickets WHERE company_id = ? AND status = 'open'", [$c]), '/tickets'],
            ['واریز در انتظار بررسی', $this->cnt("SELECT COUNT(*) FROM dp_deposits WHERE company_id = ? AND status = 'pending'", [$c]), '/m/deposits'],
            ['استعلام در انتظار', $this->cnt("SELECT COUNT(*) FROM dp_inquiries WHERE company_id = ? AND status = 'pending'", [$c]), '/m/inquiries'],
            ['انتقال بانکی در انتظار', $this->cnt("SELECT COUNT(*) FROM dp_transfers WHERE company_id = ? AND status = 'pending'", [$c]), '/m/transfers'],
            ['کارت‌های فعال', $this->cnt("SELECT COUNT(*) FROM dp_cards WHERE company_id = ? AND status = 'active'", [$c]), '/m/cards'],
        ];
        $erp = [];
        foreach (ModuleDefs::all() as $slug => $d) {
            if (str_starts_with($slug, 'erp-')) {
                $erp[] = [$d['title'], $this->cnt('SELECT COUNT(*) FROM ' . $d['table'] . ' WHERE company_id = ?', [$c]), '/m/' . $slug];
            }
        }
        $mig = $this->cnt('SELECT COUNT(*) FROM schema_migrations');
        $this->view('dp/command', ['title' => 'مرکز فرمان پروژه', 'kpi' => $kpi, 'erp' => $erp, 'mig' => $mig, 'ver' => \App\Core\Version::CURRENT, 'php' => PHP_VERSION, 'db' => DB::isSqlite() ? 'SQLite' : 'MySQL/MariaDB'], 'dp');
    }

    public function jobs(): void
    {
        $base = BASE_PATH . '/bin/';
        $jobs = [
            ['notify.php', 'یادآوری اقساط و ارسال صف پیامک', 'هر روز ۹ صبح', '0 9 * * *'],
            ['accrue-late-fees.php', 'محاسبه‌ی جریمه‌ی دیرکرد اقساط', 'هر شب', '10 0 * * *'],
            ['run-recurring.php', 'ثبت اسناد حسابداری دوره‌ای', 'هر شب', '20 0 * * *'],
            ['backup.php', 'پشتیبان‌گیری از دیتابیس (۱۴ روز نگه‌داری)', 'هر شب ۲:۳۰', '30 2 * * *'],
            ['integrations.php', 'همگام‌سازی اتصال‌ها', 'هر ساعت', '0 * * * *'],
        ];
        foreach ($jobs as &$j) {
            $j[] = is_file($base . $j[0]);
        }
        unset($j);
        $queue = [
            ['پیامک در صف ارسال', $this->cnt("SELECT COUNT(*) FROM notifications WHERE company_id = ? AND status = 'queued'", [$this->cid()])],
        ];
        $lastBackup = glob(BackupService::dir() . '/backup-*.sql.gz') ?: [];
        $newest = $lastBackup ? max(array_map('filemtime', $lastBackup)) : null;
        $this->view('dp/jobs', ['title' => 'کارهای پس‌زمینه', 'jobs' => $jobs, 'queue' => $queue, 'base' => BASE_PATH, 'newest' => $newest], 'dp');
    }

    public function backups(): void
    {
        $files = [];
        foreach (glob(BackupService::dir() . '/backup-*.sql.gz') ?: [] as $f) {
            $sidecar = $f . '.sha256';
            $digest = '';
            if (is_file($sidecar) && is_readable($sidecar)) {
                $sidecarText = trim((string) file_get_contents($sidecar));
                $parts = preg_split('/\s+/', $sidecarText, 2);
                $candidate = (string) ($parts[0] ?? '');
                if (preg_match('/^[a-f0-9]{64}$/i', $candidate)) {
                    $digest = strtolower($candidate);
                }
            }
            $files[] = ['name' => basename($f), 'size' => (int) filesize($f), 'time' => (int) filemtime($f), 'sha256' => $digest];
        }
        usort($files, static fn ($a, $b) => $b['time'] <=> $a['time']);
        $fullFiles = [];
        foreach (glob(FullBackupService::dir() . '/full-*.zip') ?: [] as $f) {
            $sidecar = $f . '.sha256';
            $digest = '';
            if (is_file($sidecar) && is_readable($sidecar)) {
                $parts = preg_split('/\\s+/', trim((string) file_get_contents($sidecar)), 2);
                $candidate = (string) ($parts[0] ?? '');
                if (preg_match('/^[a-f0-9]{64}$/i', $candidate)) {
                    $digest = strtolower($candidate);
                }
            }
            $fullFiles[] = ['name' => basename($f), 'size' => (int) filesize($f), 'time' => (int) filemtime($f), 'sha256' => $digest];
        }
        usort($fullFiles, static fn ($a, $b) => $b['time'] <=> $a['time']);
        $this->view('dp/backups', ['title' => 'پشتیبان‌گیری', 'files' => $files, 'fullFiles' => $fullFiles, 'canManage' => Auth::can('dp.backup.manage')], 'dp');
    }

    public function backupRun(): void
    {
        if (!Auth::can('dp.backup.manage')) {
            throw new HttpException(403);
        }
        try {
            $r = BackupService::run();
            Audit::log('backup.create', 'backup', null, ['file' => basename($r['file']), 'rows' => $r['rows']]);
            $this->flash('success', 'پشتیبان ساخته و آزمون gzip آن تأیید شد: ' . basename($r['file']) . ' (' . $r['tables'] . ' جدول، ' . number_format($r['rows']) . ' ردیف، SHA-256: ' . substr((string) ($r['sha256'] ?? ''), 0, 16) . '…).');
        } catch (\Throwable $e) {
            $this->flash('error', 'پشتیبان‌گیری ناموفق بود: ' . $e->getMessage());
        }
        $this->redirect('/m/backups');
    }

    public function backupFullRun(): void
    {
        if (!Auth::can('dp.backup.manage')) {
            throw new HttpException(403);
        }
        try {
            $r = FullBackupService::run();
            Audit::log('backup.full_create', 'backup', null, [
                'file' => basename($r['file']),
                'files' => $r['files'],
                'bytes' => $r['bytes'],
                'sha256' => $r['sha256'],
                'database_sha256' => $r['database_sha256'],
            ]);
            $this->flash('success', 'پشتیبان کامل ساخته و همه‌ی فایل‌های آرشیو بررسی شد: ' . basename($r['file']) . ' (' . number_format($r['files']) . ' فایل، ' . number_format($r['bytes']) . ' بایت، SHA-256: ' . substr($r['sha256'], 0, 16) . '…).');
        } catch (\Throwable $e) {
            $this->flash('error', 'ساخت پشتیبان کامل ناموفق بود: ' . $e->getMessage());
        }
        $this->redirect('/m/backups');
    }

    public function backupFullDownload(): void
    {
        if (!Auth::can('dp.backup.manage')) {
            throw new HttpException(403);
        }
        $name = (string) ($_GET['f'] ?? '');
        if (!preg_match('/^full-\\d{8}-\\d{6}-[a-f0-9]{6}\\.zip$/', $name)) {
            throw new HttpException(404);
        }
        $file = FullBackupService::dir() . '/' . $name;
        $sidecar = $file . '.sha256';
        if (!is_file($file) || !is_readable($file) || !is_file($sidecar)) {
            throw new HttpException(404);
        }
        $parts = preg_split('/\\s+/', trim((string) file_get_contents($sidecar)), 2);
        $expected = (string) ($parts[0] ?? '');
        $actual = (string) @hash_file('sha256', $file);
        if (!preg_match('/^[a-f0-9]{64}$/i', $expected) || $actual === '' || !hash_equals(strtolower($expected), strtolower($actual))) {
            throw new HttpException(404);
        }
        Audit::log('backup.full_download', 'backup', null, ['file' => $name, 'sha256' => $actual]);
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($file);
        exit;
    }

    public function backupDownload(): void
    {
        if (!Auth::can('dp.backup.manage')) {
            throw new HttpException(403);
        }
        $f = (string) ($_GET['f'] ?? '');
        if (!preg_match('/^backup-\d{8}-\d{6}(?:-[a-f0-9]{6})?\.sql\.gz$/', $f) || !is_file(BackupService::dir() . '/' . $f)) {
            throw new HttpException(404);
        }
        Audit::log('backup.download', 'backup', null, ['file' => $f]);
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . $f . '"');
        header('Content-Length: ' . filesize(BackupService::dir() . '/' . $f));
        header('X-Content-Type-Options: nosniff');
        readfile(BackupService::dir() . '/' . $f);
        exit;
    }

    public function roles(): void
    {
        $rows = DB::all('SELECT r.id, r.name, r.slug, (SELECT COUNT(*) FROM users u WHERE u.role_id = r.id) AS users, (SELECT COUNT(*) FROM role_permissions p WHERE p.role_id = r.id) AS perms,
            (SELECT COUNT(*) FROM role_permissions p WHERE p.role_id = r.id AND p.permission = ?) AS dpv, (SELECT COUNT(*) FROM role_permissions p WHERE p.role_id = r.id AND p.permission = ?) AS dpm
            FROM roles r WHERE r.company_id = ? ORDER BY r.id', ['dp.view', 'dp.manage', $this->cid()]);
        $menus = DB::all('SELECT title, url, permission FROM menu_items WHERE is_active = 1 ORDER BY sort_order');
        $perm = [];
        foreach (DB::all('SELECT r.id, p.permission FROM roles r JOIN role_permissions p ON p.role_id = r.id WHERE r.company_id = ?', [$this->cid()]) as $x) {
            $perm[(int) $x['id']][$x['permission']] = true;
        }
        foreach ($rows as &$r) {
            $r['visible'] = count(array_filter($menus, static fn ($m) => $m['permission'] === null || isset($perm[(int) $r['id']][$m['permission']])));
        }
        unset($r);
        $this->view('dp/roles', ['title' => 'داشبوردهای نقش‌محور', 'rows' => $rows, 'total' => count($menus), 'canRoles' => Auth::can('roles.manage')], 'dp');
    }

    public function erp(): void
    {
        $items = [];
        foreach (ModuleDefs::all() as $slug => $d) {
            if (str_starts_with($slug, 'erp-')) {
                $items[] = ['/m/' . $slug, $d['title'], $d['sub'], $this->cnt('SELECT COUNT(*) FROM ' . $d['table'] . ' WHERE company_id = ?', [$this->cid()])];
            }
        }
        $items[] = ['/fixed-assets', 'دارایی‌های ثابت', 'ثبت و استهلاک دارایی‌ها (ماژول حسابداری).', null];
        $items[] = ['/fiscal-years', 'دوره‌های مالی', 'سال‌های مالی و بستن حساب‌ها.', null];
        $this->view('dp/erp', ['title' => 'ماژول‌های عملیات سازمانی', 'items' => $items], 'dp');
    }
}
