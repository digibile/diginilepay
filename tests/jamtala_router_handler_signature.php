<?php
declare(strict_types=1);

// Regression guard: Router dispatch always supplies route parameters as an array.
require dirname(__DIR__) . '/app/bootstrap.php';

$checks = [
    [\App\Modules\Site\SlideController::class, 'delete'],
    [\App\Modules\Site\ChecklistController::class, 'delete'],
];

foreach ($checks as [$class, $method]) {
    if (!class_exists($class) || !method_exists($class, $method)) {
        throw new RuntimeException("Missing route handler: {$class}::{$method}");
    }

    $reflection = new ReflectionMethod($class, $method);
    $parameters = $reflection->getParameters();
    $type = $parameters[0]->getType() ?? null;

    if (count($parameters) !== 1 || $type === null || (string) $type !== 'array') {
        throw new RuntimeException("{$class}::{$method} must accept the Router parameter array.");
    }

    echo "PASS: {$class}::{$method} accepts Router parameters.\n";
}
