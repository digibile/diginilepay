<?php
declare(strict_types=1);

/**
 * Router for PHP's built-in development server.
 *
 * Unlike Apache, the PHP development server does not read .htaccess.
 * Existing files (CSS, JS, images, uploads) are served directly; all
 * application routes are forwarded to the front controller.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$path = is_string($path) && $path !== '' ? $path : '/';
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__ . '/index.php';
