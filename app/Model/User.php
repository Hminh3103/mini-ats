<?php

declare(strict_types=1);

namespace App\Model;

final class User extends Model
{
    public function findByEmail(string $email): ?array
    {
        return $this->fetch(
            'SELECT u.*, c.status AS company_status, c.name AS company_name
             FROM users u LEFT JOIN companies c ON c.id = u.company_id
             WHERE u.email = ?',
            [$email],
        );
    }

    /** Thông tin cần cho phiên đăng nhập, gồm cả trạng thái công ty của tài khoản company/hr. */
    public function findForSession(int $id): ?array
    {
        return $this->fetch(
            'SELECT u.id, u.email, u.password_hash, u.full_name, u.role, u.company_id, u.status,
                    c.status AS company_status, c.name AS company_name
             FROM users u LEFT JOIN companies c ON c.id = u.company_id
             WHERE u.id = ?',
            [$id],
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public function emailExists(string $email): bool
    {
        return $this->fetchValue('SELECT 1 FROM users WHERE email = ?', [$email]) !== null;
    }

    public function create(array $data): int
    {
        return $this->insert(
            'INSERT INTO users (email, password_hash, full_name, phone, role, company_id, status)
             VALUES (:email, :password_hash, :full_name, :phone, :role, :company_id, :status)',
            [
                'email' => $data['email'],
                'password_hash' => $data['password_hash'],
                'full_name' => $data['full_name'],
                'phone' => $data['phone'] ?? null,
                'role' => $data['role'],
                'company_id' => $data['company_id'] ?? null,
                'status' => $data['status'] ?? 'active',
            ],
        );
    }

    public function updatePassword(int $id, string $passwordHash): void
    {
        $this->execute('UPDATE users SET password_hash = ? WHERE id = ?', [$passwordHash, $id]);
    }

    public function touchLastLogin(int $id): void
    {
        $this->execute('UPDATE users SET last_login_at = NOW() WHERE id = ?', [$id]);
    }

    /** Tài khoản công ty và HR đang hoạt động của một công ty (người nhận thông báo tuyển dụng). */
    public function recruiterIdsOfCompany(int $companyId): array
    {
        return array_map('intval', array_column($this->fetchAll(
            "SELECT id FROM users WHERE company_id = ? AND role IN ('company', 'hr') AND status = 'active'",
            [$companyId],
        ), 'id'));
    }
}
