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

    /** Phạm vi giám sát của Admin: tin đã đăng của mọi công ty, không gồm bản nháp. */
    private const PUBLISHED_FROM = 'FROM jobs j JOIN companies c ON c.id = j.company_id WHERE j.status <> \'draft\'';

    private const PUBLISHED_STATUS = [
        'open' => " AND j.status = 'open' AND (j.deadline IS NULL OR j.deadline >= CURDATE())",
        'expired' => " AND j.status = 'open' AND j.deadline < CURDATE()",
        'closed' => " AND j.status = 'closed'",
    ];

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

    /** Tin đang hiển thị của một công ty, cùng điều kiện với trang tìm việc để hai nơi không lệch nhau. */
    public function visibleForCompany(int $companyId): array
    {
        return $this->fetchAll(
            'SELECT ' . self::LIST_COLUMNS . '
             FROM jobs j JOIN companies c ON c.id = j.company_id
             LEFT JOIN job_categories cat ON cat.id = j.category_id
             WHERE j.company_id = ? AND ' . self::VISIBLE . '
             ORDER BY COALESCE(j.published_at, j.created_at) DESC, j.id DESC',
            [$companyId],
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

    public function listForCompany(int $companyId, ?string $status): array
    {
        return $this->fetchAll(
            'SELECT j.*, (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS total_applications
             FROM jobs j WHERE j.company_id = ?' . ($status !== null ? ' AND j.status = ?' : '') . ' ORDER BY j.id DESC',
            $status !== null ? [$companyId, $status] : [$companyId],
        );
    }

    public function findForCompany(int $id, int $companyId): ?array
    {
        return $this->fetch('SELECT * FROM jobs WHERE id = ? AND company_id = ?', [$id, $companyId]);
    }

    /** Tên cột chỉ đến từ mảng cố định trong Service, không từ request. */
    public function create(array $data): int
    {
        $columns = array_keys($data);

        return $this->insert(
            'INSERT INTO jobs (' . implode(',', $columns) . ') VALUES (:' . implode(',:', $columns) . ')',
            $data,
        );
    }

    /** Tên cột chỉ đến từ mảng cố định trong Service, không từ request. */
    public function updateForCompany(int $id, int $companyId, array $data): void
    {
        $set = implode(', ', array_map(static fn (string $c): string => "$c = :$c", array_keys($data)));
        $this->execute("UPDATE jobs SET $set WHERE id = :id AND company_id = :company", $data + ['id' => $id, 'company' => $companyId]);
    }

    public function publish(int $id): void
    {
        $this->execute("UPDATE jobs SET status = 'open', published_at = COALESCE(published_at, NOW()) WHERE id = ?", [$id]);
    }

    public function closeForCompany(int $id, int $companyId): bool
    {
        return $this->execute(
            "UPDATE jobs SET status = 'closed' WHERE id = ? AND company_id = ? AND status = 'open'",
            [$id, $companyId],
        ) === 1;
    }

    /** Chỉ xóa được bản nháp chưa có hồ sơ nào. */
    public function deleteDraft(int $id, int $companyId): bool
    {
        return $this->execute(
            "DELETE FROM jobs WHERE id = ? AND company_id = ? AND status = 'draft'
             AND NOT EXISTS (SELECT 1 FROM applications a WHERE a.job_id = jobs.id)",
            [$id, $companyId],
        ) === 1;
    }

    public function countByStatusForCompany(int $companyId): array
    {
        return $this->fetch(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(status = 'open' AND (deadline IS NULL OR deadline >= CURDATE())), 0) AS open,
                    COALESCE(SUM(status = 'open' AND deadline < CURDATE()), 0) AS expired,
                    COALESCE(SUM(status = 'draft'), 0) AS draft,
                    COALESCE(SUM(status = 'closed'), 0) AS closed
             FROM jobs WHERE company_id = ?",
            [$companyId],
        );
    }

    /** Thống kê hồ sơ theo từng tin, lọc theo ngày nộp hồ sơ. */
    public function reportForCompany(int $companyId, string $from, string $to): array
    {
        return $this->fetchAll(
            "SELECT j.title, j.status, j.view_count, COUNT(a.id) AS total,
                    COALESCE(SUM(a.status = 'pending'), 0) AS pending,
                    COALESCE(SUM(a.status = 'reviewing'), 0) AS reviewing,
                    COALESCE(SUM(a.status = 'interview'), 0) AS interview,
                    COALESCE(SUM(a.status = 'passed'), 0) AS passed,
                    COALESCE(SUM(a.status = 'rejected'), 0) AS rejected,
                    COALESCE(SUM(a.status = 'withdrawn'), 0) AS withdrawn
             FROM jobs j
             LEFT JOIN applications a ON a.job_id = j.id AND a.created_at >= ? AND a.created_at < ? + INTERVAL 1 DAY
             WHERE j.company_id = ? GROUP BY j.id, j.title, j.status, j.view_count ORDER BY total DESC, j.id DESC",
            [$from, $to, $companyId],
        );
    }

    /** @return array{items: array, total: int} */
    public function searchPublished(string $q, int $companyId, string $status, int $limit, int $offset): array
    {
        $where = self::PUBLISHED_STATUS[$status] ?? '';
        $params = [];
        if ($q !== '') {
            $where .= ' AND j.title LIKE ?';
            $params[] = '%' . addcslashes($q, '%_\\') . '%';
        }
        if ($companyId > 0) {
            $where .= ' AND c.id = ?';
            $params[] = $companyId;
        }
        $total = (int) $this->fetchValue('SELECT COUNT(*) ' . self::PUBLISHED_FROM . $where, $params);
        // $limit, $offset là số nguyên do Service tính nên ghép thẳng được.
        $items = $this->fetchAll(
            'SELECT j.id, j.title, j.status, j.deadline, j.published_at, c.name AS company_name,
                    (SELECT COUNT(*) FROM applications a WHERE a.job_id = j.id) AS total_applications '
            . self::PUBLISHED_FROM . $where . " ORDER BY j.published_at DESC, j.id DESC LIMIT $limit OFFSET $offset",
            $params,
        );

        return ['items' => $items, 'total' => $total];
    }

    /** Số tin đang tuyển (mở và chưa quá hạn) và số công ty có tin đó. */
    public function openStats(): array
    {
        $row = $this->fetch(
            'SELECT COUNT(*) AS jobs, COUNT(DISTINCT j.company_id) AS companies '
            . self::PUBLISHED_FROM . self::PUBLISHED_STATUS['open'],
        );

        return ['jobs' => (int) ($row['jobs'] ?? 0), 'companies' => (int) ($row['companies'] ?? 0)];
    }

    public function findPublished(int $id): ?array
    {
        return $this->fetch(
            'SELECT j.*, c.name AS company_name ' . str_replace('WHERE', 'WHERE j.id = ? AND', self::PUBLISHED_FROM),
            [$id],
        );
    }

    /** Công ty có ít nhất một tin đã đăng (cho bộ lọc của Admin). */
    public function companiesWithPublished(): array
    {
        return $this->fetchAll('SELECT DISTINCT c.id, c.name ' . self::PUBLISHED_FROM . ' ORDER BY c.name');
    }

    public function close(int $id): bool
    {
        return $this->execute("UPDATE jobs SET status = 'closed' WHERE id = ? AND status = 'open'", [$id]) === 1;
    }
}
