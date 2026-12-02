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
}
