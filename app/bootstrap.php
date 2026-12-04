<?php
declare(strict_types=1);

defined('BASE_PATH') || define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (str_starts_with($class, 'App\\')) {
        $file = BASE_PATH . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
        if (is_file($file)) {
            require $file;
        }
    }
});

require BASE_PATH . '/app/Core/helpers.php';

// Load the project-root environment first. In the Codespaces/source layout,
// keep compatibility with the existing local source/.env when the root file
// has not been created. Never commit either environment file.
$rootEnv = BASE_PATH . '/.env';
$sourceEnv = BASE_PATH . '/source/.env';

if (is_file($rootEnv)) {
    \App\Core\Env::load($rootEnv);
} elseif (is_file($sourceEnv)) {
    \App\Core\Env::load($sourceEnv);
}
date_default_timezone_set(\App\Core\Env::get('APP_TIMEZONE', 'Asia/Tehran'));
mb_internal_encoding('UTF-8');
