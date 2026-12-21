<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AdminService;
use Core\Request;
use Core\Response;

final class AdminController extends ManageController
{
    public function __construct(private readonly AdminService $admin = new AdminService())
    {
    }

    public function dashboard(Request $request): Response
    {
        return $this->page('admin/dashboard', $this->admin->dashboard() + ['title' => 'Tổng quan hệ thống']);
    }

    public function users(Request $request): Response
    {
        $result = $this->admin->users(
            $request->query('q'),
            $request->query('role'),
            $request->query('status'),
            (int) $request->query('page', '1'),
        );

        return $this->page('admin/users', $result + ['title' => 'Quản lý tài khoản']);
    }

    public function userStatus(Request $request): Response
    {
        $success = $request->input('status') === 'locked' ? 'Đã khóa tài khoản.' : 'Đã mở khóa tài khoản.';

        return $this->act($request, $this->back($request), $success,
            fn () => $this->admin->setUserStatus($this->intParam($request), $request->input('status')));
    }

    /** Quay lại đúng trang danh sách đang lọc; chỉ nhận đường dẫn nội bộ /admin/users để tránh chuyển hướng ra ngoài. */
    private function back(Request $request): string
    {
        $back = $request->input('back');

        return preg_match('#^/admin/users(\?[^\s]*)?$#', $back) === 1 ? $back : '/admin/users';
    }
}
