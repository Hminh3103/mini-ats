<?php

declare(strict_types=1);

namespace App\Model;

final class Notification extends Model
{
    public function create(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        $this->execute(
            'INSERT INTO notifications (user_id, type, title, message, link) VALUES (?, ?, ?, ?, ?)',
            [$userId, $type, mb_substr($title, 0, 150), mb_substr($message, 0, 500), $link],
        );
    }

    public function listForUser(int $userId): array
    {
        return $this->fetchAll('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 50', [$userId]);
    }

    public function countUnread(int $userId): int
    {
        return (int) $this->fetchValue('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND read_at IS NULL', [$userId]);
    }

    public function findForUser(int $id, int $userId): ?array
    {
        return $this->fetch('SELECT * FROM notifications WHERE id = ? AND user_id = ?', [$id, $userId]);
    }

    /** Không truyền $id thì đánh dấu tất cả thông báo chưa đọc của người dùng. */
    public function markRead(int $userId, ?int $id = null): void
    {
        $this->execute(
            'UPDATE notifications SET read_at = NOW() WHERE user_id = ? AND read_at IS NULL' . ($id !== null ? ' AND id = ?' : ''),
            $id !== null ? [$userId, $id] : [$userId],
        );
    }
}
