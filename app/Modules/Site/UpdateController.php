<?php
declare(strict_types=1);

namespace App\Modules\Site;

use App\Core\Audit;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database as DB;
use App\Services\UpdateService;

/** آپلود و نصب بسته‌ی به‌روزرسانی (ZIP) از پنل؛ فقط system.update + تأیید رمز + UPDATE_ENABLED=1. */
final class UpdateController extends Controller
{
    private const STATUS = ['running' => 'در حال اجرا', 'applied' => 'نصب‌شده', 'failed' => 'ناموفق (بازگردانی‌شده)', 'rolled_back' => 'بازگردانی‌شده'];

    private function guard(): void
    {
        if (!UpdateService::enabled()) {
            $this->fail('/updates', ['قابلیت به‌روزرسانی از پنل غیرفعال است. در فایل .env مقدار UPDATE_ENABLED=1 را بگذارید.']);
        }
    }

    private function passwordOk(): bool
    {
        return password_verify((string) ($_POST['current_password'] ?? ''), (string) DB::scalar('SELECT password_hash FROM users WHERE id = ?', [Auth::id()]));
    }

    public function index(): void
    {
        $this->view('updates/index', [
            'title' => 'به‌روزرسانی سامانه', 'curVersion' => \App\Core\Version::CURRENT, 'rows' => DB::all('SELECT id, name, version, description, release_notes_json, status, files_count, signed, created_at, finished_at FROM system_updates ORDER BY id DESC'),
            'enabled' => UpdateService::enabled(), 'signed' => UpdateService::signingRequired(), 'status' => self::STATUS,
            'zipOk' => class_exists(\ZipArchive::class), 'writable' => is_writable(BASE_PATH . '/app') && is_writable(UpdateService::dir()),
            'maxMb' => max(1, UpdateService::effectiveLimit() >> 20), 'lim' => UpdateService::limitsEffective(), 'phpMem' => (string) ini_get('memory_limit'), 'phpExec' => (string) ini_get('max_execution_time'), 'chunk' => UpdateService::chunkBytes(), 'incoming' => UpdateService::incoming(), 'phpMb' => max(1, UpdateService::phpLimit() >> 20), 'appMb' => UpdateService::maxZip() >> 20,
        ], 'updates');
    }

    /**
     * دریافت آخرین بسته رسمی، کنترل امضا و هش، سپس نمایش پیش‌نمایش.
     * اجرای فایل‌ها و مهاجرت‌های پایگاه داده فقط پس از تأیید جداگانه در صفحه بازبینی انجام می‌شود.
     */
    public function latest(): void
    {
        $this->guard();
        try {
            $r = UpdateService::fetchLatestRelease();
            $pendingMigrations = count($r['inspection']['migrations'] ?? []);
            Audit::log('update.latest.fetch', 'system', null, [
                'ok' => true,
                'version' => $r['version'],
                'tag' => $r['tag'],
                'source_commit' => $r['source_commit'],
                'sha256' => $r['sha256'],
                'asset_size' => $r['asset_size'],
                'pending_migrations' => $pendingMigrations,
            ]);
            $this->flash(
                'success',
                'انتشار رسمی نسخه ' . $r['version'] . ' دریافت شد؛ SHA-256 و امضای بسته تأیید شدند. '
                . 'مهاجرت‌های پایگاه داده در انتظار: ' . $pendingMigrations . '. تغییرات را بازبینی و سپس جداگانه تأیید کنید.'
            );
            $this->redirect('/updates/review?t=' . rawurlencode($r['token']));
        } catch (\Throwable $e) {
            Audit::log('update.latest.fetch', 'system', null, [
                'ok' => false,
                'error' => mb_substr($e->getMessage(), 0, 300),
            ]);
            $this->flash('error', 'دریافت یا بررسی آخرین انتشار انجام نشد: ' . $e->getMessage());
            $this->redirect('/updates');
        }
    }

