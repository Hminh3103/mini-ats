<?php

declare(strict_types=1);

namespace App\Model;

final class PasswordResetToken extends Model
{
    public function create(int $userId, string $tokenHash, string $expiresAt): void
    {
        $this->execute(
            'INSERT INTO password_reset_tokens (user_id, token_hash, expires_at) VALUES (?, ?, ?)',
            [$userId, $tokenHash, $expiresAt],
        );
    }

    /** Token còn hạn, chưa dùng và thuộc tài khoản đang hoạt động. */
    public function findValid(string $tokenHash): ?array
    {
        return $this->fetch(
            "SELECT t.id, t.user_id, t.expires_at, u.email, u.full_name
             FROM password_reset_tokens t JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > NOW() AND u.status = 'active'",
            [$tokenHash],
        );
    }

    /** Khóa dòng token khi đặt lại mật khẩu để hai request đồng thời không dùng cùng một token. */
    public function lockValid(string $tokenHash): ?array
    {
        return $this->fetch(
            "SELECT t.id, t.user_id FROM password_reset_tokens t JOIN users u ON u.id = t.user_id
             WHERE t.token_hash = ? AND t.used_at IS NULL AND t.expires_at > NOW() AND u.status = 'active'
             FOR UPDATE",
            [$tokenHash],
        );
    }

    /** Vô hiệu hóa mọi token chưa dùng của tài khoản (khi tạo token mới hoặc đã đổi mật khẩu). */
    public function invalidateForUser(int $userId): void
    {
        $this->execute(
            'UPDATE password_reset_tokens SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL',
            [$userId],
        );
    }

    public function secondsSinceLastRequest(int $userId): ?int
    {
        $value = $this->fetchValue(
            'SELECT TIMESTAMPDIFF(SECOND, MAX(created_at), NOW()) FROM password_reset_tokens WHERE user_id = ?',
            [$userId],
        );

        return $value === null ? null : (int) $value;
    }
}
