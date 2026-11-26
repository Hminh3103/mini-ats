<?php

declare(strict_types=1);

namespace App\Model;

use Core\Database;

/**
 * Truy vấn bảng jobs. Chỉ chứa SQL, không chứa quy tắc nghiệp vụ.
 */
final class Job
{
    /**
     * Điều kiện tin đang hiển thị công khai: tin mở, còn hạn, công ty đang hoạt động.
     */
    private const PUBLIC_CONDITION = "j.status = 'open'
        AND (j.deadline IS NULL OR j.deadline >= CURDATE())
        AND c.status = 'active'";

    /**
     * Danh sách tin công khai theo bộ lọc, mới nhất trước.
     *
     * @param array{category_id: ?int, location: ?string, keyword: ?string} $filters
     * @return list<array<string, mixed>>
     */
    public function searchPublic(array $filters, int $limit, int $offset): array
    {
        [$where, $params] = $this->buildWhere($filters);

        $sql = "SELECT j.id, j.title, j.location, j.salary_min, j.salary_max, j.deadline,
                       c.id AS company_id, c.name AS company_name, c.logo_path AS company_logo
                FROM jobs j
                INNER JOIN companies c ON c.id = j.company_id
                WHERE {$where}
                ORDER BY COALESCE(j.published_at, j.created_at) DESC, j.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = Database::connection()->prepare($sql);
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value);
        }
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Đếm tổng số tin công khai theo bộ lọc (phục vụ phân trang).
     *
     * @param array{category_id: ?int, location: ?string, keyword: ?string} $filters
     */
    public function countPublic(array $filters): int
    {
        [$where, $params] = $this->buildWhere($filters);

        $stmt = Database::connection()->prepare(
            "SELECT COUNT(*) FROM jobs j
             INNER JOIN companies c ON c.id = j.company_id
             WHERE {$where}"
        );
        $stmt->execute($params);

        return (int) $stmt->fetchColumn();
    }

    /**
     * Các địa điểm đang có tin công khai, dùng cho dropdown bộ lọc.
     *
     * @return list<string>
     */
    public function publicLocations(): array
    {
        $stmt = Database::connection()->query(
            "SELECT DISTINCT j.location FROM jobs j
             INNER JOIN companies c ON c.id = j.company_id
             WHERE " . self::PUBLIC_CONDITION . "
               AND j.location IS NOT NULL AND j.location <> ''
             ORDER BY j.location"
        );

        return array_map('strval', $stmt->fetchAll(\PDO::FETCH_COLUMN));
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function buildWhere(array $filters): array
    {
        $conditions = [self::PUBLIC_CONDITION];
        $params = [];

        if (!empty($filters['category_id'])) {
            $conditions[] = 'j.category_id = :category_id';
            $params[':category_id'] = $filters['category_id'];
        }

        if (!empty($filters['location'])) {
            $conditions[] = 'j.location = :location';
            $params[':location'] = $filters['location'];
        }

        if (!empty($filters['keyword'])) {
            $like = '%' . addcslashes($filters['keyword'], '\\%_') . '%';
            $conditions[] = '(j.title LIKE :kw_title OR c.name LIKE :kw_company)';
            $params[':kw_title'] = $like;
            $params[':kw_company'] = $like;
        }

        return [implode(' AND ', $conditions), $params];
    }
}
