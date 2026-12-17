<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

// Ưu tiên autoload của Composer; nếu chưa chạy composer install thì tự nạp class theo PSR-4.
if (is_file(BASE_PATH . '/vendor/autoload.php')) {
    require BASE_PATH . '/vendor/autoload.php';
} else {
    spl_autoload_register(static function (string $class): void {
        $prefixes = ['App\\' => BASE_PATH . '/app/', 'Core\\' => BASE_PATH . '/core/'];
        foreach ($prefixes as $prefix => $dir) {
            if (str_starts_with($class, $prefix)) {
                $file = $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
                if (is_file($file)) {
                    require $file;
                }
                return;
            }
        }
    });
}

require BASE_PATH . '/core/helpers.php';

Core\Env::load(BASE_PATH . '/.env');

date_default_timezone_set((string) config('app.timezone', 'Asia/Ho_Chi_Minh'));

if (config('app.debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
