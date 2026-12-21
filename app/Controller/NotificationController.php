<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\InsightService;
use App\Service\ServiceException;
use Core\Auth;
use Core\Request;
use Core\Response;

final class NotificationController extends ManageController
{
    public function __construct(private readonly InsightService $insight = new InsightService())
    {
    }

    public function index(Request $request): Response
    {
        return $this->view('manage/notifications', [
            'title' => 'Thông báo', 'items' => $this->insight->notifications($this->userId()),
        ]);
    }

    public function open(Request $request): Response
    {
        try {
            $link = $this->insight->open($this->intParam($request), $this->userId());
        } catch (ServiceException $e) {
            return $this->redirectWith($this->home(), 'error', $e->getMessage());
        }

        return $this->redirect(Request::safePath($link, $this->home()));
    }

    public function readAll(Request $request): Response
    {
        $this->insight->readAll($this->userId());

        return $this->redirectWith($this->home(), 'success', 'Đã đánh dấu tất cả là đã đọc.');
    }

    private function home(): string
    {
        return Auth::hasRole('hr', 'company') ? '/hr/notifications' : '/notifications';
    }
}
