<?php

declare(strict_types=1);

namespace Core;

/**
 * Mã dùng một lần cho mỗi lần mở form, để gửi lặp cùng một form không tạo thêm bản ghi.
 * CSRF token dùng chung cho cả phiên nên không phân biệt được request lặp.
 *
 * Hai request đồng thời vẫn an toàn vì PHP khóa file session tới khi request trước kết thúc.
 * Nếu đổi nơi lưu session hoặc gọi session_write_close() sớm thì phải bảo đảm lại điều này.
 */
final class FormOnce
{
    private const SESSION_KEY = '_used_form_tokens';

    /** Giới hạn số mã được nhớ để session không phình to. */
    private const MAX_REMEMBERED = 50;

    public static function token(): string
    {
        return bin2hex(random_bytes(16));
    }

    public static function isValid(string $token): bool
    {
        return preg_match('/^[0-9a-f]{32}$/D', $token) === 1;
    }

    public static function isUsed(string $token): bool
    {
        return in_array($token, Session::get(self::SESSION_KEY, []), true);
    }

    /** Chỉ gọi sau khi đã lưu thành công, để lỗi nhập liệu không làm mất lượt gửi. */
    public static function markUsed(string $token): void
    {
        $used = Session::get(self::SESSION_KEY, []);
        $used[] = $token;
        Session::put(self::SESSION_KEY, array_slice($used, -self::MAX_REMEMBERED));
    }
}
