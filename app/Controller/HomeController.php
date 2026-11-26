<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\JobService;
use Core\Paginator;
use Core\Request;
use Core\View;
use PDOException;

/**
 * Trang chủ: bộ lọc và danh sách việc làm công khai.
 */
final class HomeController
{
    public function __construct(private readonly JobService $jobService = new JobService())
    {
    }

    public function index(Request $request): void
    {
        $filters = JobService::normalizeFilters([
            'category' => $request->query('category'),
            'location' => $request->query('location'),
            'q'        => $request->query('q'),
            'page'     => $request->query('page'),
        ]);

        $options = ['categories' => [], 'locations' => []];
        $result = ['items' => [], 'pagination' => new Paginator(0, JobService::PER_PAGE)];
        $error = null;

        try {
            $options = $this->jobService->filterOptions();
            $result = $this->jobService->searchPublic($filters);
        } catch (PDOException $e) {
            error_log('[HomeController] ' . $e->getMessage());
            http_response_code(503);
            $error = 'Không thể tải danh sách việc làm lúc này. Vui lòng thử lại sau.';
        }

        echo View::render('home/index', [
            'title'      => 'Tìm việc làm',
            'activeNav'  => 'home',
            'filters'    => $filters,
            'categories' => $options['categories'],
            'locations'  => $options['locations'],
            'jobs'       => $result['items'],
            'pagination' => $result['pagination'],
            'error'      => $error,
        ]);
    }
}
