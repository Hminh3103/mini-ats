<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\PasswordResetService;
use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\Request;
use Core\Response;

final class PasswordResetController extends Controller
{
    public function __construct(private readonly PasswordResetService $resets = new PasswordResetService())
    {
    }

    public function showRequest(Request $request): Response
    {
        return $this->view('auth/forgot-password', ['title' => 'Quên mật khẩu'], 'layouts/auth');
    }

    public function sendLink(Request $request): Response
    {
        try {
            $this->resets->requestReset($request->input('email'));
        } catch (ValidationException $e) {
            return $this->backWithErrors('/forgot-password', $e, $request);
        }

        // Luôn cùng một phản hồi để không tiết lộ email có tồn tại hay không.
        return $this->redirect('/forgot-password-sent');
    }

    public function sent(Request $request): Response
    {
        return $this->view('auth/forgot-password-sent', [
            'title' => 'Kiểm tra email',
            'ttl' => (int) config('app.password_reset.ttl', 30),
        ], 'layouts/auth');
    }

    public function showReset(Request $request): Response
    {
        $token = $request->query('token');
        $record = $this->resets->findValidToken($token);
        if ($record === null) {
            return $this->view('auth/reset-password-expired', ['title' => 'Liên kết hết hạn'], 'layouts/auth', 410)
                ->withHeader('Referrer-Policy', 'no-referrer');
        }

        // no-referrer: token trong URL không bị gửi kèm khi trang tải tài nguyên hoặc người dùng bấm liên kết khác.
        return $this->view('auth/reset-password', [
            'title' => 'Đặt lại mật khẩu',
            'token' => $token,
            'email' => $record['email'],
        ], 'layouts/auth')->withHeader('Referrer-Policy', 'no-referrer');
    }

    public function reset(Request $request): Response
    {
        $token = $request->input('token');
        try {
            $this->resets->resetPassword($token, $request->raw('password'), $request->raw('password_confirmation'));
        } catch (ValidationException $e) {
            return $this->backWithErrors('/reset-password?token=' . rawurlencode($token), $e, $request);
        } catch (ServiceException $e) {
            return $this->view('auth/reset-password-expired', ['title' => 'Liên kết hết hạn'], 'layouts/auth', 410);
        }

        return $this->redirectWith('/login', 'success', 'Đặt lại mật khẩu thành công. Vui lòng đăng nhập bằng mật khẩu mới.');
    }
}
