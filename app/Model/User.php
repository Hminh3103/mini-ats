<?php

declare(strict_types=1);

namespace App\Model;

use Core\Database;

/**
 * Truy vấn bảng users.
 */
final class User
{
    /**
     * @return array{id: int, email: string, password_hash: string, full_name: string,
     *               role: string, company_id: ?int, status: string}|null
     */
    public function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, email, password_hash, full_name, role, company_id, status
             FROM users WHERE email = :email LIMIT 1'
        );
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        return $user === false ? null : $user;
    }

    public function emailExists(string $email): bool
    {
        $stmt = Database::connection()->prepare('SELECT 1 FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);

        return $stmt->fetchColumn() !== false;
    }

    /**
     * Tạo tài khoản ứng viên kèm hồ sơ ứng viên trong cùng một transaction.
     * Ném PDOException (SQLSTATE 23000) nếu email đã tồn tại.
     */
    public function createCandidate(string $email, string $passwordHash, string $fullName): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                "INSERT INTO users (email, password_hash, full_name, role, status)
                 VALUES (:email, :hash, :full_name, 'candidate', 'active')"
            );
            $stmt->execute([':email' => $email, ':hash' => $passwordHash, ':full_name' => $fullName]);
            $id = (int) $pdo->lastInsertId();

            $pdo->prepare('INSERT INTO candidate_profiles (user_id) VALUES (:id)')->execute([':id' => $id]);

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $id;
    }

    public function updatePasswordHash(int $id, string $hash): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute([':hash' => $hash, ':id' => $id]);
    }

    public function touchLastLogin(int $id): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}
