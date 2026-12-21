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

    /** Đường dẫn => tệp HTML trong app/View và vai trò được xem (null = công khai). */
    public const PAGES = [
        '/screens' => ['file' => 'screens.html', 'roles' => null],
        '/companies/detail' => ['file' => 'companies/show.html', 'roles' => null],

        '/candidate/profile' => ['file' => 'candidate/profile.html', 'roles' => ['candidate']],

        '/company/dashboard' => ['file' => 'company/dashboard.html', 'roles' => ['company']],
        '/company/hr' => ['file' => 'company/hr-index.html', 'roles' => ['company']],
        '/company/hr/create' => ['file' => 'company/hr-create.html', 'roles' => ['company']],


        '/admin/dashboard' => ['file' => 'admin/dashboard.html', 'roles' => ['admin']],
        '/admin/users' => ['file' => 'admin/users.html', 'roles' => ['admin']],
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
