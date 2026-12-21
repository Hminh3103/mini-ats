<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\CompanyService;
use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\Auth;
use Core\HttpException;
use Core\Request;
use Core\Response;

abstract class ManageController extends Controller
{
    /** Lấy công ty từ tài khoản đăng nhập, không bao giờ từ request. */
    protected function companyId(): int
    {
        $companyId = (int) (Auth::user()['company_id'] ?? 0);
        if ($companyId === 0) {
            throw new HttpException(403);
        }

        return $companyId;
    }

    /**
     * HR, tài khoản công ty và Admin dùng khung có thanh bên (layouts/dashboard).
     * Ứng viên giữ khung chung của trang công khai như các trang ứng viên khác.
     */
    protected function page(string $view, array $data = []): Response
    {
        $inDashboard = !Auth::hasRole('candidate');
        // Badge "Công ty" trên menu Admin cho biết số công ty đang chờ duyệt, giống bản HTML tĩnh.
        if (Auth::hasRole('admin')) {
            $data += ['pendingCompanies' => (new CompanyService())->pendingCount()];
        }

        return $this->view($view, $data + ['inDashboard' => $inDashboard], $inDashboard ? 'layouts/dashboard' : 'layouts/main');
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
