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
}
