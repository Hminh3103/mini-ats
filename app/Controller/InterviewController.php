<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\RecruitmentService;
use Core\Request;
use Core\Response;

final class InterviewController extends ManageController
{
    public function __construct(private readonly RecruitmentService $recruitment = new RecruitmentService())
    {
    }

    public function recruiter(Request $request): Response
    {
        $status = $request->query('status');

        return $this->page('interviews/index', [
            'title' => 'Lịch phỏng vấn', 'recruiter' => true, 'status' => $status,
            'interviews' => $this->recruitment->companyInterviews($this->companyId(), $status),
        ]);
    }

    public function candidate(Request $request): Response
    {
        return $this->page('interviews/index', [
            'title' => 'Lịch phỏng vấn của tôi', 'recruiter' => false, 'status' => '',
            'interviews' => $this->recruitment->candidateInterviews($this->userId()),
        ]);
    }

    public function createHint(Request $request): Response
    {
        return $this->redirectWith('/hr/applications', 'info', 'Chọn một hồ sơ để đặt lịch phỏng vấn.');
    }
}
