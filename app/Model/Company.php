<?php

declare(strict_types=1);

namespace App\Model;

final class Company extends Model
{
    /** Công ty mới đăng ký ở trạng thái chờ Admin xác minh. */
    public function create(array $data): int
    {
        return $this->insert(
            "INSERT INTO companies (name, email, phone, address, industry, status)
             VALUES (:name, :email, :phone, :address, :industry, 'pending')",
            [
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'] ?? null,
                'address' => $data['address'] ?? null,
                'industry' => $data['industry'] ?? null,
            ],
        );
    }

    public function find(int $id): ?array
    {
        return $this->fetch('SELECT * FROM companies WHERE id = ?', [$id]);
    }

    /** Khóa dòng công ty khi đổi logo để hai lần lưu đồng thời không làm mất tệp logo cũ. */
    public function lock(int $id): ?array
    {
        return $this->fetch('SELECT id, logo_path FROM companies WHERE id = ? FOR UPDATE', [$id]);
    }

    /** Cập nhật thông tin hồ sơ; trạng thái xác minh do Admin quản lý nên không nằm trong danh sách cột. */
    public function updateProfile(int $id, array $data): void
    {
        $this->execute(
            'UPDATE companies SET name = :name, email = :email, phone = :phone, website = :website, address = :address,
                    industry = :industry, company_size = :company_size, description = :description
             WHERE id = :id',
            [
                'id' => $id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'website' => $data['website'],
                'address' => $data['address'],
                'industry' => $data['industry'],
                'company_size' => $data['company_size'],
                'description' => $data['description'],
            ],
        );
    }

    public function updateLogo(int $id, ?string $logoPath): void
    {
        $this->execute('UPDATE companies SET logo_path = ? WHERE id = ?', [$logoPath, $id]);
    }

    public function logoPath(int $id): ?string
    {
        $path = $this->fetchValue('SELECT logo_path FROM companies WHERE id = ?', [$id]);

        return $path === null || $path === '' ? null : (string) $path;
    }
}
