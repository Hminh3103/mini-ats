<?php

declare(strict_types=1);

namespace Core;

final class Session
{
    public const FLASH_TYPES = ['success', 'error', 'warning', 'info'];

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // Khi chạy sau reverse proxy/load balancer, HTTPS kết thúc ở proxy rồi chuyển HTTP vào PHP, nên phải xem thêm X-Forwarded-Proto.
        $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
        session_name((string) config('app.session.name', 'mini_ats_session'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => base_url() === '' ? '/' : base_url() . '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();

        // Lỗi validate và dữ liệu cũ của form chỉ sống đúng một request sau redirect.
        foreach (['_errors', '_old_input'] as $key) {
            $_SESSION[$key . '_current'] = $_SESSION[$key . '_next'] ?? [];
            unset($_SESSION[$key . '_next']);
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function put(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function pull(string $key, mixed $default = null): mixed
    {
        $value = $_SESSION[$key] ?? $default;
        unset($_SESSION[$key]);

        return $value;
    }

    /** Đổi session id sau khi đăng nhập để chống Session Fixation. */
    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    /** Hủy toàn bộ phiên (đăng xuất) và mở phiên mới để còn chỗ chứa Flash Message. */
    public static function invalidate(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'],
                'secure' => $params['secure'],
                'httponly' => $params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
        session_start();
        session_regenerate_id(true);
    }

    // ---------------------------------------------------------------------
    // Flash Message: lưu tới khi được hiển thị một lần rồi tự xóa.
    // ---------------------------------------------------------------------

    public static function flash(string $type, string $message): void
    {
        if (!in_array($type, self::FLASH_TYPES, true)) {
            $type = 'info';
        }
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }

    /** @return list<array{type: string, message: string}> */
    public static function pullFlashes(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);

        return $messages;
    }

    /** Lưu lỗi validate và dữ liệu đã nhập (trừ mật khẩu) cho request kế tiếp. */
    public static function flashInput(array $errors, array $input): void
    {
        foreach (array_keys($input) as $key) {
            if (str_contains((string) $key, 'password') || $key === '_token') {
                unset($input[$key]);
            }
        }
        $_SESSION['_errors_next'] = $errors;
        $_SESSION['_old_input_next'] = $input;
    }
}
