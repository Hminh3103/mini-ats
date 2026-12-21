<?php

declare(strict_types=1);

namespace App\Model;

final class Job extends Model
{
    public const LEVELS = [
        'intern' => 'Thực tập sinh',
        'fresher' => 'Fresher',
        'junior' => 'Junior',
        'middle' => 'Middle',
        'senior' => 'Senior',
        'lead' => 'Trưởng nhóm',
        'manager' => 'Quản lý',
    ];

    public const EMPLOYMENT_TYPES = [
        'full_time' => 'Toàn thời gian',
        'part_time' => 'Bán thời gian',
        'internship' => 'Thực tập',
        'contract' => 'Hợp đồng',
        'freelance' => 'Tự do',
    ];

    /**
     * Tin ứng viên được thấy: đang tuyển, chưa quá hạn nộp và công ty đang hoạt động.
     * "Hết hạn" không lưu thành trạng thái mà tính từ deadline (xem docs/database-design.md).
     */
    private const VISIBLE = "j.status = 'open' AND (j.deadline IS NULL OR j.deadline >= CURDATE()) AND c.status = 'active'";

    private const LIST_COLUMNS = 'j.id, j.title, j.location, j.level, j.employment_type, j.salary_min, j.salary_max,
        j.deadline, j.published_at, j.status, c.id AS company_id, c.name AS company_name, c.status AS company_status, c.logo_path AS company_logo,
        cat.name AS category_name';

    /**
     * Tìm tin đang hiển thị theo bộ lọc đã chuẩn hóa.
     *
     * @param array{q?: string, category?: int, location?: string, level?: string, type?: string} $filters
     * @return array{items: list<array>, total: int}
     */
    public function searchVisible(array $filters, int $limit, int $offset): array
    {
        $where = [self::VISIBLE];
        $params = [];

        if (!empty($filters['q'])) {
            // Tìm theo tên vị trí, phòng ban hoặc tên công ty; escape ký tự đặc biệt của LIKE.
            $like = '%' . addcslashes($filters['q'], '%_\\') . '%';
            $where[] = '(j.title LIKE :q1 OR j.department LIKE :q2 OR c.name LIKE :q3)';
            $params += ['q1' => $like, 'q2' => $like, 'q3' => $like];
        }
        if (!empty($filters['category'])) {
            $where[] = 'j.category_id = :category';
            $params['category'] = $filters['category'];
        }
        if (!empty($filters['location'])) {
            $where[] = 'j.location = :location';
            $params['location'] = $filters['location'];
        }
        if (!empty($filters['level'])) {
            $where[] = 'j.level = :level';
            $params['level'] = $filters['level'];
        }
        if (!empty($filters['type'])) {
            $where[] = 'j.employment_type = :type';
            $params['type'] = $filters['type'];
        }

        $from = 'FROM jobs j JOIN companies c ON c.id = j.company_id
                 LEFT JOIN job_categories cat ON cat.id = j.category_id
                 WHERE ' . implode(' AND ', $where);

        $total = (int) $this->fetchValue("SELECT COUNT(*) $from", $params);

        $stmt = $this->db()->prepare(
            'SELECT ' . self::LIST_COLUMNS . " $from
             ORDER BY COALESCE(j.published_at, j.created_at) DESC, j.id DESC
             LIMIT :limit OFFSET :offset",
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return ['items' => $stmt->fetchAll(), 'total' => $total];
    }

    /** Chi tiết tin kèm công ty; chỉ trả về tin đang hiển thị công khai. */
    public function findVisible(int $id): ?array
    {
        return $this->fetch(
            'SELECT j.*, c.name AS company_name, c.description AS company_description, c.address AS company_address,
                    c.company_size, c.website AS company_website, c.logo_path AS company_logo, cat.name AS category_name
             FROM jobs j JOIN companies c ON c.id = j.company_id
             LEFT JOIN job_categories cat ON cat.id = j.category_id
             WHERE j.id = ? AND ' . self::VISIBLE,
            [$id],
        );
    }

    /** Khóa dòng tin khi nộp hồ sơ để kiểm tra trạng thái và hạn nộp trong cùng transaction. */
    public function lockVisible(int $id): ?array
    {
        return $this->fetch(
            'SELECT j.id, j.title, j.company_id FROM jobs j JOIN companies c ON c.id = j.company_id
             WHERE j.id = ? AND ' . self::VISIBLE . ' FOR UPDATE',
            [$id],
        );
    }

    public function exists(int $id): bool
    {
        return $this->fetchValue('SELECT 1 FROM jobs WHERE id = ?', [$id]) !== null;
    }

    public function incrementViews(int $id): void
    {
        $this->execute('UPDATE jobs SET view_count = view_count + 1 WHERE id = ?', [$id]);
    }

    /** Địa điểm của các tin đang hiển thị, dùng làm lựa chọn cho bộ lọc. */
    public function visibleLocations(): array
    {
        return array_column($this->fetchAll(
            'SELECT DISTINCT j.location FROM jobs j JOIN companies c ON c.id = j.company_id
             WHERE j.location IS NOT NULL AND j.location <> \'\' AND ' . self::VISIBLE . ' ORDER BY j.location',
        ), 'location');
    }

    public function similarVisible(array $job, int $limit = 3): array
    {
        $stmt = $this->db()->prepare(
            'SELECT ' . self::LIST_COLUMNS . '
             FROM jobs j JOIN companies c ON c.id = j.company_id
             LEFT JOIN job_categories cat ON cat.id = j.category_id
             WHERE j.id <> :id AND ' . self::VISIBLE . ' AND (j.category_id <=> :category OR j.company_id = :company)
             ORDER BY (j.category_id <=> :category2) DESC, j.published_at DESC LIMIT :limit',
        );
        $stmt->bindValue('id', (int) $job['id'], \PDO::PARAM_INT);
        $stmt->bindValue('category', $job['category_id'] === null ? null : (int) $job['category_id'],
            $job['category_id'] === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue('category2', $job['category_id'] === null ? null : (int) $job['category_id'],
            $job['category_id'] === null ? \PDO::PARAM_NULL : \PDO::PARAM_INT);
        $stmt->bindValue('company', (int) $job['company_id'], \PDO::PARAM_INT);
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** Tin còn nhận hồ sơ hay không, tính từ một dòng đã lấy kèm trạng thái công ty. */
    public static function isAcceptingApplications(array $job, ?string $today = null): bool
    {
        $today ??= date('Y-m-d');

        return $job['status'] === 'open'
            && ($job['company_status'] ?? 'active') === 'active'
            && ($job['deadline'] === null || $job['deadline'] >= $today);
    }
}
