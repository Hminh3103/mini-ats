<?php

declare(strict_types=1);

namespace App\Service;

/** Quy tắc mật khẩu dùng chung cho đăng ký, đổi mật khẩu và đặt lại mật khẩu. */
final class PasswordPolicy
{
    public const MIN_LENGTH = 8;
    // password_hash() mặc định dùng bcrypt, chỉ tính 72 byte đầu nên giới hạn để tránh hiểu nhầm.
    public const MAX_BYTES = 72;

    /**
     * Kiểm tra mật khẩu mới và ô xác nhận.
     *
     * @return array<string, string> lỗi theo trường 'password' / 'password_confirmation'
     */
    public static function validate(string $password, string $confirmation): array
    {
        $errors = [];
        if ($password === '') {
            $errors['password'] = 'Vui lòng nhập mật khẩu.';
        } elseif (mb_strlen($password) < self::MIN_LENGTH) {
            $errors['password'] = 'Mật khẩu phải có ít nhất ' . self::MIN_LENGTH . ' ký tự.';
        } elseif (strlen($password) > self::MAX_BYTES) {
            $errors['password'] = 'Mật khẩu quá dài (tối đa ' . self::MAX_BYTES . ' byte).';
        } elseif (!preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Mật khẩu phải gồm cả chữ và số.';
        }

        if (!isset($errors['password']) && !hash_equals($password, $confirmation)) {
            $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp.';
        }

        return $errors;
    }

    public static function hash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }
}
