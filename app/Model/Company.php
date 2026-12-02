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
}
