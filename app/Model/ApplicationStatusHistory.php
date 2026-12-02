<?php

declare(strict_types=1);

namespace App\Model;

final class ApplicationStatusHistory extends Model
{
    public function add(int $applicationId, ?string $from, string $to, ?int $changedBy, ?string $note = null): void
    {
        $this->execute(
            'INSERT INTO application_status_histories (application_id, from_status, to_status, changed_by, note)
             VALUES (?, ?, ?, ?, ?)',
            [$applicationId, $from, $to, $changedBy, $note],
        );
    }

    /** Lịch sử mới nhất lên đầu. */
    public function listForApplication(int $applicationId): array
    {
        return $this->fetchAll(
            'SELECT h.*, u.role AS changed_by_role
             FROM application_status_histories h LEFT JOIN users u ON u.id = h.changed_by
             WHERE h.application_id = ? ORDER BY h.created_at DESC, h.id DESC',
            [$applicationId],
        );
    }
}
