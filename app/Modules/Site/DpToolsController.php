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
use App\Services\UpdateService;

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

    /** گزارش فقط‌خواندنی سلامت runtime، فضای دیسک، ذخیره‌سازی و آخرین عملیات. */
    public function serverHealth(): void
    {
        $checks = [];
        $add = static function (string $name, string $status, string $detail) use (&$checks): void {
            $checks[] = ['name' => $name, 'status' => $status, 'detail' => $detail];
        };

        try {
            $dbOk = (int) DB::scalar('SELECT 1') === 1;
            $add('اتصال پایگاه داده', $dbOk ? 'ok' : 'bad', $dbOk ? (DB::isSqlite() ? 'SQLite پاسخ‌گو است.' : 'MySQL/MariaDB پاسخ‌گو است.') : 'پاسخ آزمایشی پایگاه داده معتبر نیست.');
        } catch (\Throwable $e) {
            $add('اتصال پایگاه داده', 'bad', 'اتصال ناموفق: ' . substr($e->getMessage(), 0, 180));
        }

        $extensions = ['curl' => 'cURL', 'mbstring' => 'mbstring', 'openssl' => 'OpenSSL', 'fileinfo' => 'Fileinfo', 'zip' => 'ZIP', 'gd' => 'GD'];
        foreach ($extensions as $ext => $label) {
            $ok = extension_loaded($ext);
            $add('افزونه ' . $label, $ok ? 'ok' : 'warn', $ok ? 'فعال است.' : 'فعال نیست؛ بعضی قابلیت‌ها ممکن است در دسترس نباشند.');
        }
        $dbExt = DB::isSqlite() ? 'pdo_sqlite' : 'pdo_mysql';
        $add('درایور PDO', extension_loaded($dbExt) ? 'ok' : 'bad', $dbExt . (extension_loaded($dbExt) ? ' فعال است.' : ' فعال نیست.'));

        $storagePaths = [
            'app' => BASE_PATH . '/app',
            'storage' => BASE_PATH . '/storage',
            'آپلودهای کاربران' => BASE_PATH . '/storage/uploads',
            'فایل‌های صوتی' => BASE_PATH . '/storage/voice',
            'فایل‌های تبادل' => BASE_PATH . '/storage/exchange',
            'پشتیبان دیتابیس' => BackupService::dir(),
            'پشتیبان کامل' => FullBackupService::dir(),
            'به‌روزرسانی‌ها' => UpdateService::dir(),
        ];
        foreach ($storagePaths as $label => $path) {
            $exists = is_dir($path);
            $writable = $exists ? is_writable($path) : is_writable(dirname($path));
            $add('ذخیره‌سازی: ' . $label, $writable ? ($exists ? 'ok' : 'warn') : 'bad',
                $exists ? ($writable ? 'پوشه موجود و قابل نوشتن است.' : 'پوشه موجود است اما قابل نوشتن نیست.')
                    : ($writable ? 'پوشه هنوز ساخته نشده؛ مسیر والد قابل نوشتن است.' : 'پوشه موجود نیست و مسیر والد نیز قابل نوشتن نیست.'));
        }

        $total = @disk_total_space(BASE_PATH);
        $free = @disk_free_space(BASE_PATH);
        $disk = [
            'total' => is_numeric($total) ? (int) $total : null,
            'free' => is_numeric($free) ? (int) $free : null,
            'used' => is_numeric($total) && is_numeric($free) && $total > 0 ? max(0, (int) $total - (int) $free) : null,
            'percent' => is_numeric($total) && is_numeric($free) && $total > 0 ? round(100 * ($total - $free) / $total, 1) : null,
        ];
        $add('فضای دیسک', $disk['free'] === null ? 'warn' : ($disk['free'] < 268435456 ? 'bad' : ($disk['free'] < 1073741824 ? 'warn' : 'ok')),
            $disk['free'] === null ? 'اطلاعات فضای دیسک از سیستم‌عامل دریافت نشد.' : number_format($disk['free'] / 1048576, 1) . ' مگابایت فضای آزاد از ' . number_format(($disk['total'] ?? 0) / 1048576, 1) . ' مگابایت.');

        $dbBackups = glob(BackupService::dir() . '/backup-*.sql.gz') ?: [];
        $fullBackups = glob(FullBackupService::dir() . '/full-*.zip') ?: [];
        $latestDb = $dbBackups ? max(array_map('filemtime', $dbBackups)) : null;
        $latestFull = $fullBackups ? max(array_map('filemtime', $fullBackups)) : null;
        $add('آخرین پشتیبان دیتابیس', $latestDb && $latestDb > time() - 3 * 86400 ? 'ok' : 'warn',
            $latestDb ? date('Y-m-d H:i:s', $latestDb) : 'هنوز پشتیبان دیتابیسی ثبت نشده است.');
        $add('آخرین پشتیبان کامل', $latestFull && $latestFull > time() - 7 * 86400 ? 'ok' : 'warn',
            $latestFull ? date('Y-m-d H:i:s', $latestFull) : 'هنوز پشتیبان کامل ثبت نشده است.');

        $pending = $this->cnt("SELECT COUNT(*) FROM notifications WHERE status = 'queued'");
        $failedSms = $this->cnt("SELECT COUNT(*) FROM sms_messages WHERE status IN ('failed', 'unknown') AND created_at >= ?", [date('Y-m-d H:i:s', time() - 86400)]);
        $add('صف پیامک', $pending === null ? 'warn' : ($pending > 0 ? 'warn' : 'ok'), $pending === null ? 'وضعیت صف قابل خواندن نیست.' : number_format($pending) . ' پیام در صف.');
        $add('پیامک‌های ناموفق/نامشخص ۲۴ ساعت اخیر', $failedSms === null ? 'warn' : ($failedSms > 0 ? 'warn' : 'ok'), $failedSms === null ? 'گزارش پیامک قابل خواندن نیست.' : number_format($failedSms) . ' مورد.');

        $signingKey = (string) \App\Core\Env::get('UPDATE_SIGNING_KEY', '');
        $updateEnabled = UpdateService::enabled();
        $add('امضای بسته‌های به‌روزرسانی', !$updateEnabled ? 'warn' : (strlen($signingKey) >= 32 ? 'ok' : 'bad'),
            !$updateEnabled ? 'به‌روزرسانی پنلی غیرفعال است.' : (strlen($signingKey) >= 32 ? 'کلید امضا تنظیم شده است؛ مقدار آن نمایش داده نمی‌شود.' : 'قابلیت به‌روزرسانی روشن است اما کلید امضا معتبر تنظیم نشده است.'));

        $load = function_exists('sys_getloadavg') ? sys_getloadavg() : false;
        $uptime = @file_get_contents('/proc/uptime');
        $uptimeSeconds = is_string($uptime) && preg_match('/^([0-9.]+)/', $uptime, $m) ? (int) $m[1] : null;
        $memInfo = @file_get_contents('/proc/meminfo');
        $memTotalKb = is_string($memInfo) && preg_match('/^MemTotal:\\s+(\\d+)\\s+kB/m', $memInfo, $mm) ? (int) $mm[1] : null;
        $memAvailableKb = is_string($memInfo) && preg_match('/^MemAvailable:\\s+(\\d+)\\s+kB/m', $memInfo, $ma) ? (int) $ma[1] : null;
        $systemMemory = [
            'total' => $memTotalKb !== null ? $memTotalKb * 1024 : null,
            'available' => $memAvailableKb !== null ? $memAvailableKb * 1024 : null,
            'used' => $memTotalKb !== null && $memAvailableKb !== null ? max(0, ($memTotalKb - $memAvailableKb) * 1024) : null,
            'percent' => $memTotalKb !== null && $memAvailableKb !== null && $memTotalKb > 0 ? round(100 * ($memTotalKb - $memAvailableKb) / $memTotalKb, 1) : null,
        ];
        $this->view('dp/server-health', [
            'title' => 'سلامت سرور و عملیات',
            'checks' => $checks,
            'disk' => $disk,
            'systemMemory' => $systemMemory,
            'php' => PHP_VERSION,
            'memory' => (string) ini_get('memory_limit'),
            'memoryUsed' => memory_get_usage(true),
            'load' => is_array($load) ? array_slice($load, 0, 3) : null,
            'uptime' => $uptimeSeconds,
            'latestDb' => $latestDb,
            'latestFull' => $latestFull,
            'pending' => $pending,
            'failedSms' => $failedSms,
        ], 'dp');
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
            if (is_link($f) || !is_file($f)) continue;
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
        if (is_link($file) || is_link($sidecar) || !is_file($file) || !is_readable($file) || !is_file($sidecar)) {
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
        $name = (string) ($_GET['f'] ?? '');
        $file = BackupService::dir() . '/' . $name;
        $sidecar = $file . '.sha256';
        if (!preg_match('/^backup-\\d{8}-\\d{6}(?:-[a-f0-9]{6})?\\.sql\\.gz$/', $name)
            || is_link($file) || !is_file($file) || !is_readable($file)) {
            throw new HttpException(404);
        }
        // Backups created before checksum support remain downloadable, but new sidecars are always verified.
        if (is_file($sidecar)) {
            if (is_link($sidecar) || !is_readable($sidecar)) {
                throw new HttpException(404);
            }
            $parts = preg_split('/\\s+/', trim((string) file_get_contents($sidecar)), 2);
            $expected = (string) ($parts[0] ?? '');
            $actual = (string) @hash_file('sha256', $file);
            if (!preg_match('/^[a-f0-9]{64}$/i', $expected) || $actual === '' || !hash_equals(strtolower($expected), strtolower($actual))) {
                throw new HttpException(404);
            }
        }
        Audit::log('backup.download', 'backup', null, ['file' => $name]);
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Content-Length: ' . filesize($file));
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($file);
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
