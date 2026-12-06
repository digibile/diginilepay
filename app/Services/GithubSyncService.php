<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\Crypto;
use App\Core\Database as DB;

/**
 * خروجی کنترل‌شده‌ی فایل‌های متنی سرور به GitHub.
 * فقط فایل‌های مجاز انتخابی commit می‌شوند؛ حذف از راه دور انجام نمی‌شود.
 */
final class GithubSyncService
{
    private const API = 'https://api.github.com';
    private const ROOTS = ['app', 'resources', 'routes', 'public/assets', 'database/migrations', 'bin', 'tests', 'docs'];
    private const ROOT_FILES = ['README.md', 'DEPLOY.md', 'CHANGELOG.md', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'pnpm-lock.yaml', 'phpunit.xml', 'phpunit.xml.dist'];
    private const EXT = ['php','js','css','sql','md','json','svg','txt','sh','yml','yaml','xml','html'];

    public static function config(): array
    {
        $r = DB::one('SELECT repository, branch_name, token_enc, enabled FROM system_github_sync WHERE id = 1');
        return [
            'repository' => (string) ($r['repository'] ?? ''),
            'branch' => (string) ($r['branch_name'] ?? 'main'),
            'token' => !empty($r['token_enc']) ? (Crypto::decrypt((string) $r['token_enc']) ?? '') : '',
            'enabled' => (int) ($r['enabled'] ?? 0) === 1,
            'token_set' => !empty($r['token_enc']),
        ];
    }

    public static function save(string $repo, string $branch, ?string $token, bool $enabled, int $userId): void
    {
        DB::tx(static function () use ($repo, $branch, $token, $enabled, $userId): void {
            $old = DB::one('SELECT token_enc FROM system_github_sync WHERE id = 1');
            $enc = $token !== null && $token !== '' ? Crypto::encrypt($token) : ($old['token_enc'] ?? null);
            if ($old) {
                DB::exec(
                    'UPDATE system_github_sync SET repository = ?, branch_name = ?, token_enc = ?, enabled = ?, updated_by = ?, updated_at = ? WHERE id = 1',
                    [$repo, $branch, $enc, $enabled ? 1 : 0, $userId, date('Y-m-d H:i:s')]
                );
            } else {
                DB::exec(
                    'INSERT INTO system_github_sync (id, repository, branch_name, token_enc, enabled, updated_by, updated_at) VALUES (1, ?, ?, ?, ?, ?, ?)',
                    [$repo, $branch, $enc, $enabled ? 1 : 0, $userId, date('Y-m-d H:i:s')]
                );
            }
        });
    }

