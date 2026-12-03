<?php
declare(strict_types=1);

namespace App\\Modules\\Legacy;

use App\\Core\\Controller;

final class VamCitySourcePreviewController extends Controller
{
    public function index(): void
    {
        $file = BASE_PATH . '/resources/views/legacy-vamcity/index.html';
        if (!is_file($file) || !is_readable($file)) {
            $this->notFound();
        }

        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');
        readfile($file);
    }
}
