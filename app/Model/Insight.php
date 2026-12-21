<?php

declare(strict_types=1);

namespace App\Model;

/** Lịch phỏng vấn, thông báo và số liệu thống kê. */
final class Insight extends Model
{
    public function companyInterviews(int $companyId, ?string $status): array
    {
        return $this->fetchAll(
            'SELECT i.*, a.id AS application_id, j.title AS job_title, u.full_name
             FROM interviews i JOIN applications a ON a.id = i.application_id
             JOIN jobs j ON j.id = a.job_id JOIN users u ON u.id = a.candidate_id
             WHERE j.company_id = ?' . ($status !== null ? ' AND i.status = ?' : '') . ' ORDER BY i.scheduled_at DESC',
            $status !== null ? [$companyId, $status] : [$companyId],
        );
    }

    /** Không lấy feedback/result: đó là nhận xét nội bộ. */
    public function candidateInterviews(int $candidateId): array
    {
        return $this->fetchAll(
            'SELECT i.round_no, i.scheduled_at, i.duration_minutes, i.mode, i.location, i.note, i.status,
                    a.id AS application_id, j.title AS job_title, c.name AS company_name
             FROM interviews i JOIN applications a ON a.id = i.application_id
             JOIN jobs j ON j.id = a.job_id JOIN companies c ON c.id = j.company_id
             WHERE a.candidate_id = ? ORDER BY i.scheduled_at DESC',
            [$candidateId],
        );
    }

    public function notifications(int $userId): array
    {
        return $this->fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$userId]);
    }

    public function notification(int $id, int $userId): ?array
    {
        return $this->fetch('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    public function markRead(int $userId, ?int $id = null): void
    {
        $this->execute(
            'UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL' . ($id !== null ? ' AND id = ?' : ''),
            $id !== null ? [$userId, $id] : [$userId],
        );
    }

    public function jobCounts(int $companyId): array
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

    /** Thống kê theo tin, lọc theo ngày nộp hồ sơ. */
    public function report(int $companyId, string $from, string $to): array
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
}
