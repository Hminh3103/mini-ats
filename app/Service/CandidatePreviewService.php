<?php
declare(strict_types=1);

namespace App\Service;

final class CandidatePreviewService
{
    private const JOBS = [
        ['Chuyên viên thiết kế sản phẩm', 'Studio Mộc', 'SM', 'TP. Hồ Chí Minh', 'Thiết kế', '20–28 triệu', 'Thiết kế luồng sử dụng, xây dựng mẫu thử và phối hợp với nhóm phát triển sản phẩm.'],
        ['Lập trình viên PHP', 'Northstar', 'NS', 'Hà Nội', 'Công nghệ', '18–26 triệu', 'Phát triển tính năng web, tối ưu truy vấn và phối hợp kiểm thử trước khi phát hành.'],
        ['Chuyên viên nội dung', 'Bản Tin', 'BT', 'Đà Nẵng', 'Marketing', '12–16 triệu', 'Lập kế hoạch nội dung, biên tập bài viết và theo dõi hiệu quả các kênh truyền thông.'],
        ['Chuyên viên phân tích dữ liệu', 'Lumen Lab', 'LL', 'TP. Hồ Chí Minh', 'Công nghệ', '21–29 triệu', 'Xây dựng báo cáo, kiểm tra chất lượng dữ liệu và phân tích các chỉ số sản phẩm.'],
        ['Thiết kế giao diện', 'Studio Mộc', 'SM', 'TP. Hồ Chí Minh', 'Thiết kế', '18–24 triệu', 'Thiết kế giao diện web và ứng dụng, đồng thời duy trì hệ thống thiết kế.'],
        ['Chuyên viên tuyển dụng', 'Cầu Nối', 'CN', 'Hà Nội', 'Nhân sự', '14–20 triệu', 'Tìm kiếm ứng viên, sắp xếp phỏng vấn và theo dõi tiến độ tuyển dụng.'],
    ];

    public function search(array $query): array
    {
        $locations = array_unique(array_column(self::JOBS, 3));
        $fields = array_unique(array_column(self::JOBS, 4));
        $keyword = is_string($query['q'] ?? null) ? trim($query['q']) : '';
        $keyword = preg_match('/\A.{0,150}\z/us', $keyword) === 1 ? $keyword : '';
        $location = in_array($query['location'] ?? '', $locations, true) ? $query['location'] : '';
        $field = in_array($query['field'] ?? '', $fields, true) ? $query['field'] : '';
        $pattern = '/' . preg_quote($keyword, '/') . '/iu';
        $jobs = array_filter(self::JOBS, static function (array $job) use ($keyword, $pattern, $location, $field): bool {
            [$title, $company, , $jobLocation, $jobField] = $job;

            return ($keyword === '' || preg_match($pattern, "$title $company") === 1)
                && ($location === '' || $location === $jobLocation)
                && ($field === '' || $field === $jobField);
        });

        return [
            'jobs' => $jobs,
            'locations' => $locations,
            'fields' => $fields,
            'filters' => ['q' => $keyword, 'location' => $location, 'field' => $field],
            'filtered' => $keyword !== '' || $location !== '' || $field !== '',
        ];
    }
}
