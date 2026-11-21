<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));

$autoload = APP_ROOT . '/vendor/autoload.php';
if (is_file($autoload)) {
    require $autoload;
} else {
    spl_autoload_register(static function (string $class): void {
        foreach (['App\\' => '/app/', 'Core\\' => '/core/'] as $prefix => $directory) {
            if (str_starts_with($class, $prefix)) {
                $file = APP_ROOT . $directory . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($file)) {
                    require $file;
                }
                return;
            }
        }
    });
}

$envFile = APP_ROOT . '/.env';
if (is_file($envFile)) {
    foreach (parse_ini_file($envFile, false, INI_SCANNER_RAW) ?: [] as $key => $value) {
        if (getenv($key) === false) {
            putenv($key . '=' . $value);
        }
    }
}

$appConfig = require APP_ROOT . '/config/app.php';
date_default_timezone_set($appConfig['timezone']);
ini_set('display_errors', $appConfig['debug'] ? '1' : '0');

function e(string|int|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function app_path(string $path): string
{
    $script = $_SERVER['SCRIPT_NAME'] ?? '';
    $base = str_ends_with($script, '/index.php') ? substr($script, 0, -strlen('/index.php')) : '';

    return $base . $path;
}
