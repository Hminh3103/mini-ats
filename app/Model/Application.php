<?php

declare(strict_types=1);

namespace App\Model;

final class Application extends Model
{
    public const STATUS_LABELS = [
        'pending' => 'Chờ xét duyệt',
        'reviewing' => 'Đang xem xét',
        'interview' => 'Mời phỏng vấn',
        'passed' => 'Đạt',
        'rejected' => 'Không đạt',
        'withdrawn' => 'Đã rút',
    ];

    /** Lớp màu nhãn trạng thái, theo giao diện thiết kế. */
    public const STATUS_BADGES = [
        'pending' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'reviewing' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'interview' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'passed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'rejected' => 'bg-red-50 text-red-700 ring-red-200',
        'withdrawn' => 'bg-gray-100 text-gray-600 ring-gray-200',
    ];

    public function create(array $data): int
    {
        return $this->insert(
            "INSERT INTO applications (job_id, candidate_id, cv_id, cv_file_path, cv_original_name, cover_letter,
                                       status, status_changed_at)
             VALUES (:job_id, :candidate_id, :cv_id, :cv_file_path, :cv_original_name, :cover_letter, 'pending', NOW())",
            $data,
        );
    }

    public function countAll(): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM applications');
    }

    public function countSince(int $days): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM applications WHERE created_at >= NOW() - INTERVAL ? DAY', [$days]);
    }

    public function findIdByJobAndCandidate(int $jobId, int $candidateId): ?int
    {
        $id = $this->fetchValue('SELECT id FROM applications WHERE job_id = ? AND candidate_id = ?', [$jobId, $candidateId]);

        return $id === null ? null : (int) $id;
    }

    /** @return array<int, int> job_id => application_id của những tin ứng viên đã nộp. */
    public function appliedJobIds(int $candidateId, array $jobIds): array
    {
        $jobIds = array_values(array_unique(array_map('intval', $jobIds)));
        if ($jobIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($jobIds), '?'));
        $rows = $this->fetchAll(
            "SELECT job_id, id FROM applications WHERE candidate_id = ? AND job_id IN ($placeholders)",
            [$candidateId, ...$jobIds],
        );

        return array_map('intval', array_column($rows, 'id', 'job_id'));
    }

    public function listForCandidate(int $candidateId, ?string $status, int $limit, int $offset): array
    {
        $sql = 'SELECT a.id, a.job_id, a.status, a.created_at, a.cv_original_name,
                       COALESCE(cv.title, a.cv_original_name) AS cv_title,
                       j.title AS job_title, c.name AS company_name, c.logo_path AS company_logo
                FROM applications a
                JOIN jobs j ON j.id = a.job_id
                JOIN companies c ON c.id = j.company_id
                LEFT JOIN cvs cv ON cv.id = a.cv_id
                WHERE a.candidate_id = :candidate' . ($status !== null ? ' AND a.status = :status' : '') . '
                ORDER BY a.created_at DESC, a.id DESC
                LIMIT :limit OFFSET :offset';
        $stmt = $this->db()->prepare($sql);
        $stmt->bindValue('candidate', $candidateId, \PDO::PARAM_INT);
        if ($status !== null) {
            $stmt->bindValue('status', $status);
        }
        $stmt->bindValue('limit', $limit, \PDO::PARAM_INT);
        $stmt->bindValue('offset', $offset, \PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** @return array<string, int> số hồ sơ theo từng trạng thái. */
    public function countByStatus(int $candidateId): array
    {
        $rows = $this->fetchAll(
            'SELECT status, COUNT(*) AS total FROM applications WHERE candidate_id = ? GROUP BY status',
            [$candidateId],
        );

        return array_map('intval', array_column($rows, 'total', 'status'));
    }

    public function findForCandidate(int $id, int $candidateId): ?array
    {
        return $this->fetch(
            'SELECT a.*, j.title AS job_title, j.company_id, c.name AS company_name, c.logo_path AS company_logo, cv.title AS cv_title
             FROM applications a
             JOIN jobs j ON j.id = a.job_id
             JOIN companies c ON c.id = j.company_id
             LEFT JOIN cvs cv ON cv.id = a.cv_id
             WHERE a.id = ? AND a.candidate_id = ?',
            [$id, $candidateId],
        );
    }

    /** Khóa hồ sơ trong transaction để trạng thái không bị HR đổi cùng lúc với lúc ứng viên rút. */
    public function lockForCandidate(int $id, int $candidateId): ?array
    {
        return $this->fetch(
            'SELECT a.id, a.status, a.job_id, j.title AS job_title, j.company_id
             FROM applications a JOIN jobs j ON j.id = a.job_id
             WHERE a.id = ? AND a.candidate_id = ? FOR UPDATE',
            [$id, $candidateId],
        );
    }

    public function markWithdrawn(int $id): void
    {
        $this->execute(
            "UPDATE applications SET status = 'withdrawn', withdrawn_at = NOW(), status_changed_at = NOW() WHERE id = ?",
            [$id],
        );
    }

    /** Tệp CV bản sao vẫn còn được hồ sơ nào tham chiếu hay không. */
    public function isCvFileReferenced(string $filePath): bool
    {
        return $this->fetchValue('SELECT 1 FROM applications WHERE cv_file_path = ? LIMIT 1', [$filePath]) !== null;
    }

    /** Phía nhà tuyển dụng: mọi truy vấn hồ sơ đều lọc theo company_id của tin. */
    public function listForCompany(int $companyId, ?string $status, int $jobId, string $q, int $limit, int $offset): array
    {
        $params = ['company' => $companyId, 'limit' => $limit, 'offset' => $offset];
        if ($status !== null) {
            $params['status'] = $status;
        }
        [$extra, $more] = self::companySearch($jobId, $q);
        $params += $more;
        $stmt = $this->db()->prepare(
            'SELECT a.id, a.status, a.created_at, j.title AS job_title, u.full_name, u.email
             FROM applications a
             JOIN jobs j ON j.id = a.job_id
             JOIN users u ON u.id = a.candidate_id
             WHERE j.company_id = :company' . ($status !== null ? ' AND a.status = :status' : '') . $extra . '
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT :limit OFFSET :offset',
        );
        foreach ($params as $key => $value) {
            $stmt->bindValue($key, $value, is_int($value) ? \PDO::PARAM_INT : \PDO::PARAM_STR);
        }
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /** @return array<string, int> */
    public function countByStatusForCompany(int $companyId, int $jobId = 0, string $q = ''): array
    {
        [$extra, $more] = self::companySearch($jobId, $q);
        $rows = $this->fetchAll(
            'SELECT a.status, COUNT(*) AS total FROM applications a JOIN jobs j ON j.id = a.job_id
             JOIN users u ON u.id = a.candidate_id
             WHERE j.company_id = :company' . $extra . ' GROUP BY a.status',
            ['company' => $companyId] + $more,
        );

        return array_map('intval', array_column($rows, 'total', 'status'));
    }

    /** @return array{0: string, 1: array} */
    private static function companySearch(int $jobId, string $q): array
    {
        $sql = '';
        $params = [];
        if ($jobId > 0) {
            $sql .= ' AND a.job_id = :job';
            $params['job'] = $jobId;
        }
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $sql .= ' AND (u.full_name LIKE :q1 OR u.email LIKE :q2)';
            $params += ['q1' => $like, 'q2' => $like];
        }

        return [$sql, $params];
    }

    public function findForCompany(int $id, int $companyId): ?array
    {
        return $this->fetch(
            'SELECT a.*, j.title AS job_title, u.full_name, u.email, u.phone
             FROM applications a
             JOIN jobs j ON j.id = a.job_id
             JOIN users u ON u.id = a.candidate_id
             WHERE a.id = ? AND j.company_id = ?',
            [$id, $companyId],
        );
    }

    /** Khóa hồ sơ (gọi trong transaction) để không đụng với lúc ứng viên rút. */
    public function lockForCompany(int $id, int $companyId): ?array
    {
        return $this->fetch(
            'SELECT a.id, a.status, a.candidate_id, j.title AS job_title
             FROM applications a JOIN jobs j ON j.id = a.job_id
             WHERE a.id = ? AND j.company_id = ? FOR UPDATE',
            [$id, $companyId],
        );
    }

    public function setStatus(int $id, string $status): void
    {
        $this->execute('UPDATE applications SET status = ?, status_changed_at = NOW() WHERE id = ?', [$status, $id]);
    }
}
