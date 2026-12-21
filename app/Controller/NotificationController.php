<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\NotificationService;
use App\Service\ServiceException;
use Core\Auth;
use Core\Request;
use Core\Response;

final class NotificationController extends ManageController
{
    public function __construct(private readonly NotificationService $notifications = new NotificationService())
    {
    }

    public function index(Request $request): Response
    {
        return $this->page('notifications/index', [
            'title' => 'Thông báo', 'items' => $this->notifications->listForUser($this->userId()),
        ]);
    }

    public function open(Request $request): Response
    {
        try {
            $link = $this->notifications->open($this->intParam($request), $this->userId());
        } catch (ServiceException $e) {
            return $this->redirectWith($this->home(), 'error', $e->getMessage());
        }

        return $this->redirect(Request::safePath($link, $this->home()));
    }

    public function readAll(Request $request): Response
    {
        $this->notifications->readAll($this->userId());

        return $this->redirectWith($this->home(), 'success', 'Đã đánh dấu tất cả là đã đọc.');
    }

    private function home(): string
    {
        return Auth::hasRole('hr', 'company') ? '/hr/notifications' : '/notifications';
    }
}