    private static function request(string $method, string $path, array $payload = []): array
    {
        $cfg = self::config();
        if (!$cfg['token'] || !$cfg['repository']) {
            throw new \RuntimeException('ابتدا مخزن و توکن دسترسی GitHub را در تنظیمات ذخیره کنید.');
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('افزونه cURL در PHP فعال نیست.');
        }
        $url = self::API . $path;
        $ch = curl_init($url);
        $headers = [
            'Accept: application/vnd.github+json',
            'Authorization: Bearer ' . $cfg['token'],
            'X-GitHub-Api-Version: 2022-11-28',
            'User-Agent: DigiNilePay-Server-Sync',
        ];
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 12,
            CURLOPT_TIMEOUT => 45,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
        ]);
        if ($method !== 'GET') {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
        }
        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($body === false) {
            throw new \RuntimeException('ارتباط امن با GitHub برقرار نشد: ' . $err);
        }
        $data = json_decode((string) $body, true);
        if ($status < 200 || $status >= 300 || !is_array($data)) {
            $message = is_array($data) ? (string) ($data['message'] ?? 'پاسخ نامعتبر GitHub') : 'پاسخ غیرقابل‌خواندن از GitHub';
            if ($status === 401) $message = 'توکن GitHub معتبر نیست یا منقضی شده است.';
            if ($status === 403) $message = 'دسترسی توکن کافی نیست؛ مجوز Contents: Read and write لازم است یا محدودیت API اعمال شده است.';
            if ($status === 404) $message = 'مخزن یا شاخه پیدا نشد؛ نام مخزن و دسترسی توکن را بررسی کنید.';
            if ($status === 409 || $status === 422) $message = 'GitHub تغییر هم‌زمان یا تعارض شاخه را گزارش کرد؛ دوباره اسکن کنید.';
            throw new \RuntimeException('GitHub (' . $status . '): ' . $message);
        }
        return $data;
    }

    private static function repoPath(): string
    {
        $repo = self::config()['repository'];
        if (!preg_match('#^[A-Za-z0-9_.-]{1,39}/[A-Za-z0-9_.-]{1,100}$#', $repo)) {
            throw new \RuntimeException('نام مخزن باید به شکل owner/repository باشد.');
        }
        return '/repos/' . $repo;
    }

    public static function probe(): array
    {
        $r = self::request('GET', self::repoPath());
        if (!empty($r['archived'])) throw new \RuntimeException('مخزن آرشیو شده و قابل ارسال نیست.');
        return ['full_name' => (string) ($r['full_name'] ?? ''), 'default_branch' => (string) ($r['default_branch'] ?? ''), 'private' => (bool) ($r['private'] ?? false), 'permissions' => $r['permissions'] ?? []];
    }

    /**
     * دریافت ZIP رسمی آخرین انتشار مخزن؛ فایل بدون اجرا به مسیر موقت منتقل می‌شود
     * و کنترل امضا/manifest فقط در UpdateService انجام خواهد شد.
     * @return array{file:string,version:string,tag:string,asset:string,sha256:string}
     */
    public static function downloadLatestUpdatePackage(): array
    {
        $cfg = self::config();
        if (!$cfg['enabled']) {
            throw new \RuntimeException('همگام‌سازی GitHub غیرفعال است.');
        }
        $release = self::request('GET', self::repoPath() . '/releases/latest');
        $assets = is_array($release['assets'] ?? null) ? $release['assets'] : [];
        $asset = null;
        foreach ($assets as $candidate) {
            $name = (string) ($candidate['name'] ?? '');
            if (preg_match('/^diginilepay-[0-9A-Za-z._-]+-update\.zip$/', $name)
                && (int) ($candidate['id'] ?? 0) > 0) {
                $asset = $candidate;
                break;
            }
        }
        if (!$asset) {
            throw new \RuntimeException('در آخرین انتشار GitHub فایل نصب مستقیم diginilepay-*-update.zip پیدا نشد.');
        }
        $assetSize = (int) ($asset['size'] ?? 0);
        if ($assetSize < 100 || $assetSize > 3 * 1024 * 1024 * 1024) {
            throw new \RuntimeException('اندازه‌ی اعلام‌شده‌ی بسته‌ی GitHub خارج از محدوده‌ی مجاز است.');
        }
        if (!function_exists('curl_init')) {
            throw new \RuntimeException('افزونه cURL در PHP فعال نیست.');
        }
        $dir = BASE_PATH . '/storage/updates/github';
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('پوشه موقت دریافت بسته از GitHub ساخته نشد.');
        }
        @chmod($dir, 0750);
        $file = $dir . '/release-' . bin2hex(random_bytes(12)) . '.zip';
        $handle = @fopen($file, 'xb');
        if (!$handle) {
            throw new \RuntimeException('فایل موقت دریافت بسته ساخته نشد.');
        }
        $url = self::API . self::repoPath() . '/releases/assets/' . (int) $asset['id'];
        $headers = [
            'Accept: application/octet-stream',
            'Authorization: Bearer ' . $cfg['token'],
            'X-GitHub-Api-Version: 2022-11-28',
            'User-Agent: DigiNilePay-Release-Downloader',
        ];
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_FILE => $handle,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_TIMEOUT => 60,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_NOPROGRESS => false,
            CURLOPT_XFERINFOFUNCTION => static function ($curl, $downloadTotal, $downloaded, $uploadTotal, $uploaded): int {
                return $downloaded > 3 * 1024 * 1024 * 1024 ? 1 : 0;
            },
        ]);
        $ok = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $redirect = (string) curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        $error = curl_error($ch);
        curl_close($ch);

        // توکن فقط به api.github.com ارسال می‌شود؛ URL امضاشده‌ی CDN بدون Authorization دریافت می‌شود.
        if (in_array($status, [301, 302, 303, 307, 308], true) && $redirect !== '') {
            $parts = parse_url($redirect);
            $host = strtolower((string) ($parts['host'] ?? ''));
            if (($parts['scheme'] ?? '') !== 'https'
                || !in_array($host, ['release-assets.githubusercontent.com', 'objects.githubusercontent.com'], true)
                || (isset($parts['port']) && (int) $parts['port'] !== 443)
                || isset($parts['user']) || isset($parts['pass'])) {
                fclose($handle);
                @unlink($file);
                throw new \RuntimeException('مقصد تغییرمسیر دانلود GitHub معتبر نیست؛ درخواست برای حفاظت از توکن متوقف شد.');
            }
            fclose($handle);
            $handle = @fopen($file, 'wb');
            if (!$handle) {
                @unlink($file);
                throw new \RuntimeException('فایل مقصد برای دریافت بسته باز نشد.');
            }
            $download = curl_init($redirect);
            curl_setopt_array($download, [
                CURLOPT_FILE => $handle,
                CURLOPT_CONNECTTIMEOUT => 15,
                CURLOPT_TIMEOUT => 600,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_NOPROGRESS => false,
                CURLOPT_XFERINFOFUNCTION => static function ($curl, $downloadTotal, $downloaded, $uploadTotal, $uploaded): int {
                    return $downloaded > 3 * 1024 * 1024 * 1024 ? 1 : 0;
                },
            ]);
            $ok = curl_exec($download);
            $status = (int) curl_getinfo($download, CURLINFO_HTTP_CODE);
            $error = curl_error($download);
            curl_close($download);
        }
        fclose($handle);
        if ($ok === false || $status < 200 || $status >= 300 || !is_file($file)
            || (int) filesize($file) !== $assetSize) {
            @unlink($file);
            throw new \RuntimeException('دریافت بسته از GitHub ناموفق بود' . ($status ? ' (HTTP ' . $status . ')' : '') . ($error !== '' ? ': ' . $error : '.') );
        }
        @chmod($file, 0640);
        $sha256 = (string) hash_file('sha256', $file);
        $assetDigest = (string) ($asset['digest'] ?? '');
        if (preg_match('/^sha256:([a-f0-9]{64})$/i', $assetDigest, $digestMatch)
            && !hash_equals(strtolower($digestMatch[1]), strtolower($sha256))) {
            @unlink($file);
            throw new \RuntimeException('SHA-256 بسته‌ی دریافتی با checksum ثبت‌شده در GitHub مطابقت ندارد.');
        }
        $version = preg_replace('/^diginilepay-(.+)-update\.zip$/', '$1', (string) $asset['name']);
        return [
            'file' => $file,
            'version' => (string) $version,
            'tag' => (string) ($release['tag_name'] ?? ''),
            'asset' => (string) $asset['name'],
            'sha256' => $sha256,
        ];
    }

    private static function branchHead(): array
    {
        $cfg = self::config();
        $branch = str_replace('%2F', '/', rawurlencode($cfg['branch']));
        $r = self::request('GET', self::repoPath() . '/git/ref/heads/' . $branch);
        return ['sha' => (string) ($r['object']['sha'] ?? ''), 'ref' => (string) ($r['ref'] ?? '')];
    }

    private static function allowed(string $path): bool
    {
        if ($path === '' || str_starts_with($path, '/') || str_contains($path, '..') || str_contains($path, '\\')) return false;
        foreach (explode('/', $path) as $part) {
            if ($part === '' || $part[0] === '.') return false;
        }
        if (preg_match('#(^|/)(vendor|node_modules|storage|cache|logs|backups|\.git|\.github|\.idea|\.vscode)(/|$)#i', $path)) return false;
        if (preg_match('/(^|\/)(\.env[^\/]*|.*\.(pem|key|p12|pfx|crt|cer|sql\.gz|zip|log|bak|dump))$/i', $path)) return false;
        if (in_array($path, self::ROOT_FILES, true)) return true;
        $rootOk = false;
        foreach (self::ROOTS as $root) {
            if (str_starts_with($path, $root . '/')) { $rootOk = true; break; }
        }
        return $rootOk && in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), self::EXT, true);
    }

    private static function contentSafe(string $content): bool
    {
        if (str_contains($content, "\0")) return false;
        $patterns = [
            '/-----BEGIN (?:RSA |EC |OPENSSH )?PRIVATE KEY-----/',
            '/\bgh[pousr]_[A-Za-z0-9]{30,}\b/',
            '/\bgithub_pat_[A-Za-z0-9_]{30,}\b/',
            '/\bAKIA[0-9A-Z]{16}\b/',
            '/\b(?:sk_live|rk_live)_[A-Za-z0-9]{16,}\b/',
            '/(?:api[_-]?key|client[_-]?secret|access[_-]?token|refresh[_-]?token|private[_-]?key)\\s*(?:[\'\"])?\\s*(?:=>|=|:)\\s*[\'\"][^\'\"]{16,}[\'\"]/i',
            '#https?://[^/\\s:@]+:[^/\\s@]+@#i',
        ];
        foreach ($patterns as $p) if (preg_match($p, $content)) return false;
        return true;
    }

    /** @return array<string,string> path => content */
    private static function inventory(): array
    {
        $out = [];
        foreach (self::ROOT_FILES as $p) {
            $f = BASE_PATH . '/' . $p;
            if (is_file($f) && is_readable($f) && filesize($f) <= 2 * 1024 * 1024) {
                $c = file_get_contents($f);
                if (is_string($c) && self::allowed($p) && self::contentSafe($c)) $out[$p] = $c;
            }
        }
        foreach (self::ROOTS as $root) {
            $base = BASE_PATH . '/' . $root;
            if (!is_dir($base)) continue;
            $it = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
            foreach ($it as $file) {
                if (!$file->isFile() || $file->isLink()) continue;
                $p = str_replace(DIRECTORY_SEPARATOR, '/', substr($file->getPathname(), strlen(BASE_PATH) + 1));
                if (!self::allowed($p) || $file->getSize() > 2 * 1024 * 1024) continue;
                $c = @file_get_contents($file->getPathname());
                if (is_string($c) && self::contentSafe($c)) $out[$p] = $c;
            }
        }
        ksort($out);
        return $out;
    }

    public static function scan(): array
    {
        $cfg = self::config();
        if (!$cfg['enabled']) throw new \RuntimeException('همگام‌سازی در تنظیمات غیرفعال است.');
        $head = self::branchHead();
        if ($head['sha'] === '') throw new \RuntimeException('شاخه مقصد SHA معتبر ندارد.');
        $commitMeta = self::request('GET', self::repoPath() . '/git/commits/' . $head['sha']);
        $baseTree = (string) ($commitMeta['tree']['sha'] ?? '');
        if ($baseTree === '') throw new \RuntimeException('درخت commit شاخه مقصد قابل خواندن نیست.');
        $tree = self::request('GET', self::repoPath() . '/git/trees/' . $baseTree . '?recursive=1');
        if (!empty($tree['truncated'])) throw new \RuntimeException('درخت مخزن GitHub ناقص برگشته است؛ اسکن متوقف شد تا مقایسه اشتباه انجام نشود.');
        $remote = [];
        foreach (($tree['tree'] ?? []) as $node) {
            if (($node['type'] ?? '') === 'blob') $remote[(string) $node['path']] = (string) ($node['sha'] ?? '');
        }
        $local = self::inventory();
        $items = [];
        foreach ($local as $path => $content) {
            $sha = sha1('blob ' . strlen($content) . "\0" . $content);
            $remoteSha = $remote[$path] ?? null;
            $status = $remoteSha === null ? 'new' : ($remoteSha === $sha ? 'same' : 'changed');
            if ($status !== 'same') $items[] = ['path' => $path, 'status' => $status, 'bytes' => strlen($content), 'sha' => $sha];
        }
        $remoteOnly = [];
        foreach ($remote as $path => $sha) {
            if (!isset($local[$path]) && self::allowed($path)) $remoteOnly[] = $path;
        }
        sort($remoteOnly);
        return ['repository' => $cfg['repository'], 'branch' => $cfg['branch'], 'base_sha' => $head['sha'], 'base_tree' => $baseTree, 'items' => $items, 'remote_only' => $remoteOnly, 'local_count' => count($local), 'remote_count' => count($remote), 'skipped_remote_deletions' => true];
    }

    public static function publish(array $selected, string $expectedHead, string $message): array
    {
        $cfg = self::config();
        if (!$cfg['enabled']) throw new \RuntimeException('همگام‌سازی غیرفعال است.');
        if (!$selected || count($selected) > 100) throw new \RuntimeException('بین ۱ تا ۱۰۰ فایل را برای ارسال انتخاب کنید.');
        if (!preg_match('/^[0-9a-f]{40}$/', $expectedHead)) throw new \RuntimeException('شناسه مبنای اسکن معتبر نیست؛ دوباره اسکن کنید.');
        $head = self::branchHead();
        if (!hash_equals($expectedHead, $head['sha'])) throw new \RuntimeException('شاخه GitHub پس از اسکن تغییر کرده است؛ برای جلوگیری از بازنویسی، دوباره اسکن کنید.');
        $local = self::inventory();
        $commitMeta = self::request('GET', self::repoPath() . '/git/commits/' . $head['sha']);
        $baseTree = (string) ($commitMeta['tree']['sha'] ?? '');
        if ($baseTree === '') throw new \RuntimeException('درخت commit شاخه مقصد قابل خواندن نیست.');
        $scan = self::scan();
        if (!hash_equals($expectedHead, $scan['base_sha'])) throw new \RuntimeException('شاخه GitHub هنگام اسکن تغییر کرد؛ دوباره اسکن کنید.');
        $diff = [];
        foreach ($scan['items'] as $item) $diff[$item['path']] = $item;
        $rawSelected = $selected;
        $selected = array_values(array_filter($selected, 'is_string'));
        if (count($selected) !== count($rawSelected) || count($selected) !== count(array_unique($selected))) throw new \RuntimeException('فهرست فایل‌های انتخابی نامعتبر یا تکراری است.');
        $tree = [];
        $totalBytes = 0;
        foreach ($selected as $path) {
            if (!isset($diff[$path], $local[$path]) || !self::allowed($path)) throw new \RuntimeException('فایل انتخاب‌شده دیگر در اختلاف‌های مجاز نیست: ' . basename($path));
            $localSha = sha1('blob ' . strlen($local[$path]) . "\0" . $local[$path]);
            if (!hash_equals((string) $diff[$path]['sha'], $localSha)) throw new \RuntimeException('فایل سرور پس از اسکن تغییر کرده است: ' . basename($path) . '؛ دوباره اسکن کنید.');
            $totalBytes += strlen($local[$path]);
            if ($totalBytes > 10 * 1024 * 1024) throw new \RuntimeException('حجم مجموع فایل‌های انتخابی بیش از ۱۰ مگابایت است؛ آن‌ها را در چند ارسال جداگانه بفرستید.');
            $tree[] = ['path' => $path, 'mode' => '100644', 'type' => 'blob', 'content' => $local[$path]];
        }
        $newTree = self::request('POST', self::repoPath() . '/git/trees', ['base_tree' => $baseTree, 'tree' => $tree]);
        $msg = trim($message);
        if ($msg === '') $msg = 'Sync selected server files';
        $msg = mb_substr($msg, 0, 120);
        $commit = self::request('POST', self::repoPath() . '/git/commits', ['message' => $msg, 'tree' => $newTree['sha'], 'parents' => [$head['sha']]]);
        $branch = str_replace('%2F', '/', rawurlencode($cfg['branch']));
        self::request('PATCH', self::repoPath() . '/git/refs/heads/' . $branch, ['sha' => $commit['sha'], 'force' => false]);
        return ['sha' => (string) $commit['sha'], 'url' => (string) ($commit['html_url'] ?? ''), 'files' => count($tree), 'head_before' => $head['sha']];
    }

    public static function record(string $status, int $files, ?string $sha, string $summary, int $actor): void
    {
        $cfg = self::config();
        DB::insert('INSERT INTO system_github_sync_runs (repository, branch_name, status, files_count, commit_sha, summary, actor_id, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', [
            $cfg['repository'], $cfg['branch'], $status, $files, $sha, mb_substr($summary, 0, 500), $actor, date('Y-m-d H:i:s')
        ]);
    }
}
