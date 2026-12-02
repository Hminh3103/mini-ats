<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\ApplicationService;
use App\Service\CvService;
use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Core\Session;
use Core\Storage;

final class ApplicationController extends Controller
{
    public function __construct(private readonly ApplicationService $applications = new ApplicationService())
    {
    }

    public function create(Request $request): Response
    {
        $jobId = $this->intParam($request);
        try {
            $data = $this->applications->prepareApply($jobId, $this->userId());
        } catch (ServiceException $e) {
            return $this->redirectWith('/', 'error', $e->getMessage());
        }

        if ($data['application_id'] !== null) {
            return $this->redirectWith(
                '/candidate/applications/' . $data['application_id'],
                'info',
                'Bạn đã ứng tuyển vị trí này. Dưới đây là hồ sơ đã gửi.',
            );
        }

        return $this->view('candidate/apply', $data + ['title' => 'Ứng tuyển ' . $data['job']['title']]);
    }

    public function store(Request $request): Response
    {
        $jobId = $this->intParam($request);
        try {
            $applicationId = $this->applications->apply(
                $jobId,
                $this->userId(),
                (int) $request->input('cv_id'),
                $request->input('cover_letter'),
            );
        } catch (ValidationException $e) {
            return $this->backWithErrors("/jobs/$jobId/apply", $e, $request);
        } catch (ServiceException $e) {
            return $this->redirectWith("/jobs/$jobId", 'error', $e->getMessage());
        }

        return $this->redirectWith(
            '/candidate/applications/' . $applicationId,
            'success',
            'Nộp hồ sơ thành công! Nhà tuyển dụng sẽ liên hệ khi có kết quả.',
        );
    }

    public function index(Request $request): Response
    {
        $result = $this->applications->listForCandidate(
            $this->userId(),
            $request->query('status'),
            (int) $request->query('page', '1'),
        );

        return $this->view('candidate/applications', $result + ['title' => 'Hồ sơ ứng tuyển']);
    }

    public function show(Request $request): Response
    {
        $detail = $this->applications->detailForCandidate($this->intParam($request), $this->userId());
        // Hồ sơ của người khác trả 404 thay vì 403 để không tiết lộ hồ sơ đó có tồn tại.
        if ($detail === null) {
            throw new HttpException(404);
        }

        return $this->view('candidate/application-show', $detail + ['title' => 'Chi tiết hồ sơ ứng tuyển']);
    }

    public function downloadCv(Request $request): Response
    {
        $application = $this->applications->submittedCv($this->intParam($request), $this->userId());
        if ($application === null) {
            throw new HttpException(404);
        }
        $extension = strtolower(pathinfo($application['cv_file_path'], PATHINFO_EXTENSION));

        return Response::download(
            Storage::path($application['cv_file_path']),
            $application['cv_original_name'],
            CvService::CANONICAL_MIME[$extension] ?? 'application/octet-stream',
        );
    }

    public function withdraw(Request $request): Response
    {
        $id = $this->intParam($request);
        $back = Request::safePath($request->input('return'), '/candidate/applications/' . $id);
        try {
            $this->applications->withdraw($id, $this->userId(), $request->input('note'));
        } catch (ValidationException $e) {
            Session::flash('error', $e->errors['note'] ?? $e->getMessage());

            return $this->redirect($back);
        } catch (ServiceException $e) {
            return $this->redirectWith($back, 'error', $e->getMessage());
        }

        return $this->redirectWith($back, 'success', 'Đã rút hồ sơ ứng tuyển. Nhà tuyển dụng đã được thông báo.');
    }
}
