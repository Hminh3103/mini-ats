<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Job;
use App\Model\JobCategory;
use Core\Paginator;

/**
 * Nghiệp vụ tìm kiếm việc làm công khai cho trang chủ.
 * Không phụ thuộc HTTP, session hay HTML.
 */
final class JobService
{
    public const PER_PAGE = 9;
    public const KEYWORD_MAX_LENGTH = 100;
    public const LOCATION_MAX_LENGTH = 100;

    public function __construct(
        private readonly Job $jobs = new Job(),
        private readonly JobCategory $categories = new JobCategory(),
    ) {
    }

    /**
     * Chuẩn hoá tham số bộ lọc thô (thường lấy từ query string).
     * Giá trị không hợp lệ bị bỏ qua thay vì báo lỗi, vì đây là bộ lọc tìm kiếm.
     *
     * @param array<string, mixed> $input
     * @return array{category_id: ?int, location: ?string, keyword: ?string, page: int}
     */
    public static function normalizeFilters(array $input): array
    {
        $categoryId = filter_var($input['category'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        $location = self::cleanText($input['location'] ?? null, self::LOCATION_MAX_LENGTH);
        $keyword = self::cleanText($input['q'] ?? null, self::KEYWORD_MAX_LENGTH);

        $page = filter_var($input['page'] ?? null, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);

        return [
            'category_id' => $categoryId === false ? null : $categoryId,
            'location'    => $location,
            'keyword'     => $keyword,
            'page'        => $page === false ? 1 : $page,
        ];
    }

    /**
     * Tìm tin công khai và tính phân trang.
     *
     * Tổng số luôn được đếm lại theo bộ lọc hiện tại, nên khi bộ lọc hoặc cỡ trang đổi,
     * Paginator tính lại tổng số trang và kẹp trang hiện tại.
     *
     * @param array{category_id: ?int, location: ?string, keyword: ?string, page: int} $filters
     * @return array{items: list<array<string, mixed>>, pagination: Paginator}
     */
    public function searchPublic(array $filters, int $perPage = self::PER_PAGE): array
    {
        $pagination = new Paginator($this->jobs->countPublic($filters), $perPage, $filters['page']);

        $items = $pagination->total > 0
            ? $this->jobs->searchPublic($filters, $pagination->perPage, $pagination->offset())
            : [];

        foreach ($items as &$item) {
            $item['salary_text'] = self::formatSalary(
                $item['salary_min'] !== null ? (int) $item['salary_min'] : null,
                $item['salary_max'] !== null ? (int) $item['salary_max'] : null,
            );
        }
        unset($item);

        return ['items' => $items, 'pagination' => $pagination];
    }

    /**
     * Dữ liệu cho các dropdown bộ lọc.
     *
     * @return array{categories: list<array<string, mixed>>, locations: list<string>}
     */
    public function filterOptions(): array
    {
        return [
            'categories' => $this->categories->all(),
            'locations'  => $this->jobs->publicLocations(),
        ];
    }

    /**
     * Mức lương (VND/tháng) dạng chữ. Cả hai NULL = thỏa thuận.
     */
    public static function formatSalary(?int $min, ?int $max): string
    {
        if ($min === null && $max === null) {
            return 'Thỏa thuận';
        }
        if ($min !== null && $max !== null) {
            return $min === $max
                ? self::millions($min) . ' triệu'
                : self::millions($min) . ' – ' . self::millions($max) . ' triệu';
        }
        if ($min !== null) {
            return 'Từ ' . self::millions($min) . ' triệu';
        }

        return 'Đến ' . self::millions((int) $max) . ' triệu';
    }

    private static function millions(int $vnd): string
    {
        $value = $vnd / 1_000_000;

        return rtrim(rtrim(number_format($value, 1, ',', '.'), '0'), ',');
    }

    private static function cleanText(mixed $value, int $maxLength): ?string
    {
        if (!is_string($value)) {
            return null;
        }

        $value = trim(preg_replace('/\s+/u', ' ', $value) ?? '');
        if ($value === '') {
            return null;
        }

        return mb_substr($value, 0, $maxLength);
    }
}
