<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;
use PDOException;

/**
 * Nghiệp vụ đăng ký tài khoản ứng viên.
 * Không phụ thuộc HTTP hay session.
 */
final class RegistrationService
{
    public const FULL_NAME_MAX_LENGTH = 150;
    public const PASSWORD_MIN_LENGTH = 8;
    // bcrypt chỉ dùng 72 byte đầu tiên; giới hạn để mật khẩu dài không bị cắt âm thầm.
    public const PASSWORD_MAX_BYTES = 72;

    public const EMAIL_TAKEN = 'Email này đã được đăng ký.';

    public function __construct(private readonly User $users = new User())
    {
    }

    /**
     * Kiểm tra và chuẩn hoá dữ liệu đăng ký (không cần DB).
     *
     * @param array<string, mixed> $input full_name, email, password, password_confirmation, terms
     * @return array{data: array{full_name: string, email: string, password: string}, errors: array<string, string>}
     */
    public static function validate(array $input): array
    {
        $fullName = self::text($input['full_name'] ?? null);
        $fullName = trim(preg_replace('/\s+/u', ' ', $fullName) ?? '');
        $email = mb_strtolower(trim(self::text($input['email'] ?? null)));
        $password = self::text($input['password'] ?? null);
        $confirmation = self::text($input['password_confirmation'] ?? null);
        $terms = ($input['terms'] ?? null) === '1';

        $errors = [];

        if ($fullName === '') {
            $errors['full_name'] = 'Vui lòng nhập họ và tên.';
        } elseif (mb_strlen($fullName) > self::FULL_NAME_MAX_LENGTH) {
            $errors['full_name'] = 'Họ và tên tối đa ' . self::FULL_NAME_MAX_LENGTH . ' ký tự.';
        }

        if ($email === '') {
            $errors['email'] = 'Vui lòng nhập email.';
        } elseif (mb_strlen($email) > AuthService::EMAIL_MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không hợp lệ.';
        }

        if ($password === '') {
            $errors['password'] = 'Vui lòng nhập mật khẩu.';
        } elseif (mb_strlen($password) < self::PASSWORD_MIN_LENGTH) {
            $errors['password'] = 'Mật khẩu phải có ít nhất ' . self::PASSWORD_MIN_LENGTH . ' ký tự.';
        } elseif (strlen($password) > self::PASSWORD_MAX_BYTES) {
            $errors['password'] = 'Mật khẩu quá dài (tối đa ' . self::PASSWORD_MAX_BYTES . ' ký tự không dấu).';
        } elseif (!preg_match('/\p{L}/u', $password) || !preg_match('/\d/', $password)) {
            $errors['password'] = 'Mật khẩu phải có cả chữ và số.';
        }

        if ($confirmation === '') {
            $errors['password_confirmation'] = 'Vui lòng nhập lại mật khẩu.';
        } elseif (!isset($errors['password']) && !hash_equals($password, $confirmation)) {
            $errors['password_confirmation'] = 'Mật khẩu xác nhận không khớp.';
        }

        if (!$terms) {
            $errors['terms'] = 'Bạn cần đồng ý với Điều khoản dịch vụ và Chính sách quyền riêng tư.';
        }

        return [
            'data'   => ['full_name' => $fullName, 'email' => $email, 'password' => $password],
            'errors' => $errors,
        ];
    }

    /**
     * Đăng ký tài khoản ứng viên.
     *
     * @param array<string, mixed> $input
     * @return array{user_id: ?int, errors: array<string, string>}
     */
    public function register(array $input): array
    {
        $validated = self::validate($input);
        if ($validated['errors'] !== []) {
            return ['user_id' => null, 'errors' => $validated['errors']];
        }

        ['full_name' => $fullName, 'email' => $email, 'password' => $password] = $validated['data'];

        if ($this->users->emailExists($email)) {
            return ['user_id' => null, 'errors' => ['email' => self::EMAIL_TAKEN]];
        }

        try {
            $id = $this->users->createCandidate($email, password_hash($password, PASSWORD_DEFAULT), $fullName);
        } catch (PDOException $e) {
            // Hai request đăng ký cùng email gần như đồng thời: UNIQUE chặn request sau.
            if ($e->getCode() === '23000') {
                return ['user_id' => null, 'errors' => ['email' => self::EMAIL_TAKEN]];
            }
            throw $e;
        }

        return ['user_id' => $id, 'errors' => []];
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? $value : '';
    }
}
