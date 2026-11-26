<?php

declare(strict_types=1);

namespace Core;

/**
 * Token chống giả mạo yêu cầu (CSRF), lưu theo phiên.
 */
final class Csrf
{
    public const FIELD = '_csrf';
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        $token = Session::get(self::SESSION_KEY);
        if (!is_string($token) || $token === '') {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    public static function validate(?string $token): bool
    {
        $expected = Session::get(self::SESSION_KEY);

        return is_string($expected) && $expected !== ''
            && is_string($token) && hash_equals($expected, $token);
    }

    /**
     * Tạo token mới (gọi sau khi đăng nhập/đăng xuất).
     */
    public static function rotate(): void
    {
        Session::forget(self::SESSION_KEY);
    }
}
