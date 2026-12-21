<?php

declare(strict_types=1);

namespace App\Model;

final class FavoriteJob extends Model
{
    public function exists(int $candidateId, int $jobId): bool
    {
        return $this->fetchValue(
            'SELECT 1 FROM favorite_jobs WHERE candidate_id = ? AND job_id = ?',
            [$candidateId, $jobId],
        ) !== null;
    }

    public function add(int $candidateId, int $jobId): void
    {
        // INSERT IGNORE: bấm lưu hai lần liên tiếp không gây lỗi trùng khóa chính.
        $this->execute('INSERT IGNORE INTO favorite_jobs (candidate_id, job_id) VALUES (?, ?)', [$candidateId, $jobId]);
    }

    public function remove(int $candidateId, int $jobId): void
    {
        $this->execute('DELETE FROM favorite_jobs WHERE candidate_id = ? AND job_id = ?', [$candidateId, $jobId]);
    }

    /** Trong danh sách $jobIds, những tin nào ứng viên đã lưu. @return array<int, true> */
    public function savedAmong(int $candidateId, array $jobIds): array
    {
        $jobIds = array_values(array_unique(array_map('intval', $jobIds)));
        if ($jobIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($jobIds), '?'));
        $rows = $this->fetchAll(
            "SELECT job_id FROM favorite_jobs WHERE candidate_id = ? AND job_id IN ($placeholders)",
            [$candidateId, ...$jobIds],
        );

        return array_fill_keys(array_map('intval', array_column($rows, 'job_id')), true);
    }

    /** Toàn bộ tin đã lưu, kể cả tin đã đóng/hết hạn để ứng viên biết và bỏ lưu. */
    public function listForCandidate(int $candidateId): array
    {
        return $this->fetchAll(
            'SELECT j.id, j.title, j.location, j.salary_min, j.salary_max, j.deadline, j.status,
                    j.company_id, c.name AS company_name, c.status AS company_status, c.logo_path AS company_logo, f.created_at AS saved_at,
                    a.id AS application_id
             FROM favorite_jobs f
             JOIN jobs j ON j.id = f.job_id
             JOIN companies c ON c.id = j.company_id
             LEFT JOIN applications a ON a.job_id = j.id AND a.candidate_id = f.candidate_id
             WHERE f.candidate_id = ?
             ORDER BY f.created_at DESC, j.id DESC',
            [$candidateId],
        );
    }
}
