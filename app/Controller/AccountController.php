<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\Auth;
use Core\Request;
use Core\Response;

final class AccountController extends Controller
{
    public function __construct(private readonly AuthService $auth = new AuthService())
    {
    }

    public function showPassword(Request $request): Response
    {
        return $this->view('account/password', ['title' => 'Đổi mật khẩu']);
    }

    public function updatePassword(Request $request): Response
    {
        try {
            $hash = $this->auth->changePassword(
                $this->userId(),
                $request->raw('current_password'),
                $request->raw('password'),
                $request->raw('password_confirmation'),
            );
        } catch (ValidationException $e) {
            return $this->backWithErrors('/account/password', $e, $request);
        } catch (ServiceException $e) {
            return $this->redirectWith('/account/password', 'error', $e->getMessage());
        }

        // Phiên hiện tại tiếp tục hợp lệ; các phiên khác bị đăng xuất vì dấu vân tay mật khẩu đã đổi.
        Auth::refreshFingerprint($hash);

        return $this->redirectWith('/account/password', 'success', 'Đổi mật khẩu thành công. Các phiên đăng nhập khác đã bị đăng xuất.');
    }
}
