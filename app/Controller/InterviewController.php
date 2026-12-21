<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\InsightService;
use Core\Request;
use Core\Response;

final class InterviewController extends ManageController
{
    public function __construct(private readonly InsightService $insight = new InsightService())
    {
    }

    public function recruiter(Request $request): Response
    {
        $status = $request->query('status');

        return $this->view('manage/interviews', [
            'title' => 'Lịch phỏng vấn', 'recruiter' => true, 'status' => $status,
            'interviews' => $this->insight->companyInterviews($this->companyId(), $status),
        ]);
    }

    public function candidate(Request $request): Response
    {
        return $this->view('manage/interviews', [
            'title' => 'Lịch phỏng vấn của tôi', 'recruiter' => false, 'status' => '',
            'interviews' => $this->insight->candidateInterviews($this->userId()),
        ]);
    }

    public function createHint(Request $request): Response
    {
        return $this->redirectWith('/hr/applications', 'info', 'Chọn một hồ sơ để đặt lịch phỏng vấn.');
    }
}
