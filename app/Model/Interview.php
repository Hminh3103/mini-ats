<?php

declare(strict_types=1);

namespace App\Model;

final class Interview extends Model
{
    public const MODES = ['onsite' => 'Trực tiếp', 'online' => 'Trực tuyến', 'phone' => 'Điện thoại'];

    public const STATUS_LABELS = ['scheduled' => 'Đã lên lịch', 'completed' => 'Đã hoàn thành', 'cancelled' => 'Đã hủy'];

    public const STATUS_BADGES = [
        'scheduled' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'completed' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'cancelled' => 'bg-gray-100 text-gray-600 ring-gray-200',
    ];

    public function listForApplication(int $applicationId): array
    {
        return $this->fetchAll(
            'SELECT * FROM interviews WHERE application_id = ? ORDER BY round_no DESC, scheduled_at DESC',
            [$applicationId],
        );
    }

    /** Hủy các lịch còn hẹn của hồ sơ (khi ứng viên rút hồ sơ). Trả về số lịch đã hủy. */
    public function cancelScheduled(int $applicationId): int
    {
        return $this->execute(
            "UPDATE interviews SET status = 'cancelled', cancelled_at = NOW()
             WHERE application_id = ? AND status = 'scheduled'",
            [$applicationId],
        );
    }

    public function hasScheduled(int $applicationId): bool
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

    public function create(array $data): void
    {
        $this->execute(
            'INSERT INTO interviews (application_id, round_no, scheduled_at, duration_minutes, mode, location, note, created_by)
             VALUES (:application_id, :round_no, :scheduled_at, :duration_minutes, :mode, :location, :note, :created_by)',
            $data,
        );
    }

    public function complete(int $id, int $applicationId, string $result, ?string $feedback): bool
    {
        return $this->execute(
            "UPDATE interviews SET status = 'completed', result = ?, feedback = ?
             WHERE id = ? AND application_id = ? AND status = 'scheduled'",
            [$result, $feedback, $id, $applicationId],
        ) === 1;
    }

    public function findForApplication(int $id, int $applicationId): ?array
    {
        return $this->fetch('SELECT * FROM interviews WHERE id = ? AND application_id = ?', [$id, $applicationId]);
    }

    public function reschedule(int $id, array $data): void
    {
        $this->execute(
            "UPDATE interviews SET scheduled_at = :scheduled_at, duration_minutes = :duration_minutes, mode = :mode,
                    location = :location, note = :note WHERE id = :id AND status = 'scheduled'",
            $data + ['id' => $id],
        );
    }

    public function cancel(int $id): void
    {
        $this->execute(
            "UPDATE interviews SET status = 'cancelled', cancelled_at = NOW() WHERE id = ? AND status = 'scheduled'",
            [$id],
        );
    }

    public function listForCompany(int $companyId, ?string $status): array
    {
        return $this->fetchAll(
            'SELECT i.*, a.id AS application_id, j.title AS job_title, u.full_name
             FROM interviews i JOIN applications a ON a.id = i.application_id
             JOIN jobs j ON j.id = a.job_id JOIN users u ON u.id = a.candidate_id
             WHERE j.company_id = ?' . ($status !== null ? ' AND i.status = ?' : '') . ' ORDER BY i.scheduled_at DESC',
            $status !== null ? [$companyId, $status] : [$companyId],
        );
    }

    /** Không lấy feedback/result: đó là nhận xét nội bộ của nhà tuyển dụng. */
    public function listForCandidate(int $candidateId): array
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
}
