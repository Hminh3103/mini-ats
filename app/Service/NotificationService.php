<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Notification;
use App\Model\User;

/** Tạo thông báo hệ thống lưu trong DB (khác Flash Message chỉ sống trong Session). */
final class NotificationService
{
    public function __construct(
        private readonly Notification $notifications = new Notification(),
        private readonly User $users = new User(),
    ) {
    }

    public function notify(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        $this->notifications->create($userId, $type, $title, $message, $link);
    }

    /** Gửi cho tài khoản công ty và mọi HR đang hoạt động của công ty. */
    public function notifyCompany(int $companyId, string $type, string $title, string $message, ?string $link = null): void
    {
        foreach ($this->users->recruiterIdsOfCompany($companyId) as $userId) {
            $this->notifications->create($userId, $type, $title, $message, $link);
        }
    }

    public function listForUser(int $userId): array
    {
        return $this->notifications->listForUser($userId);
    }

    public function unreadCount(int $userId): int
    {
        return $this->notifications->countUnread($userId);
    }

    /** Đánh dấu đã đọc; trả về đường dẫn của thông báo. */
    public function open(int $id, int $userId): string
    {
        $item = $this->notifications->findForUser($id, $userId) ?? throw new ServiceException('Không tìm thấy thông báo.');
        $this->notifications->markRead($userId, $id);

        return $item['link'] ?? '';
    }

    public function readAll(int $userId): void
    {
        $this->notifications->markRead($userId);
    }
}
