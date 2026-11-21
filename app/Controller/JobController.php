<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\JobService;
use Core\Request;
use Core\View;
use PDOException;

final class JobController
{
    public function __construct(private readonly JobService $jobs = new JobService())
    {
    }

    public function dashboard(Request $request): void
    {
        $jobs = $this->loadJobs();
        View::render('jobs/dashboard', 'Tổng quan tuyển dụng', [
            'jobs' => $jobs === null ? null : array_slice($jobs, 0, 5),
            'counts' => array_count_values(array_column($jobs ?? [], 'status')),
            'statuses' => JobService::STATUSES,
            'section' => 'home',
        ]);
    }

    public function index(Request $request): void
    {
        session_start();
        if (array_key_exists('q', $request->query) || array_key_exists('status', $request->query)) {
            $_SESSION['job_filters'] = $this->jobs->filters($request->query);
        }
        $filters = $_SESSION['job_filters'] ?? $this->jobs->filters([]);
        $notice = $_SESSION['job_notice'] ?? null;
        unset($_SESSION['job_notice']);
        session_write_close();

        View::render('jobs/index', 'Tin tuyển dụng', [
            'jobs' => $this->loadJobs($filters['q'], $filters['status']),
            'filters' => $filters,
            'notice' => $notice,
            'statuses' => JobService::STATUSES,
            'section' => 'jobs',
        ]);
    }

    public function create(Request $request): void
    {
        $this->renderForm();
    }

    public function store(Request $request): void
    {
        session_start(['read_and_close' => true]);
        $token = $request->body['_token'] ?? null;
        if (!is_string($token) || !isset($_SESSION['job_form_token'])
            || !hash_equals($_SESSION['job_form_token'], $token)) {
            http_response_code(403);
            $this->renderForm(message: 'Biểu mẫu không hợp lệ. Vui lòng nhập lại và gửi biểu mẫu mới.');
            return;
        }
        [$job, $errors] = $this->jobs->create($request->body);
        if ($errors !== []) {
            http_response_code(422);
            $this->renderForm($job, $errors);
            return;
        }

        session_start();
        $_SESSION['job_notice'] = 'Đã lưu vị trí tuyển dụng.';
        unset($_SESSION['job_filters']);
        session_write_close();
        header('Location: ' . app_path('/jobs'), true, 303);
    }

    private function loadJobs(string $keyword = '', string $status = ''): ?array
    {
        try {
            return $this->jobs->listJobs($keyword, $status);
        } catch (PDOException $exception) {
            error_log($exception->getMessage());
            http_response_code(503);
            return null;
        }
    }

    private function renderForm(array $job = [], array $errors = [], string $message = ''): void
    {
        session_start();
        $token = $_SESSION['job_form_token'] ??= bin2hex(random_bytes(32));
        session_write_close();

        View::render('jobs/create', 'Thêm vị trí tuyển dụng', [
            'job' => $job,
            'errors' => $errors,
            'statuses' => JobService::STATUSES,
            'token' => $token,
            'section' => 'jobs',
            'message' => $message,
        ]);
    }
}
