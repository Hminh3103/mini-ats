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

    public function updateContact(int $id, string $fullName, ?string $phone): void
    {
        $this->execute('UPDATE users SET full_name = ?, phone = ? WHERE id = ?', [$fullName, $phone, $id]);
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

    public function listHrOfCompany(int $companyId): array
    {
        return $this->fetchAll(
            "SELECT id, full_name, email, phone, status, last_login_at FROM users
             WHERE company_id = ? AND role = 'hr' ORDER BY id DESC",
            [$companyId],
        );
    }

    /** Số tài khoản theo vai trò, đủ 4 vai trò kể cả khi bằng 0. */
    public function countByRole(): array
    {
        $counts = ['candidate' => 0, 'hr' => 0, 'company' => 0, 'admin' => 0];
        foreach ($this->fetchAll('SELECT role, COUNT(*) AS total FROM users GROUP BY role') as $row) {
            $counts[$row['role']] = (int) $row['total'];
        }

        return $counts;
    }

    public function countCreatedSince(int $days): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM users WHERE created_at >= NOW() - INTERVAL ? DAY', [$days]);
    }

    public function searchForAdmin(string $q, string $role, string $status, int $limit, int $offset): array
    {
        $where = ' WHERE 1 = 1';
        $params = [];
        if ($q !== '') {
            $where .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            array_push($params, $like, $like);
        }
        if ($role !== '') {
            $where .= ' AND u.role = ?';
            $params[] = $role;
        }
        if ($status !== '') {
            $where .= ' AND u.status = ?';
            $params[] = $status;
        }
        $from = ' FROM users u LEFT JOIN companies c ON c.id = u.company_id';
        $total = (int) $this->fetchValue('SELECT COUNT(*)' . $from . $where, $params);
        // $limit, $offset là số nguyên do Service tính nên ghép thẳng được.
        $items = $this->fetchAll(
            'SELECT u.id, u.full_name, u.email, u.role, u.status, u.created_at, c.name AS company_name'
            . $from . $where . " ORDER BY u.id DESC LIMIT $limit OFFSET $offset",
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    /** Admin không khóa được tài khoản Admin khác (kể cả chính mình) để hệ thống luôn còn người quản trị. */
    public function setStatusByAdmin(int $id, string $status): bool
    {
        return $this->execute(
            "UPDATE users SET status = ? WHERE id = ? AND role <> 'admin' AND status <> ?",
            [$status, $id, $status],
        ) === 1;
    }

    public function setHrStatus(int $id, int $companyId, string $status): bool
    {
        return $this->execute(
            "UPDATE users SET status = ? WHERE id = ? AND company_id = ? AND role = 'hr' AND status <> ?",
            [$status, $id, $companyId, $status],
        ) === 1;
    }
}
