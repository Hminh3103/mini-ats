<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\PasswordResetToken;
use App\Model\User;
use Core\Database;
use Core\Mailer;

final class PasswordResetService
{
    public function __construct(
        private readonly User $users = new User(),
        private readonly PasswordResetToken $tokens = new PasswordResetToken(),
        private readonly Mailer $mailer = new Mailer(),
    ) {
    }

    /** Token gửi qua email: 32 byte ngẫu nhiên dạng hex; DB chỉ lưu SHA-256 của nó. */
    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function isWellFormedToken(string $token): bool
    {
        return (bool) preg_match('/^[a-f0-9]{64}$/', $token);
    }

    /**
     * Tạo và gửi liên kết đặt lại mật khẩu.
     * Luôn kết thúc im lặng dù email không tồn tại để không tiết lộ tài khoản nào có trên hệ thống;
     * chỉ báo lỗi khi email sai định dạng.
     */
    public function requestReset(string $email): void
    {
        $email = AuthService::normalizeEmail($email);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new ValidationException(['email' => 'Vui lòng nhập email hợp lệ.']);
        }

        $user = $this->users->findByEmail($email);
        if ($user === null || $user['status'] !== 'active') {
            return;
        }

        // Chống spam: trong khoảng chờ thì không tạo thêm token / gửi thêm email.
        $since = $this->tokens->secondsSinceLastRequest((int) $user['id']);
        if ($since !== null && $since < (int) config('app.password_reset.throttle', 60)) {
            return;
        }

        $token = bin2hex(random_bytes(32));
        $ttl = (int) config('app.password_reset.ttl', 30);
        $expiresAt = (new \DateTimeImmutable("+{$ttl} minutes"))->format('Y-m-d H:i:s');

        Database::transaction(function () use ($user, $token, $expiresAt): void {
            // Mỗi lúc chỉ một liên kết còn hiệu lực: yêu cầu mới vô hiệu hóa liên kết cũ.
            $this->tokens->invalidateForUser((int) $user['id']);
            $this->tokens->create((int) $user['id'], self::hashToken($token), $expiresAt);
        });

        $link = absolute_url('/reset-password', ['token' => $token]);
        try {
            $this->mailer->send(
                $user['email'],
                'Đặt lại mật khẩu Mini ATS',
                "Xin chào {$user['full_name']},\n\n"
                . "Chúng tôi nhận được yêu cầu đặt lại mật khẩu cho tài khoản {$user['email']}.\n"
                . "Mở liên kết sau để tạo mật khẩu mới (hiệu lực trong {$ttl} phút, chỉ dùng một lần):\n\n"
                . "$link\n\n"
                . "Nếu bạn không yêu cầu, hãy bỏ qua email này; mật khẩu hiện tại vẫn được giữ nguyên.\n",
            );
        } catch (\RuntimeException $e) {
            // Không báo lỗi ra màn hình vì sẽ tiết lộ email này có tài khoản; ghi log để quản trị viên kiểm tra cấu hình SMTP.
            Mailer::logError('Gửi email đặt lại mật khẩu thất bại (user #' . $user['id'] . '): ' . $e->getMessage());
        }
    }

    /** Thông tin token còn hiệu lực (email chủ tài khoản) hoặc null nếu hết hạn/đã dùng/không tồn tại. */
    public function findValidToken(string $token): ?array
    {
        if (!self::isWellFormedToken($token)) {
            return null;
        }

        return $this->tokens->findValid(self::hashToken($token));
    }

    /** Đặt mật khẩu mới bằng token; token bị đánh dấu đã dùng nên không dùng lại được. */
    public function resetPassword(string $token, string $password, string $confirmation): void
    {
        if (!self::isWellFormedToken($token)) {
            throw new ServiceException('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
        }

        $errors = PasswordPolicy::validate($password, $confirmation);
        if ($errors) {
            throw new ValidationException($errors);
        }

        Database::transaction(function () use ($token, $password): void {
            $row = $this->tokens->lockValid(self::hashToken($token));
            if ($row === null) {
                throw new ServiceException('Liên kết đặt lại mật khẩu không hợp lệ hoặc đã hết hạn.');
            }
            $this->users->updatePassword((int) $row['user_id'], PasswordPolicy::hash($password));
            $this->tokens->invalidateForUser((int) $row['user_id']);
        });
    }
}
