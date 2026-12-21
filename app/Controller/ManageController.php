<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\Auth;
use Core\Request;
use Core\Response;

abstract class ManageController extends Controller
{
    /** Lấy công ty từ tài khoản đăng nhập, không bao giờ từ request. */
    protected function companyId(): int
    {
        return (int) (Auth::user()['company_id'] ?? 0);
    }

    protected function act(Request $request, string $back, string $success, callable $action): Response
    {
        try {
            $action();
        } catch (ValidationException $e) {
            return $this->backWithErrors($back, $e, $request);
        } catch (ServiceException $e) {
            return $this->redirectWith($back, 'error', $e->getMessage());
        }

        return $this->redirectWith($back, 'success', $success);
    }
}
