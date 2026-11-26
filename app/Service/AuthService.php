<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\User;

/**
 * Nghiệp vụ đăng nhập. Không phụ thuộc HTTP hay session:
 * Controller lưu kết quả vào session.
 */
final class AuthService
{
    public const EMAIL_MAX_LENGTH = 190;
    public const PASSWORD_MAX_LENGTH = 255;

    // Hash của chuỗi ngẫu nhiên, chỉ dùng để cân bằng thời gian khi email không tồn tại.
    private const DUMMY_HASH = '$2y$12$VoVlWAja7PRnqJiGk3r4qODKneaQtTKBDbOmJIg3ho4CTmnIQdiCm';

    public const INVALID_CREDENTIALS = 'Email hoặc mật khẩu không đúng.';
    public const ACCOUNT_LOCKED = 'Tài khoản đã bị khóa. Vui lòng liên hệ quản trị viên.';

    public function __construct(private readonly User $users = new User())
    {
    }

    /**
     * Kiểm tra định dạng dữ liệu đăng nhập (không cần DB).
     *
     * @return array{data: array{email: string, password: string}, errors: array<string, string>}
     */
    public static function validateCredentials(?string $email, ?string $password): array
    {
        $email = mb_strtolower(trim((string) $email));
        $password = (string) $password;
        $errors = [];

        if ($email === '') {
            $errors['email'] = 'Vui lòng nhập email.';
        } elseif (mb_strlen($email) > self::EMAIL_MAX_LENGTH || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Email không hợp lệ.';
        }

        if ($password === '') {
            $errors['password'] = 'Vui lòng nhập mật khẩu.';
        } elseif (strlen($password) > self::PASSWORD_MAX_LENGTH) {
            $errors['password'] = 'Mật khẩu quá dài.';
        }

        return ['data' => ['email' => $email, 'password' => $password], 'errors' => $errors];
    }

    /**
     * Xác thực email + mật khẩu.
     *
     * @return array{user: ?array{id: int, role: string, full_name: string, company_id: ?int},
     *               errors: array<string, string>}
     */
    public function attempt(?string $email, ?string $password): array
    {
        $validated = self::validateCredentials($email, $password);
        if ($validated['errors'] !== []) {
            return ['user' => null, 'errors' => $validated['errors']];
        }

        ['email' => $email, 'password' => $password] = $validated['data'];
        $user = $this->users->findByEmail($email);

        // Vẫn chạy password_verify khi không có user để thời gian phản hồi tương đương,
        // tránh lộ email nào đã đăng ký.
        $hash = $user['password_hash'] ?? self::DUMMY_HASH;
        $passwordOk = password_verify($password, $hash);

        if ($user === null || !$passwordOk) {
            return ['user' => null, 'errors' => ['form' => self::INVALID_CREDENTIALS]];
        }

        if ($user['status'] !== 'active') {
            return ['user' => null, 'errors' => ['form' => self::ACCOUNT_LOCKED]];
        }

        $id = (int) $user['id'];
        if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
            $this->users->updatePasswordHash($id, password_hash($password, PASSWORD_DEFAULT));
        }
        $this->users->touchLastLogin($id);

        return [
            'user' => [
                'id'         => $id,
                'role'       => (string) $user['role'],
                'full_name'  => (string) $user['full_name'],
                'company_id' => $user['company_id'] !== null ? (int) $user['company_id'] : null,
            ],
            'errors' => [],
        ];
    }
}
