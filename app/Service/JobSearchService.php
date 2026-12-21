<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Application;
use App\Model\Company;
use App\Model\FavoriteJob;
use App\Model\Job;
use App\Model\JobCategory;

final class JobSearchService
{
    public const FILTER_KEYS = ['q', 'category', 'location', 'level', 'type'];
    public const PER_PAGE = 12;
    public const KEYWORD_MAX = 100;

    public function __construct(
        private readonly Job $jobs = new Job(),
        private readonly JobCategory $categories = new JobCategory(),
        private readonly FavoriteJob $favorites = new FavoriteJob(),
        private readonly Application $applications = new Application(),
        private readonly Company $companies = new Company(),
    ) {
    }

    /**
     * Chuẩn hóa tiêu chí lọc từ query string: bỏ giá trị rỗng hoặc không hợp lệ,
     * để dữ liệu lưu vào Session và đưa vào truy vấn luôn sạch.
     *
     * @return array{q?: string, category?: int, location?: string, level?: string, type?: string}
     */
    public static function normalizeFilters(array $input): array
    {
        $filters = [];

        $q = is_string($input['q'] ?? null) ? trim((string) preg_replace('/\s+/u', ' ', $input['q'])) : '';
        if ($q !== '') {
            $filters['q'] = mb_substr($q, 0, self::KEYWORD_MAX);
        }

        $category = $input['category'] ?? '';
        if (is_string($category) && ctype_digit($category) && (int) $category > 0) {
            $filters['category'] = (int) $category;
        }

        $location = is_string($input['location'] ?? null) ? trim($input['location']) : '';
        if ($location !== '' && mb_strlen($location) <= 100) {
            $filters['location'] = $location;
        }

        $level = $input['level'] ?? '';
        if (is_string($level) && array_key_exists($level, Job::LEVELS)) {
            $filters['level'] = $level;
        }

        $type = $input['type'] ?? '';
        if (is_string($type) && array_key_exists($type, Job::EMPLOYMENT_TYPES)) {
            $filters['type'] = $type;
        }

        return $filters;
    }

    /** Query string có chứa ít nhất một tham số lọc (kể cả rỗng) hay không. */
    public static function hasFilterInput(array $query): bool
    {
        foreach (self::FILTER_KEYS as $key) {
            if (array_key_exists($key, $query)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Tìm tin theo bộ lọc; với ứng viên đánh dấu thêm tin đã lưu / đã nộp.
     *
     * @return array{items: array, total: int, page: int, pages: int, saved: array, applied: array}
     */
    public function search(array $filters, int $page, ?int $candidateId = null): array
    {
        $total = null;
        $page = max(1, $page);
        $result = $this->jobs->searchVisible($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        $total = $result['total'];
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        if ($page > $pages) {
            $page = $pages;
            $result = $this->jobs->searchVisible($filters, self::PER_PAGE, ($page - 1) * self::PER_PAGE);
        }

        $ids = array_column($result['items'], 'id');

        return [
            'items' => $result['items'],
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'saved' => $candidateId ? $this->favorites->savedAmong($candidateId, $ids) : [],
            'applied' => $candidateId ? $this->applications->appliedJobIds($candidateId, $ids) : [],
        ];
    }

    public function categories(): array
    {
        return $this->categories->all();
    }

    public function locations(): array
    {
        return $this->jobs->visibleLocations();
    }

    /**
     * Trang công ty công khai: thông tin công ty kèm các tin đang tuyển;
     * với ứng viên đánh dấu thêm tin đã nộp hồ sơ.
     *
     * @return array{company: array, jobs: array, applied: array}|null
     */
    public function companyPage(int $companyId, ?int $candidateId = null): ?array
    {
        $company = $this->companies->findActive($companyId);
        if ($company === null) {
            return null;
        }
        $jobs = $this->jobs->visibleForCompany($companyId);

        return [
            'company' => $company,
            'jobs' => $jobs,
            'applied' => $candidateId ? $this->applications->appliedJobIds($candidateId, array_column($jobs, 'id')) : [],
        ];
    }

    /** Chi tiết tin công khai (tăng lượt xem) kèm trạng thái lưu/nộp của ứng viên. */
    public function detail(int $jobId, ?int $candidateId = null): ?array
    {
        $job = $this->jobs->findVisible($jobId);
        if ($job === null) {
            return null;
        }
        $this->jobs->incrementViews($jobId);
        $job['view_count'] = (int) $job['view_count'] + 1;

        return [
            'job' => $job,
            'similar' => $this->jobs->similarVisible($job),
            'saved' => $candidateId ? $this->favorites->exists($candidateId, $jobId) : false,
            'application_id' => $candidateId ? $this->applications->findIdByJobAndCandidate($jobId, $candidateId) : null,
        ];
    }
}
