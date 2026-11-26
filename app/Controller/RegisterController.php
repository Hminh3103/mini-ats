<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\RegistrationService;
use Core\Csrf;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\View;
use PDOException;

/**
 * Đăng ký tài khoản ứng viên.
 */
final class RegisterController
{
    public function __construct(private readonly RegistrationService $registration = new RegistrationService())
    {
    }

    public function show(Request $request): void
    {
        if (current_user() !== null) {
            Response::redirect('/');
            return;
        }

        $this->render();
    }

    public function store(Request $request): void
    {
        if (current_user() !== null) {
            Response::redirect('/');
            return;
        }

        $input = [
            'full_name'             => $request->input('full_name'),
            'email'                 => $request->input('email'),
            'password'              => $request->input('password'),
            'password_confirmation' => $request->input('password_confirmation'),
            'terms'                 => $request->input('terms'),
        ];

        if (!Csrf::validate($request->input(Csrf::FIELD))) {
            http_response_code(419);
            $this->render($input, ['form' => 'Phiên làm việc đã hết hạn. Vui lòng thử lại.']);
            return;
        }

        try {
            $result = $this->registration->register($input);
        } catch (PDOException $e) {
            error_log('[RegisterController] ' . $e->getMessage());
            http_response_code(503);
            $this->render($input, ['form' => 'Không thể đăng ký lúc này. Vui lòng thử lại sau.']);
            return;
        }

        if ($result['user_id'] === null) {
            http_response_code(422);
            $this->render($input, $result['errors']);
            return;
        }

        Session::flash('success', 'Tạo tài khoản thành công. Vui lòng đăng nhập.');
        Response::redirect('/login');
    }

    /**
     * Mật khẩu không bao giờ được render lại vào form.
     *
     * @param array<string, ?string> $old
     * @param array<string, string>  $errors
     */
    private function render(array $old = [], array $errors = []): void
    {
        echo View::render('auth/register', [
            'title'  => 'Đăng ký tài khoản',
            'old'    => [
                'full_name' => trim((string) ($old['full_name'] ?? '')),
                'email'     => trim((string) ($old['email'] ?? '')),
                'terms'     => ($old['terms'] ?? null) === '1',
            ],
            'errors' => $errors,
        ], 'layouts/auth');
    }
}
