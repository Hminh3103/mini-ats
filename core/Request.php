<?php

declare(strict_types=1);

namespace Core;

/**
 * Bao bọc dữ liệu HTTP của request hiện tại.
 */
final class Request
{
    public function method(): string
    {
        return strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    /**
     * Đường dẫn đã bỏ thư mục gốc của ứng dụng, luôn bắt đầu bằng '/'.
     */
    public function path(): string
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = is_string($path) ? rawurldecode($path) : '/';

        $base = self::basePath();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        if (str_starts_with($path, '/index.php')) {
            $path = substr($path, strlen('/index.php'));
        }

        $path = '/' . trim($path, '/');

        return $path;
    }

    /**
     * Lấy tham số query string; trả về $default nếu không có hoặc không phải chuỗi.
     */
    public function query(string $key, ?string $default = null): ?string
    {
        $value = $_GET[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }

    /**
     * Lấy giá trị từ form POST.
     */
    public function input(string $key, ?string $default = null): ?string
    {
        $value = $_POST[$key] ?? $default;

        return is_string($value) ? $value : $default;
    }

    /**
     * Thư mục chứa index.php tính từ gốc web, ví dụ '' hoặc '/BE1/mini-ats/public'.
     */
    public static function basePath(): string
    {
        // Trên Windows dirname('/index.php') trả về '\', nên chuẩn hoá sau khi gọi dirname.
        $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'));
        $dir = rtrim($dir, '/');

        return $dir === '.' ? '' : $dir;
    }
}
