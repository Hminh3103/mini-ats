<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AdminJobService;
use Core\HttpException;
use Core\Request;
use Core\Response;

final class AdminJobController extends ManageController
{
    public function __construct(private readonly AdminJobService $jobs = new AdminJobService())
    {
    }

    public function index(Request $request): Response
    {
        $result = $this->jobs->list(
            $request->query('q'),
            (int) $request->query('company'),
            $request->query('status'),
            (int) $request->query('page', '1'),
        );

        return $this->view('manage/admin-jobs', $result + ['title' => 'Giám sát tin tuyển dụng']);
    }

    public function show(Request $request): Response
    {
        $job = $this->jobs->find($this->intParam($request)) ?? throw new HttpException(404);

        return $this->view('manage/admin-job', ['title' => $job['title'], 'job' => $job]);
    }

    public function close(Request $request): Response
    {
        return $this->act($request, '/admin/jobs', 'Đã đóng tin.', fn () => $this->jobs->close($this->intParam($request)));
    }
}
