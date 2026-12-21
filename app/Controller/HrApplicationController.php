<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\CvService;
use App\Service\RecruitmentService;
use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\Auth;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Core\Storage;

final class HrApplicationController extends Controller
{
    public function __construct(private readonly RecruitmentService $recruitment = new RecruitmentService())
    {
    }

    public function index(Request $request): Response
    {
        $result = $this->recruitment->list(
            $this->companyId(),
            $request->query('status'),
            (int) $request->query('page', '1'),
            (int) $request->query('job'),
            $request->query('q'),
        );

        return $this->view('hr/applications-index', $result + ['title' => 'Hồ sơ ứng tuyển']);
    }

    public function show(Request $request): Response
    {
        $detail = $this->recruitment->detail($this->intParam($request), $this->companyId())
            ?? throw new HttpException(404);

        return $this->view('hr/application-show', $detail + ['title' => 'Chi tiết hồ sơ']);
    }

    public function downloadCv(Request $request): Response
    {
        $application = $this->recruitment->submittedCv($this->intParam($request), $this->companyId())
            ?? throw new HttpException(404);
        $extension = strtolower(pathinfo($application['cv_file_path'], PATHINFO_EXTENSION));

        return Response::download(
            Storage::path($application['cv_file_path']),
            $application['cv_original_name'],
            CvService::CANONICAL_MIME[$extension] ?? 'application/octet-stream',
        );
    }

    public function updateStatus(Request $request): Response
    {
        return $this->act($request, 'Đã cập nhật trạng thái.', fn (int $id) => $this->recruitment->changeStatus(
            $id, $this->companyId(), $this->userId(), $request->input('status'),
        ));
    }

    public function schedule(Request $request): Response
    {
        return $this->act($request, 'Đã đặt lịch phỏng vấn.', fn (int $id) => $this->recruitment->schedule(
            $id, $this->companyId(), $this->userId(), $request->all(),
        ));
    }

    public function complete(Request $request): Response
    {
        return $this->act($request, 'Đã lưu kết quả phỏng vấn.', fn (int $id) => $this->recruitment->complete(
            $id, $this->companyId(), (int) $request->input('interview_id'),
            $request->input('result'), $request->input('feedback'),
        ));
    }

    public function reschedule(Request $request): Response
    {
        return $this->act($request, 'Đã đổi lịch phỏng vấn.', fn (int $id) => $this->recruitment->reschedule(
            $id, $this->companyId(), (int) $request->input('interview_id'), $request->all(),
        ));
    }

    public function cancel(Request $request): Response
    {
        return $this->act($request, 'Đã hủy lịch phỏng vấn.', fn (int $id) => $this->recruitment->cancel(
            $id, $this->companyId(), (int) $request->input('interview_id'),
        ));
    }

    private function act(Request $request, string $success, callable $action): Response
    {
        $id = $this->intParam($request);
        $back = '/hr/applications/' . $id;
        try {
            $action($id);
        } catch (ValidationException $e) {
            return $this->backWithErrors($back, $e, $request);
        } catch (ServiceException $e) {
            return $this->redirectWith($back, 'error', $e->getMessage());
        }

        return $this->redirectWith($back, 'success', $success);
    }

    /** Lấy công ty từ tài khoản đăng nhập, không bao giờ từ request. */
    private function companyId(): int
    {
        return (int) (Auth::user()['company_id'] ?? 0);
    }
}
