<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ValidationException;
use Core\Auth;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\View;

abstract class Controller
{
    protected function view(string $view, array $data = [], ?string $layout = 'layouts/main', int $status = 200): Response
    {
        return Response::html(View::render($view, $data, $layout), $status);
    }

    protected function redirect(string $path, array $query = []): Response
    {
        return Response::redirect($path, $query);
    }

    /** Thông báo tạm thời rồi chuyển hướng (mẫu Post/Redirect/Get). */
    protected function redirectWith(string $path, string $type, string $message): Response
    {
        Session::flash($type, $message);

        return Response::redirect($path);
    }

    /** Quay lại form kèm lỗi theo trường và dữ liệu đã nhập. */
    protected function backWithErrors(string $path, ValidationException $e, Request $request): Response
    {
        Session::flashInput($e->errors, $request->all());
        Session::flash('error', $e->getMessage());

        return Response::redirect($path);
    }

    protected function userId(): int
    {
        return (int) Auth::id();
    }

    protected function intParam(Request $request, string $key = 'id'): int
    {
        return (int) $request->param($key);
    }
}
