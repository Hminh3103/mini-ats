<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\CandidatePreviewService;
use Core\Request;
use Core\View;

final class PreviewController
{
    public function __construct(private readonly CandidatePreviewService $candidateJobs = new CandidatePreviewService())
    {
    }

    public function candidate(Request $request): void
    {
        View::render('preview/candidate', 'Tìm việc làm', [
            'section' => 'candidate',
            ...$this->candidateJobs->search($request->query),
        ]);
    }

    public function recruitment(Request $request): void
    {
        $this->render('recruitment', 'Hồ sơ & phỏng vấn');
    }

    public function company(Request $request): void
    {
        $this->render('company', 'Hồ sơ công ty');
    }

    public function admin(Request $request): void
    {
        $this->render('admin', 'Quản trị hệ thống');
    }

    public function account(Request $request): void
    {
        $this->render('account', 'Tài khoản');
    }

    private function render(string $section, string $title): void
    {
        View::render('preview/index', $title, ['section' => $section]);
    }
}
