<?php

declare(strict_types=1);

namespace App\Model;

/** Truy vấn phía nhà tuyển dụng. Mọi truy vấn hồ sơ đều lọc theo company_id. */
final class Recruitment extends Model
{
    public function listApplications(int $companyId, ?string $status, int $jobId, string $q, int $limit, int $offset): array
    {
        $params = ['company' => $companyId, 'limit' => $limit, 'offset' => $offset];
        if ($status !== null) {
            $params['status'] = $status;
        }
        [$extra, $more] = self::search($jobId, $q);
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
    public function countByStatus(int $companyId, int $jobId = 0, string $q = ''): array
    {
        [$extra, $more] = self::search($jobId, $q);
        $rows = $this->fetchAll(
            'SELECT a.status, COUNT(*) AS total FROM applications a JOIN jobs j ON j.id = a.job_id
             JOIN users u ON u.id = a.candidate_id
             WHERE j.company_id = :company' . $extra . ' GROUP BY a.status',
            ['company' => $companyId] + $more,
        );

        return array_map('intval', array_column($rows, 'total', 'status'));
    }

    /** @return array{0: string, 1: array} */
    private static function search(int $jobId, string $q): array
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

    public function findApplication(int $id, int $companyId): ?array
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
    public function lockApplication(int $id, int $companyId): ?array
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

    public function hasScheduledInterview(int $applicationId): bool
    {
        return $this->fetchValue(
            "SELECT 1 FROM interviews WHERE application_id = ? AND status = 'scheduled' LIMIT 1",
            [$applicationId],
        ) !== null;
    }

    /** Lịch đã hủy không tính là một vòng. */
    public function nextRound(int $applicationId): int
    {
        return 1 + (int) $this->fetchValue(
            "SELECT COALESCE(MAX(round_no), 0) FROM interviews WHERE application_id = ? AND status <> 'cancelled'",
            [$applicationId],
        );
    }

    public function createInterview(array $data): void
    {
        $this->execute(
            'INSERT INTO interviews (application_id, round_no, scheduled_at, duration_minutes, mode, location, note, created_by)
             VALUES (:application_id, :round_no, :scheduled_at, :duration_minutes, :mode, :location, :note, :created_by)',
            $data,
        );
    }

    public function completeInterview(int $id, int $applicationId, string $result, ?string $feedback): bool
    {
        return $this->execute(
            "UPDATE interviews SET status = 'completed', result = ?, feedback = ?
             WHERE id = ? AND application_id = ? AND status = 'scheduled'",
            [$result, $feedback, $id, $applicationId],
        ) === 1;
    }

    public function findInterview(int $id, int $applicationId): ?array
    {
        return $this->fetch('SELECT * FROM interviews WHERE id = ? AND application_id = ?', [$id, $applicationId]);
    }

    public function reschedule(int $id, array $d): void
    {
        $this->execute(
            "UPDATE interviews SET scheduled_at = :scheduled_at, duration_minutes = :duration_minutes, mode = :mode,
                    location = :location, note = :note WHERE id = :id AND status = 'scheduled'",
            $d + ['id' => $id],
        );
    }

    public function cancelInterview(int $id): void
    {
        $this->execute(
            "UPDATE interviews SET status = 'cancelled', cancelled_at = NOW() WHERE id = ? AND status = 'scheduled'",
            [$id],
        );
    }
}
