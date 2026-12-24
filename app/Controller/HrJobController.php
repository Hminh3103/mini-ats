<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\JobManageService;
use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\FormOnce;
use Core\HttpException;
use Core\Request;
use Core\Response;

final class HrJobController extends ManageController
{
    public function __construct(private readonly JobManageService $jobs = new JobManageService())
    {
    }

    public function index(Request $request): Response
    {
        $status = $request->query('status');

        return $this->page('hr/jobs-index', [
            'title' => 'Tin tuyển dụng', 'status' => $status, 'jobs' => $this->jobs->list($this->companyId(), $status),
        ]);
    }

    public function create(Request $request): Response
    {
        return $this->form(null);
    }

    public function edit(Request $request): Response
    {
        return $this->form($this->jobs->find($this->intParam($request), $this->companyId()) ?? throw new HttpException(404));
    }

    public function store(Request $request): Response
    {
        return $this->persist($request, null);
    }

    public function update(Request $request): Response
    {
        return $this->persist($request, $this->intParam($request));
    }

    public function action(Request $request): Response
    {
        return $this->act($request, '/hr/jobs', 'Đã cập nhật tin.',
            fn () => $this->jobs->act($this->intParam($request), $this->companyId(), $request->input('action')));
    }

    private function form(?array $job): Response
    {
        return $this->page('hr/job-form', [
            'title' => $job ? 'Sửa tin' : 'Tạo tin', 'job' => $job, 'categories' => $this->jobs->categories(),
        ]);
    }

    private function persist(Request $request, ?int $id): Response
    {
        // Chỉ luồng tạo mới cần chặn gửi lặp; cập nhật lặp lại không sinh thêm tin.
        $formToken = $request->input('_form_token');
        if ($id === null && FormOnce::isUsed($formToken)) {
            return $this->redirectWith('/hr/jobs', 'info', 'Tin này đã được lưu trước đó, không tạo thêm bản mới.');
        }

        try {
            if ($id === null && !FormOnce::isValid($formToken)) {
                throw new ValidationException([], 'Biểu mẫu không hợp lệ hoặc đã cũ. Vui lòng bấm "Lưu tin" lại.');
            }
            $this->jobs->save($id, $this->companyId(), $this->userId(), $request->all());
            if ($id === null) {
                FormOnce::markUsed($formToken);
            }
        } catch (ValidationException $e) {
            return $this->backWithErrors($id ? "/hr/jobs/$id/edit" : '/hr/jobs/create', $e, $request);
        } catch (ServiceException $e) {
            return $this->redirectWith('/hr/jobs', 'error', $e->getMessage());
        }

        return $this->redirectWith('/hr/jobs', 'success', $id ? 'Đã lưu tin.' : 'Đã tạo bản nháp. Bấm "Đăng tin" để công khai.');
    }
}
