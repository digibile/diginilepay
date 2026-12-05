<?php
declare(strict_types=1);

namespace App\Modules\Site;

/**
 * سرو فایل‌های css/js/تصویر از public/assets برنامه با آدرس نسخه‌دار: /assets-v/<نسخه>/<مسیر>.
 * چون این آدرس هر نسخه تازه است، نه کش Cloudflare/LiteSpeed و نه یک کپی قدیمی از assets در public_html (چیدمان «dbp + public_html جدا»)
 * نمی‌توانند فایل قدیمی را نشان دهند. فایل همیشه از ریشه‌ی خود برنامه خوانده می‌شود.
 */
final class AssetServer
{
    private const TYPES = [
        'css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8', 'json' => 'application/json',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif',
        'webp' => 'image/webp', 'ico' => 'image/x-icon', 'woff' => 'font/woff', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf',
    ];

    public static function matches(string $uri): bool
    {
        return str_starts_with((string) parse_url($uri, PHP_URL_PATH), '/assets-v/');
    }

    public static function serve(string $uri): void
    {
        $path = rawurldecode((string) parse_url($uri, PHP_URL_PATH));
        $parts = explode('/', ltrim(substr($path, strlen('/assets-v/')), '/'), 2);
        $rel = $parts[1] ?? '';
        $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
        $base = realpath(BASE_PATH . '/public/assets');
        $file = $base ? realpath($base . '/' . $rel) : false;
        if ($rel === '' || str_contains($rel, "\0") || !isset(self::TYPES[$ext]) || !$file || !str_starts_with($file, $base . DIRECTORY_SEPARATOR) || !is_file($file)) {
            http_response_code(404);
            header('Content-Type: text/plain; charset=utf-8');
            echo 'پیدا نشد';
            return;
        }
        $etag = '"' . md5($file . filemtime($file) . filesize($file)) . '"';
        header('Content-Type: ' . self::TYPES[$ext]);
        header('Cache-Control: public, max-age=31536000, immutable');
        header('ETag: ' . $etag);
        header('X-Content-Type-Options: nosniff');
        if (($_SERVER['HTTP_IF_NONE_MATCH'] ?? '') === $etag) {
            http_response_code(304);
            return;
        }
        header('Content-Length: ' . filesize($file));
        readfile($file);
    }
}
