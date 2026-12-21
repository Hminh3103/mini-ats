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

    /** Trang công ty công khai chỉ hiển thị công ty đã được Admin duyệt và chưa bị tạm khóa. */
    public function findActive(int $id): ?array
    {
        return $this->fetch(
            "SELECT id, name, email, phone, website, address, industry, company_size, description, logo_path
             FROM companies WHERE id = ? AND status = 'active'",
            [$id],
        );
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

    /** Danh sách công ty cho Admin duyệt; công ty chờ duyệt xếp lên đầu. */
    public function listForAdmin(?string $status): array
    {
        return $this->fetchAll(
            'SELECT c.*, u.email AS owner_email FROM companies c
             LEFT JOIN users u ON u.company_id = c.id AND u.role = \'company\''
            . ($status !== null ? ' WHERE c.status = ?' : '') . " ORDER BY c.status = 'pending' DESC, c.id DESC",
            $status !== null ? [$status] : [],
        );
    }

    public function countByStatus(string $status): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM companies WHERE status = ?', [$status]);
    }

    public function countAll(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM companies');
    }

    /** Công ty chờ duyệt cũ nhất lên trước để Admin xử lý theo thứ tự đăng ký. */
    public function oldestPending(int $limit): array
    {
        return $this->fetchAll(
            "SELECT id, name, created_at FROM companies WHERE status = 'pending' ORDER BY created_at, id LIMIT $limit",
        );
    }

    /** Chỉ đổi khi trạng thái hiện tại đúng là $from, tránh hai Admin thao tác chồng nhau. */
    public function changeStatus(int $id, string $from, string $to, int $adminId): bool
    {
        $sql = $from === 'pending'
            ? 'UPDATE companies SET status = ?, approved_by = ?, approved_at = NOW() WHERE id = ? AND status = ?'
            : 'UPDATE companies SET status = ? WHERE id = ? AND status = ?';
        $params = $from === 'pending' ? [$to, $adminId, $id, $from] : [$to, $id, $from];

        return $this->execute($sql, $params) === 1;
    }
}
