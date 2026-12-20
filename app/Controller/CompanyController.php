<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\CompanyService;
use Core\Request;
use Core\Response;

final class CompanyController extends ManageController
{
    public function __construct(private readonly CompanyService $companies = new CompanyService())
    {
    }

    public function profile(Request $request): Response
    {
        return $this->view('manage/company', ['title' => 'Hồ sơ công ty', 'company' => $this->companies->profile($this->companyId())]);
    }

    public function updateProfile(Request $request): Response
    {
        return $this->act($request, '/company/profile', 'Đã lưu hồ sơ công ty.',
            fn () => $this->companies->updateProfile($this->companyId(), $request->all()));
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