    public function upload(): void
    {
        $this->guard();
        $f = $_FILES['package'] ?? null;
        $err = is_array($f) ? (int) ($f['error'] ?? 1) : UPLOAD_ERR_NO_FILE;
        if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE) {
            $this->fail('/updates', ['حجم فایل بیش از سقف PHP سرور است (upload_max_filesize = ' . ini_get('upload_max_filesize') . '، post_max_size = ' . ini_get('post_max_size') . '). سقف را در cPanel ← MultiPHP INI Editor بالا ببرید یا فایل .user.ini همراه برنامه را بررسی کنید.']);
        }
        if ($err === UPLOAD_ERR_NO_FILE) {
            $this->fail('/updates', ['فایلی انتخاب نشده است.']);
        }
        if ($err === UPLOAD_ERR_NO_TMP_DIR || $err === UPLOAD_ERR_CANT_WRITE) {
            $this->fail('/updates', ['سرور نتوانست فایل موقت را بنویسد (پوشه‌ی tmp یا فضای دیسک)؛ به پشتیبانی هاست اطلاع دهید.']);
        }
        if (!is_array($f) || $err !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $this->fail('/updates', ['فایل آپلود نشد (خطای آپلود ' . $err . ').']);
        }
        $r = UpdateService::inspect((string) $f['tmp_name']);
        Audit::log('update.inspect', 'system', null, ['ok' => $r['ok'], 'sha256' => $r['sha256'], 'errors' => count($r['errors'])]);
        if (!$r['ok']) {
            $this->fail('/updates', array_slice($r['errors'], 0, 15));
        }
        $this->redirect('/updates/review?t=' . $r['token']);
    }

    /** ذخیره‌ی تنظیمات حجم آپلود (سقف برنامه + .user.ini برای PHP) — با تأیید رمز */
    public function saveLimits(): void
    {
        if (!$this->passwordOk()) {
            $this->fail('/updates#limits', ['رمز عبور فعلی نادرست است.']);
        }
        $r = UpdateService::saveLimits($_POST);
        if (!$r['ok']) {
            $this->fail('/updates#limits', $r['errors']);
        }
        Audit::log('update.limits', 'system', null, ['written' => $r['written']]);
        $this->flash('success', 'تنظیمات ذخیره شد' . ($r['written'] ? ' و در ' . implode(' و ', $r['written']) . ' نوشته شد؛ اعمال روی PHP تا ۵ دقیقه طول می‌کشد.' : '؛ ولی نوشتن .user.ini ممکن نشد (دسترسی نوشتن)؛ مقادیر را در cPanel ← MultiPHP INI Editor بگذارید. سقف بسته‌ی بروزرسانی (آپلود تکه‌ای) اعمال شد.'));
        $this->redirect('/updates#limits');
    }

    /** آپلود تکه‌ای (مستقل از سقف PHP): هر تکه جدا ذخیره می‌شود و در پایان به هم چسبانده و بررسی می‌شود. */
    public function chunk(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $out = static function (array $j): never {
            echo json_encode($j, JSON_UNESCAPED_UNICODE);
            exit;
        };
        if (!UpdateService::enabled()) {
            $out(['ok' => false, 'error' => 'قابلیت به‌روزرسانی در .env روشن نیست (UPDATE_ENABLED=1).']);
        }
        $id = (string) ($_POST['id'] ?? '');
        $i = (int) ($_POST['i'] ?? -1);
        $n = (int) ($_POST['n'] ?? 0);
        $size = (int) ($_POST['size'] ?? 0);
        $chunkBytes = max(1, UpdateService::chunkBytes());
        $expectedChunks = UpdateService::expectedChunkCount($size, $chunkBytes);
        $f = $_FILES['part'] ?? null;
        $maxChunks = (int) ceil(UpdateService::maxZip() / $chunkBytes);
        if (!preg_match('/^[a-f0-9]{32}$/', $id) || $i < 0 || $n < 1 || $i >= $n || $n > $maxChunks
            || $size < 100 || $size > UpdateService::maxZip() || $n !== $expectedChunks) {
            $out(['ok' => false, 'error' => 'پارامتر یا اندازه‌ی کل آپلود نامعتبر است؛ فایل را دوباره انتخاب کنید.']);
        }
        if (!is_array($f) || (int) ($f['error'] ?? 1) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $f['tmp_name'])) {
            $out(['ok' => false, 'error' => 'تکه آپلود نشد (کد ' . (is_array($f) ? (int) ($f['error'] ?? 1) : 4) . '؛ سقف PHP: ' . ini_get('post_max_size') . ').']);
        }
        $expectedPartSize = UpdateService::expectedChunkSize($size, $chunkBytes, $i);
        if ($expectedPartSize < 1 || (int) $f['size'] !== $expectedPartSize) {
            $out(['ok' => false, 'error' => 'اندازه‌ی تکه با اندازه‌ی فایل اصلی هم‌خوانی ندارد؛ آپلود را دوباره شروع کنید.']);
        }
        $dir = UpdateService::dir('up-' . $id);
        if (!is_dir($dir) || is_link($dir) || is_link($dir . '/.lock')) {
            $out(['ok' => false, 'error' => 'پوشه‌ی آپلود موقت معتبر نیست.']);
        }
        $uploadLock = @fopen($dir . '/.lock', 'c');
        if (!$uploadLock || !flock($uploadLock, LOCK_EX | LOCK_NB)) {
            if (is_resource($uploadLock)) fclose($uploadLock);
            $out(['ok' => false, 'error' => 'این آپلود هم‌اکنون در حال پردازش است؛ چند لحظه بعد دوباره تلاش کنید.']);
        }
        // پاکسازی آپلودهای نیمه‌کاره‌ی قدیمی (بیش از یک روز)
        foreach (glob(UpdateService::dir() . '/up-*', GLOB_ONLYDIR) ?: [] as $old) {
            if (filemtime($old) < time() - 86400) {
                array_map('unlink', glob($old . '/*') ?: []);
                @rmdir($old);
            }
        }
        $sum = 0;
        foreach (glob($dir . '/*.part') ?: [] as $p) {
            $sum += (int) filesize($p);
        }
        $partPath = $dir . '/' . $i . '.part';
        if (is_link($partPath)) {
            $out(['ok' => false, 'error' => 'مسیر تکه‌ی آپلود معتبر نیست.']);
        }
        $replacedSize = is_file($partPath) ? (int) filesize($partPath) : 0;
        if ($sum - $replacedSize + (int) $f['size'] > UpdateService::maxZip()) {
            $out(['ok' => false, 'error' => 'حجم بسته از سقف ' . (UpdateService::maxZip() >> 20) . ' مگابایت بیشتر شد.']);
        }
        if (!move_uploaded_file((string) $f['tmp_name'], $partPath)) {
            $out(['ok' => false, 'error' => 'ذخیره‌ی تکه روی سرور ممکن نشد (دسترسی نوشتن storage/updates یا فضای دیسک).']);
        }
        $out(['ok' => true]);
    }

    /** پایان آپلود تکه‌ای: چسباندن، بررسی اندازه و بررسی بسته */
    public function finish(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $out = static function (array $j): never {
            echo json_encode($j, JSON_UNESCAPED_UNICODE);
            exit;
        };
        if (!UpdateService::enabled()) {
            $out(['ok' => false, 'error' => 'قابلیت به‌روزرسانی روشن نیست.']);
        }

        $id = (string) ($_POST['id'] ?? '');
        $n = (int) ($_POST['n'] ?? 0);
        $size = (int) ($_POST['size'] ?? 0);
        $chunkBytes = max(1, UpdateService::chunkBytes());
        $maxChunks = (int) ceil(UpdateService::maxZip() / $chunkBytes);
        if (!preg_match('/^[a-f0-9]{32}$/', $id) || $n < 1 || $n > $maxChunks
            || $size < 100 || $size > UpdateService::maxZip()
            || $n !== UpdateService::expectedChunkCount($size, $chunkBytes)) {
            $out(['ok' => false, 'error' => 'اندازه یا تعداد تکه‌های ارسالی با سقف مجاز هم‌خوانی ندارد.']);
        }

        $root = UpdateService::dir();
        $dir = $root . '/up-' . $id;
        if (!is_dir($dir) || is_link($dir) || is_link($dir . '/.lock')) {
            $out(['ok' => false, 'error' => 'پوشه‌ی آپلود موقت معتبر نیست؛ آپلود را دوباره شروع کنید.']);
        }
        $uploadLock = @fopen($dir . '/.lock', 'c');
        if (!$uploadLock || !flock($uploadLock, LOCK_EX | LOCK_NB)) {
            if (is_resource($uploadLock)) fclose($uploadLock);
            $out(['ok' => false, 'error' => 'این آپلود در حال دریافت یا پردازش است؛ چند لحظه بعد دوباره تلاش کنید.']);
        }
        $parts = glob($dir . '/*.part') ?: [];
        if (count($parts) !== $n) {
            $out(['ok' => false, 'error' => 'تعداد تکه‌های دریافت‌شده کامل نیست؛ آپلود را از سر بگیرید.']);
        }
        for ($k = 0; $k < $n; $k++) {
            $p = $dir . '/' . $k . '.part';
            $expected = UpdateService::expectedChunkSize($size, $chunkBytes, $k);
            if (!is_file($p) || is_link($p) || (int) filesize($p) !== $expected) {
                $out(['ok' => false, 'error' => 'تکه‌ی شماره‌ی ' . $k . ' ناقص یا نامعتبر است؛ آپلود را از سر بگیرید.']);
            }
        }

        $asm = $root . '/asm-' . $id . '.zip';
        $w = @fopen($asm, 'xb');
        if (!$w) {
            $out(['ok' => false, 'error' => 'این آپلود در حال پردازش است یا فایل موقت آن وجود دارد؛ چند لحظه بعد دوباره بررسی کنید.']);
        }

        try {
            $total = 0;
            for ($k = 0; $k < $n; $k++) {
                $p = $dir . '/' . $k . '.part';
                $expected = UpdateService::expectedChunkSize($size, $chunkBytes, $k);
                $r = @fopen($p, 'rb');
                if (!$r) {
                    throw new \RuntimeException('خواندن تکه‌ی شماره‌ی ' . $k . ' ناموفق بود.');
                }
                try {
                    $copied = stream_copy_to_stream($r, $w);
                } finally {
                    fclose($r);
                }
                if (!is_int($copied) || $copied !== $expected) {
                    throw new \RuntimeException('کپی تکه‌ی شماره‌ی ' . $k . ' ناقص بود؛ تکه‌ها برای تلاش مجدد حفظ شدند.');
                }
                $total += $copied;
            }
            if ($total !== $size || !fflush($w)) {
                throw new \RuntimeException('فایل نهایی کامل روی دیسک نوشته نشد؛ تکه‌ها حفظ شدند.');
            }
            if (!fclose($w)) {
                $w = null;
                throw new \RuntimeException('بستن فایل موقت بسته ناموفق بود.');
            }
            $w = null;

            $r = UpdateService::inspect($asm);
            @unlink($asm);
            array_map('unlink', glob($dir . '/*.part') ?: []);
            flock($uploadLock, LOCK_UN);
            fclose($uploadLock);
            $uploadLock = null;
            @unlink($dir . '/.lock');
            @rmdir($dir);
            Audit::log('update.inspect', 'system', null, ['ok' => $r['ok'], 'sha256' => $r['sha256'], 'errors' => count($r['errors']), 'chunked' => true]);
            $r['ok'] ? $out(['ok' => true, 'redirect' => '/updates/review?t=' . $r['token']]) : $out(['ok' => false, 'error' => implode(' | ', array_slice($r['errors'], 0, 6))]);
        } catch (\Throwable $e) {
            if (is_resource($w)) {
                @fclose($w);
            }
            @unlink($asm);
            $out(['ok' => false, 'error' => 'پردازش بسته ناموفق بود؛ تکه‌های آپلود حفظ شدند. ' . $e->getMessage()]);
        }
    }

    /** بررسی فایل ZIP که با FTP/File Manager در storage/updates/incoming گذاشته شده */
    public function local(): void
    {
        $this->guard();
        $name = basename($this->input('name'));
        $src = UpdateService::dir('incoming') . '/' . $name;
        if (!preg_match('/^[A-Za-z0-9._\-]{1,100}\.zip$/', $name) || !is_file($src)) {
            $this->fail('/updates', ['فایل در پوشه‌ی incoming پیدا نشد.']);
        }
        $tmp = UpdateService::dir() . '/loc-' . bin2hex(random_bytes(8)) . '.zip';
        if (!@copy($src, $tmp)) {
            $this->fail('/updates', ['کپی فایل برای بررسی ممکن نشد (فضای دیسک؟).']);
        }
        $r = UpdateService::inspect($tmp);
        @unlink($tmp);
        Audit::log('update.inspect', 'system', null, ['ok' => $r['ok'], 'sha256' => $r['sha256'], 'errors' => count($r['errors']), 'local' => true]);
        if (!$r['ok']) {
            $this->fail('/updates', array_slice($r['errors'], 0, 15));
        }
        $this->redirect('/updates/review?t=' . $r['token']);
    }

    public function review(): void
    {
        $this->guard();
        $t = (string) ($_GET['t'] ?? '');
        $path = UpdateService::pendingPath($t);
        $r = $path ? UpdateService::inspect($path, $t) : null;
        if (!$r || !$r['ok']) {
            $this->fail('/updates', $r ? $r['errors'] : ['بسته‌ی بررسی‌شده پیدا نشد؛ دوباره آپلود کنید.']);
        }
        $this->view('updates/review', ['title' => 'بررسی بسته‌ی به‌روزرسانی', 'r' => $r, 't' => $t, 'curVersion' => \App\Core\Version::CURRENT], 'updates');
    }

    public function install(): void
    {
        $this->guard();
        $t = $this->input('t');
        if (!$this->passwordOk()) {
            $this->fail('/updates/review?t=' . rawurlencode($t), ['رمز عبور فعلی نادرست است.']);
        }
        $mode = $this->input('mode');
        $r = UpdateService::install($t, Auth::id(), $mode);
        Audit::log('update.install', 'system', $r['id'] ?: null, ['ok' => $r['ok']]);
        $r['ok'] ? $this->flash('success', 'به‌روزرسانی با موفقیت نصب شد.') : $this->flash('error', 'نصب ناموفق بود و فایل‌ها به حالت قبل برگشتند: ' . $r['error']);
        $this->redirect($r['id'] ? '/updates/' . $r['id'] : '/updates');
    }

    public function show(array $p): void
    {
        $row = DB::one('SELECT * FROM system_updates WHERE id = ?', [(int) $p['id']]) ?? $this->notFound();
        $last = (int) DB::scalar("SELECT MAX(id) FROM system_updates WHERE status = 'applied'");
        $this->view('updates/show', ['title' => 'به‌روزرسانی ' . (int) $row['id'], 'u' => $row, 'status' => self::STATUS, 'canRollback' => $row['status'] === 'applied' && (int) $row['id'] === $last && UpdateService::enabled()], 'updates');
    }

    /** دانلود امن بسته‌ی اصلی همان انتشار؛ فایل آرشیو پس از نصب هرگز خودکار پاک نمی‌شود. */
    public function downloadPackage(array $p): void
    {
        $id = (int) ($p['id'] ?? 0);
        if ($id < 1) {
            $this->notFound();
        }
        $row = DB::one('SELECT id, name, version, package_sha256 FROM system_updates WHERE id = ?', [$id]);
        if (!$row) {
            $this->notFound();
        }
        $file = UpdateService::releasePackagePath($id);
        if (!is_file($file) || !is_readable($file)) {
            $this->fail('/updates/' . $id, ['آرشیو این انتشار در زمان نصب ذخیره نشده است؛ برای سابقه‌های قدیمی لینک دانلود قابل بازیابی نیست.']);
        }
        $actualHash = (string) @hash_file('sha256', $file);
        if ($actualHash === '' || !hash_equals((string) $row['package_sha256'], $actualHash)) {
            $this->fail('/updates/' . $id, ['هش آرشیو با رکورد انتشار مطابقت ندارد؛ دانلود برای جلوگیری از دریافت فایل دستکاری‌شده متوقف شد.']);
        }
        $filename = 'diginilepay-' . preg_replace('/[^A-Za-z0-9._-]/', '-', (string) $row['version']) . '-release-' . $id . '.zip';
        header('Content-Type: application/zip');
        header('Content-Length: ' . (string) filesize($file));
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store');
        readfile($file);
        exit;
    }

    public function rollback(array $p): void
    {
        $this->guard();
        $id = (int) $p['id'];
        if (!$this->passwordOk()) {
            $this->fail('/updates/' . $id, ['رمز عبور فعلی نادرست است.']);
        }
        $r = UpdateService::rollback($id, Auth::id());
        Audit::log('update.rollback', 'system', $id, ['ok' => $r['ok']]);
        $r['ok'] ? $this->flash('success', 'فایل‌ها به نسخه‌ی قبل برگشت (مهاجرت‌های دیتابیس برنگشتند).') : $this->flash('error', $r['error']);
        $this->redirect('/updates/' . $id);
    }
}
