<?php

declare(strict_types=1);

namespace App\Controller;

use Core\HttpException;
use Core\Request;
use Core\Response;

/**
 * Hiển thị các màn hình HTML tĩnh (dữ liệu minh họa) của những chức năng chưa có backend.
 * Vẫn kiểm tra vai trò ở server để đúng ma trận phân quyền.
 */
final class PreviewController extends Controller
{
    private const RECRUITERS = ['hr', 'company'];

    /** Đường dẫn => tệp HTML trong app/View và vai trò được xem (null = công khai). */
    public const PAGES = [
        '/screens' => ['file' => 'screens.html', 'roles' => null],
        '/companies/detail' => ['file' => 'companies/show.html', 'roles' => null],

        '/candidate/profile' => ['file' => 'candidate/profile.html', 'roles' => ['candidate']],
        '/candidate/interviews' => ['file' => 'candidate/interviews.html', 'roles' => ['candidate']],
        '/notifications' => ['file' => 'candidate/notifications.html', 'roles' => ['candidate']],

        '/company/dashboard' => ['file' => 'company/dashboard.html', 'roles' => ['company']],
        '/company/profile' => ['file' => 'company/profile.html', 'roles' => ['company']],
        '/company/hr' => ['file' => 'company/hr-index.html', 'roles' => ['company']],
        '/company/hr/create' => ['file' => 'company/hr-create.html', 'roles' => ['company']],

        // Theo quyết định nghiệp vụ, tài khoản công ty cũng được tham gia tuyển dụng trong công ty mình.
        '/hr/dashboard' => ['file' => 'hr/dashboard.html', 'roles' => self::RECRUITERS],
        '/hr/jobs' => ['file' => 'hr/jobs-index.html', 'roles' => self::RECRUITERS],
        '/hr/jobs/create' => ['file' => 'hr/job-form.html', 'roles' => self::RECRUITERS],
        '/hr/applications' => ['file' => 'hr/applications-index.html', 'roles' => self::RECRUITERS],
        '/hr/applications/detail' => ['file' => 'hr/application-show.html', 'roles' => self::RECRUITERS],
        '/hr/interviews' => ['file' => 'hr/interviews-index.html', 'roles' => self::RECRUITERS],
        '/hr/interviews/create' => ['file' => 'hr/interview-form.html', 'roles' => self::RECRUITERS],
        '/hr/reports' => ['file' => 'hr/reports.html', 'roles' => self::RECRUITERS],
        '/hr/notifications' => ['file' => 'hr/notifications.html', 'roles' => self::RECRUITERS],

        '/admin/dashboard' => ['file' => 'admin/dashboard.html', 'roles' => ['admin']],
        '/admin/users' => ['file' => 'admin/users.html', 'roles' => ['admin']],
        '/admin/companies' => ['file' => 'admin/companies.html', 'roles' => ['admin']],
        '/admin/jobs' => ['file' => 'admin/jobs.html', 'roles' => ['admin']],
    ];

    public function show(Request $request): Response
    {
        $page = self::PAGES[$request->path()] ?? null;
        $file = $page ? BASE_PATH . '/app/View/' . $page['file'] : null;
        if ($file === null || !is_file($file)) {
            throw new HttpException(404);
        }

        // Nút "Đăng xuất" trong bản tĩnh trỏ tới /login; đổi sang /logout thật kèm CSRF token.
        $html = (string) preg_replace(
            '#<form action="(?:\.\./)*login" method="post">#',
            '<form action="' . e(url('/logout')) . '" method="post">' . csrf_field(),
            (string) file_get_contents($file),
        );

        return Response::html($html);
    }
}
