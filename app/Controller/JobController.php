<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Job;
use App\Service\JobSearchService;
use Core\Auth;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Core\Session;

final class JobController extends Controller
{
    private const FILTER_SESSION_KEY = 'job_filters';

    public function __construct(private readonly JobSearchService $search = new JobSearchService())
    {
    }

    /**
     * Danh sách và bộ lọc việc làm.
     * Ghi nhớ bộ lọc: tiêu chí đã tìm được lưu trong Session; khi quay lại trang danh sách
     * không kèm tham số lọc, hệ thống khôi phục bộ lọc đã lưu (tới khi người dùng xóa bộ lọc).
     */
    public function index(Request $request): Response
    {
        if ($request->query('reset') === '1') {
            Session::forget(self::FILTER_SESSION_KEY);

            return $this->redirect('/');
        }

        $query = $request->allQuery();
        if (JobSearchService::hasFilterInput($query)) {
            $filters = JobSearchService::normalizeFilters($query);
            if ($filters === []) {
                Session::forget(self::FILTER_SESSION_KEY);
            } else {
                Session::put(self::FILTER_SESSION_KEY, $filters);
            }
            $restored = false;
        } else {
            $saved = Session::get(self::FILTER_SESSION_KEY, []);
            $filters = is_array($saved) ? JobSearchService::normalizeFilters(array_map('strval', $saved)) : [];
            // Chuyển hướng để URL phản ánh bộ lọc đang áp dụng (chia sẻ, tải lại, nút Back đều đúng).
            if ($filters !== []) {
                return $this->redirect('/', $filters + ['page' => $request->query('page') ?: null, 'restored' => 1]);
            }
            $restored = false;
        }
        $restored = $restored || $request->query('restored') === '1';

        $candidateId = Auth::hasRole('candidate') ? $this->userId() : null;
        $result = $this->search->search($filters, (int) $request->query('page', '1'), $candidateId);

        return $this->view('home/index', [
            'title' => 'Tìm việc làm',
            'filters' => $filters,
            'restored' => $restored && $filters !== [],
            'result' => $result,
            'categories' => $this->search->categories(),
            'locations' => $this->search->locations(),
            'levels' => Job::LEVELS,
            'types' => Job::EMPLOYMENT_TYPES,
            'fullFooter' => true,
        ]);
    }

    public function show(Request $request): Response
    {
        $candidateId = Auth::hasRole('candidate') ? $this->userId() : null;
        $detail = $this->search->detail($this->intParam($request), $candidateId);
        if ($detail === null) {
            throw new HttpException(404);
        }

        return $this->view('jobs/show', $detail + ['title' => $detail['job']['title']]);
    }
}
