<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\CompanyProfileService;
use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\Auth;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\Storage;

final class CompanyController extends Controller
{
    public function __construct(private readonly CompanyProfileService $profiles = new CompanyProfileService())
    {
    }

    public function showProfile(Request $request): Response
    {
        $company = $this->profiles->find($this->companyId());
        if ($company === null) {
            throw new HttpException(404);
        }

        return $this->view('company/profile', [
            'title' => 'Hồ sơ công ty',
            'company' => $company,
            'industries' => AuthService::INDUSTRIES,
            'sizes' => CompanyProfileService::COMPANY_SIZES,
            'logoMaxBytes' => CompanyProfileService::logoMaxBytes(),
        ], 'layouts/dashboard');
    }

    public function updateProfile(Request $request): Response
    {
        try {
            $this->profiles->update(
                $this->companyId(),
                $request->all(),
                $request->file('logo'),
                $request->input('remove_logo') === '1',
            );
        } catch (ValidationException $e) {
            return $this->backWithErrors('/company/profile', $e, $request);
        } catch (ServiceException $e) {
            return $this->redirectWith('/company/profile', 'error', $e->getMessage());
        }

        return $this->redirectWith('/company/profile', 'success', 'Đã lưu hồ sơ công ty.');
    }

    /** Logo là thông tin công khai (hiện trên tin tuyển dụng) nên không yêu cầu đăng nhập. */
    public function logo(Request $request): Response
    {
        $path = $this->profiles->logoPath($this->intParam($request));
        if ($path === null) {
            throw new HttpException(404);
        }
        $mime = CompanyProfileService::LOGO_TYPES[pathinfo($path, PATHINFO_EXTENSION)] ?? null;
        if ($mime === null) {
            throw new HttpException(404);
        }

        return Response::image(Storage::path($path), $mime);
    }

    private function companyId(): int
    {
        $companyId = (int) (Auth::user()['company_id'] ?? 0);
        if ($companyId === 0) {
            throw new HttpException(403);
        }

        return $companyId;
    }
}
