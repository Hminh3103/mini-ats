<?php

declare(strict_types=1);

namespace Core;

/**
 * Quản lý trạng thái đăng nhập trong Session.
 * Thông tin tài khoản được nạp lại từ DB mỗi request (qua resolver) để khóa tài khoản,
 * đổi mật khẩu hoặc tạm ngừng công ty có hiệu lực ngay, không chờ hết phiên.
 */
final class Auth
{
    /** @var callable(int): ?array */
    private static $resolver;
    private static ?array $user = null;
    private static bool $resolved = false;

    /** Trang mặc định sau đăng nhập theo vai trò. */
    public const HOME_BY_ROLE = [
        'candidate' => '/',
        'company' => '/company/dashboard',
        'hr' => '/hr/dashboard',
        'admin' => '/admin/dashboard',
    ];

    public static function setUserResolver(callable $resolver): void
    {
        self::$resolver = $resolver;
    }

    public static function login(array $user): void
    {
        Session::regenerate();
        Session::put('auth_user_id', (int) $user['id']);
        Session::put('auth_fingerprint', self::fingerprint($user['password_hash']));
        Session::put('auth_last_activity', time());
        self::$user = $user;
        self::$resolved = true;
    }

    public static function logout(): void
    {
        self::$user = null;
        self::$resolved = true;
        Session::invalidate();
    }

    /**
     * Ghi lại dấu vân tay mật khẩu sau khi chính người dùng đổi mật khẩu,
     * để phiên hiện tại vẫn hợp lệ còn các phiên khác bị đăng xuất.
     */
    public static function refreshFingerprint(string $passwordHash): void
    {
        Session::regenerate();
        Session::put('auth_fingerprint', self::fingerprint($passwordHash));
    }

    public static function user(): ?array
    {
        if (self::$resolved) {
            return self::$user;
        }
        self::$resolved = true;

        $id = Session::get('auth_user_id');
        if (!is_int($id) || self::$resolver === null) {
            return null;
        }

        $lifetime = (int) config('app.session.lifetime', 120) * 60;
        $last = (int) Session::get('auth_last_activity', 0);
        if ($lifetime > 0 && time() - $last > $lifetime) {
            self::expire('Phiên đăng nhập đã hết hạn, vui lòng đăng nhập lại.');

            return null;
        }

        $user = (self::$resolver)($id);
        $reason = self::invalidReason($user);
        if ($reason !== null) {
            self::expire($reason);

            return null;
        }

        Session::put('auth_last_activity', time());
        self::$user = $user;

        return $user;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function id(): ?int
    {
        $user = self::user();

        return $user ? (int) $user['id'] : null;
    }

    public static function role(): ?string
    {
        return self::user()['role'] ?? null;
    }

    public static function hasRole(string ...$roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function homePath(?string $role = null): string
    {
        return self::HOME_BY_ROLE[$role ?? self::role() ?? ''] ?? '/';
    }

    private static function invalidReason(?array $user): ?string
    {
        if ($user === null) {
            return 'Tài khoản không còn tồn tại.';
        }
        if (!hash_equals((string) Session::get('auth_fingerprint', ''), self::fingerprint($user['password_hash']))) {
            return 'Mật khẩu tài khoản đã thay đổi, vui lòng đăng nhập lại.';
        }
        if ($user['status'] !== 'active') {
            return 'Tài khoản của bạn đã bị khóa.';
        }
        if (in_array($user['role'], ['company', 'hr'], true) && ($user['company_status'] ?? null) !== 'active') {
            return 'Công ty của bạn hiện không hoạt động trên hệ thống.';
        }

        return null;
    }

    private static function expire(string $message): void
    {
        self::$user = null;
        Session::invalidate();
        Session::flash('warning', $message);
    }

    private static function fingerprint(string $passwordHash): string
    {
        // Không lưu hash mật khẩu vào Session, chỉ lưu dấu vân tay để phát hiện mật khẩu đã đổi.
        return hash('sha256', 'auth-session|' . $passwordHash);
    }
}
