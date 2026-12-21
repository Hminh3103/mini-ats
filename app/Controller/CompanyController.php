<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\CompanyProfileService;
use App\Service\CompanyService;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Core\Storage;

final class CompanyController extends ManageController
{
    public function __construct(
        private readonly CompanyProfileService $profiles = new CompanyProfileService(),
        private readonly CompanyService $companies = new CompanyService(),
    ) {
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
        return $this->act($request, '/company/profile', 'Đã lưu hồ sơ công ty.',
            fn () => $this->profiles->update(
                $this->companyId(),
                $request->all(),
                $request->file('logo'),
                $request->input('remove_logo') === '1',
            ));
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

    public function hr(Request $request): Response
    {
        return $this->view('manage/hr', ['title' => 'Tài khoản HR', 'accounts' => $this->companies->hrList($this->companyId())]);
    }

    public function createHr(Request $request): Response
    {
        return $this->act($request, '/company/hr', 'Đã tạo tài khoản HR.',
            fn () => $this->companies->createHr($this->companyId(), $request->all()));
    }

    public function hrStatus(Request $request): Response
    {
        return $this->act($request, '/company/hr', 'Đã cập nhật tài khoản.',
            fn () => $this->companies->setHrStatus($this->intParam($request), $this->companyId(), $request->input('status')));
    }

    public function admin(Request $request): Response
    {
        $status = $request->query('status');

        return $this->view('manage/admin-companies', [
            'title' => 'Duyệt công ty', 'status' => $status, 'companies' => $this->companies->companies($status),
        ]);
    }

    public function moderate(Request $request): Response
    {
        return $this->act($request, '/admin/companies', 'Đã cập nhật công ty.',
            fn () => $this->companies->moderate($this->intParam($request), $request->input('action'), $this->userId()));
    }
}
