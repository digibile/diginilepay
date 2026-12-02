<?php
declare(strict_types=1);

// ریشه‌ی پروژه: حالت عادی = پوشه‌ی بالاتر از public؛ حالت «public_html جدا» = پوشه‌ی dbp کنار public_html
define('BASE_PATH', is_file(dirname(__DIR__) . '/app/bootstrap.php') ? dirname(__DIR__) : dirname(__DIR__) . '/dbp');
require BASE_PATH . '/app/bootstrap.php';

\App\Core\App::run();
