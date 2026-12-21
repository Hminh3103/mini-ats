<?php

declare(strict_types=1);

namespace App\Model;

/** Quản lý công ty, tài khoản HR và tin tuyển dụng. */
final class Management extends Model
{
    public function company(int $id): ?array
    {
        return $this->fetch('SELECT * FROM companies WHERE id = ?', [$id]);
    }

    public function updateCompany(int $id, array $d): void
    {
        $this->execute(
            'UPDATE companies SET name = :name, email = :email, phone = :phone, website = :website, address = :address,
                    industry = :industry, company_size = :company_size, description = :description WHERE id = :id',
            $d + ['id' => $id],
        );
    }

    public function companies(?string $status): array
    {
        return $this->fetchAll(
            'SELECT c.*, u.email AS owner_email FROM companies c
             LEFT JOIN users u ON u.company_id = c.id AND u.role = \'company\''
            . ($status !== null ? ' WHERE c.status = ?' : '') . " ORDER BY c.status = 'pending' DESC, c.id DESC",
            $status !== null ? [$status] : [],
        );
    }

    public function setCompanyStatus(int $id, string $from, string $to, int $adminId): bool
    {
        $sql = $from === 'pending'
            ? 'UPDATE companies SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ? AND status = ?'
            : 'UPDATE companies SET status = ? WHERE id = ? AND status = ?';
        $params = $from === 'pending' ? [$to, $adminId, $id, $from] : [$to, $id, $from];

        return $this->execute($sql, $params) === 1;
    }

    public function hrList(int $companyId): array
    {
        return $this->fetchAll(
            "SELECT id, full_name, email, phone, status, last_login_at FROM users
             WHERE company_id = ? AND role = 'hr' ORDER BY id DESC",
            [$companyId],
        );
    }

    public function setHrStatus(int $id, int $companyId, string $status): bool
    {
        return $this->execute(
            "UPDATE users SET status = ? WHERE id = ? AND company_id = ? AND role = 'hr' AND status <> ?",
            [$status, $id, $companyId, $status],
        ) === 1;
    }

    public function jobs(int $companyId, ?string $status): array
    {
        return $this->fetchAll(
            'SELECT j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS total_applications
             FROM jobs j WHERE j.company_id = ?' . ($status !== null ? ' AND j.status = ?' : '') . ' ORDER BY j.id DESC',
            $status !== null ? [$companyId, $status] : [$companyId],
        );
    }

    public function job(int $id, int $companyId): ?array
    {
        return $this->fetch('SELECT * FROM jobs WHERE id = ? AND company_id = ?', [$id, $companyId]);
    }

    public function createJob(array $d): int
    {
        $columns = array_keys($d);

        return $this->insert(
            'INSERT INTO jobs (' . implode(',', $columns) . ') VALUES (:' . implode(',:', $columns) . ')',
            $d,
        );
    }

    /** Tên cột chỉ đến từ mảng cố định trong Service, không từ request. */
    public function updateJob(int $id, int $companyId, array $d): void
    {
        $set = implode(', ', array_map(static fn (string $c): string => "$c = :$c", array_keys($d)));
        $this->execute("UPDATE jobs SET $set WHERE id = :id AND company_id = :company", $d + ['id' => $id, 'company' => $companyId]);
    }

    public function publishJob(int $id): void
    {
        $this->execute("UPDATE jobs SET status = 'open', published_at = COALESCE(published_at, NOW()) WHERE id = ?", [$id]);
    }

    public function closeJob(int $id, int $companyId): bool
    {
        return $this->execute(
            "UPDATE jobs SET status = 'closed' WHERE id = ? AND company_id = ? AND status = 'open'",
            [$id, $companyId],
        ) === 1;
    }

    public function deleteDraft(int $id, int $companyId): bool
    {
        return $this->execute(
            "DELETE FROM jobs WHERE id = ? AND company_id = ? AND status = 'draft'
             AND NOT EXISTS (SELECT 1 FROM applications a WHERE a.job_id = jobs.id)",
            [$id, $companyId],
        ) === 1;
    }
}
