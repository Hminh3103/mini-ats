<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use Core\Csrf;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\View;
use PDOException;

/**
 * Đăng nhập / đăng xuất.
 */
final class AuthController
{
    public function __construct(private readonly AuthService $auth = new AuthService())
    {
    }

    public function showLogin(Request $request): void
    {
        if (current_user() !== null) {
            Response::redirect('/');
            return;
        }

        $this->renderLogin();
    }

    public function login(Request $request): void
    {
        if (current_user() !== null) {
            Response::redirect('/');
            return;
        }

        $email = $request->input('email');

        if (!Csrf::validate($request->input(Csrf::FIELD))) {
            http_response_code(419);
            $this->renderLogin($email, ['form' => 'Phiên làm việc đã hết hạn. Vui lòng thử lại.']);
            return;
        }

        try {
            $result = $this->auth->attempt($email, $request->input('password'));
        } catch (PDOException $e) {
            error_log('[AuthController] ' . $e->getMessage());
            http_response_code(503);
            $this->renderLogin($email, ['form' => 'Không thể đăng nhập lúc này. Vui lòng thử lại sau.']);
            return;
        }

        if ($result['user'] === null) {
            http_response_code(422);
            $this->renderLogin($email, $result['errors']);
            return;
        }

        Session::regenerate();
        Csrf::rotate();
        Session::set('auth_user', $result['user']);
        Session::flash('success', 'Đăng nhập thành công. Xin chào, ' . $result['user']['full_name'] . '!');

        Response::redirect('/');
    }

    public function logout(Request $request): void
    {
        if (Csrf::validate($request->input(Csrf::FIELD))) {
            Session::destroy();
            Session::start();
            Session::flash('success', 'Bạn đã đăng xuất.');
        }

        Response::redirect('/');
    }

    /**
     * @param array<string, string> $errors
     */
    private function renderLogin(?string $email = null, array $errors = []): void
    {
        echo View::render('auth/login', [
            'title'  => 'Đăng nhập',
            'email'  => trim((string) $email),
            'errors' => $errors,
        ], 'layouts/auth');
    }
}
