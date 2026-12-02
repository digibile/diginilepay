<?php
declare(strict_types=1);

namespace App\Core;

final class Router
{
    private array $routes = [];

    /** فهرست کنترلر/متد همه‌ی مسیرهای ثبت‌شده (برای بازبینی پس از به‌روزرسانی). */
    public function handlers(): array
    {
        return array_map(static fn ($r) => $r['handler'] ?? ($r[2] ?? null), $this->routes);
    }

    public function get(string $path, array $handler, ?string $perm = null, bool $public = false): void
    {
        $this->add('GET', $path, $handler, $perm, $public);
    }

    public function post(string $path, array $handler, ?string $perm = null, bool $public = false): void
    {
        $this->add('POST', $path, $handler, $perm, $public);
    }

    /** POSTِ بازگشتی از سرویس بیرونی (مثلاً درگاه پرداخت)؛ بدون CSRF چون از دامنه‌ی دیگر می‌آید و اعتبارش با تأیید سمت‌سرور سنجیده می‌شود. */
    public function postExternal(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler, null, true, false);
    }

    private function add(string $method, string $path, array $handler, ?string $perm, bool $public, bool $csrf = true): void
    {
        $regex = '#^' . preg_replace('#\{slug\}#', '(?P<slug>[a-z][a-z0-9-]*)', preg_replace('#\{(?!slug\})(\w+)\}#', '(?P<$1>[0-9]+)', $path)) . '$#';
        $this->routes[] = compact('method', 'regex', 'handler', 'perm', 'public', 'csrf');
    }

    public function dispatch(string $method, string $uri): void
    {
        $method = $method === 'HEAD' ? 'GET' : $method; // پایشگرها و curl -I
        $path = rtrim((string) parse_url($uri, PHP_URL_PATH), '/') ?: '/';
        $pathMatched = false;
        foreach ($this->routes as $r) {
            if (!preg_match($r['regex'], $path, $m)) {
                continue;
            }
            $pathMatched = true;
            if ($r['method'] !== $method) {
                continue;
            }
            if (!$r['public'] && !Auth::check()) {
                header('Location: ' . (Auth::pendingStaff() ? '/manage/login' : '/login'));
                return;
            }
            if ($r['perm'] !== null && !Auth::can($r['perm'])) {
                throw new HttpException(403);
            }
            // حجم درخواست از post_max_size بیشتر است: PHP کل بدنه را دور می‌ریزد و بدون این بررسی خطای گمراه‌کننده‌ی «نشست منقضی» (419) می‌آمد
            $len = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
            if ($method === 'POST' && $len > 0 && $_POST === [] && $_FILES === [] && $len > \App\Services\UpdateService::iniBytes((string) ini_get('post_max_size'))) {
                throw new HttpException(413);
            }
            if ($method === 'POST' && $r['csrf'] && !Csrf::valid($_POST['_csrf'] ?? null)) {
                throw new HttpException(419);
            }
            $params = array_filter($m, 'is_string', ARRAY_FILTER_USE_KEY);
            [$class, $action] = $r['handler'];
            foreach ($params as $k => $v) {
                $params[$k] = $k === 'slug' ? (string) $v : (int) $v;
            }
            (new $class())->$action($params);
            return;
        }
        throw new HttpException($pathMatched ? 405 : 404);
    }
}
