<?php

declare(strict_types=1);

/*
 * Khởi động ứng dụng: autoload, nạp .env, đặt múi giờ và khai báo helper dùng chung.
 * Hoạt động cả khi có hoặc không có Composer.
 */

define('BASE_PATH', dirname(__DIR__));

$composerAutoload = BASE_PATH . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require $composerAutoload;
} else {
    spl_autoload_register(static function (string $class): void {
        $prefixes = [
            'App\\'  => BASE_PATH . '/app/',
            'Core\\' => BASE_PATH . '/core/',
        ];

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

/**
 * Nạp các biến trong file .env (không ghi đè biến môi trường đã có sẵn).
 */
(static function (string $file): void {
    if (!is_file($file)) {
        return;
    }

    foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
            continue;
        }

        [$key, $value] = array_map('trim', explode('=', $line, 2));
        if (strlen($value) >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[-1] === $value[0]) {
            $value = substr($value, 1, -1);
        }

        if (getenv($key) === false) {
            putenv("{$key}={$value}");
            $_ENV[$key] = $value;
        }
    }
})(BASE_PATH . '/.env');

/**
 * Đọc biến môi trường, chuyển 'true'/'false'/'null' thành kiểu tương ứng.
 */
function env(string $key, mixed $default = null): mixed
{
    $value = $_ENV[$key] ?? getenv($key);
    if ($value === false) {
        return $default;
    }

    return match (strtolower((string) $value)) {
        'true'  => true,
        'false' => false,
        'null'  => null,
        default => $value,
    };
}

/**
 * Đọc cấu hình dạng "file.key", ví dụ config('app.name').
 */
function config(string $key, mixed $default = null): mixed
{
    static $cache = [];

    [$file, $item] = array_pad(explode('.', $key, 2), 2, null);
    if (!array_key_exists($file, $cache)) {
        $path = BASE_PATH . "/config/{$file}.php";
        $cache[$file] = is_file($path) ? require $path : [];
    }

    if ($item === null) {
        return $cache[$file];
    }

    return $cache[$file][$item] ?? $default;
}

/**
 * Escape giá trị động khi in ra HTML (nội dung và thuộc tính).
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Tạo URL theo thư mục chứa index.php, chạy được cả với `php -S -t public`
 * lẫn alias XAMPP như /BE1/mini-ats/public.
 */
function url(string $path = '/', array $query = []): string
{
    $url = \Core\Request::basePath() . '/' . ltrim($path, '/');
    if ($query !== []) {
        $url .= '?' . http_build_query($query);
    }

    return $url;
}

/**
 * URL tới file tĩnh trong public/.
 */
function asset(string $path): string
{
    return url($path);
}

date_default_timezone_set((string) config('app.timezone', 'Asia/Ho_Chi_Minh'));

if (config('app.debug')) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}

/**
 * Thẻ input ẩn chứa CSRF token, dùng trong mọi form POST.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="' . \Core\Csrf::FIELD . '" value="' . e(\Core\Csrf::token()) . '">';
}

/**
 * Thông tin người dùng đang đăng nhập (lưu trong session), hoặc null.
 *
 * @return array{id: int, role: string, full_name: string}|null
 */
function current_user(): ?array
{
    $user = \Core\Session::get('auth_user');

    return is_array($user) ? $user : null;
}
