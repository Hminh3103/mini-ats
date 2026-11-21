<?php
declare(strict_types=1);

namespace App\Service;

use App\Model\Job;

final class JobService
{
    public const STATUSES = [
        'draft' => 'Bản nháp',
        'open' => 'Đang tuyển',
        'closed' => 'Đã đóng',
    ];

    public function __construct(private readonly Job $jobs = new Job())
    {
    }

    public function filters(array $input): array
    {
        $keyword = is_string($input['q'] ?? null) ? trim($input['q']) : '';
        $status = $input['status'] ?? '';

        return [
            'q' => preg_match('/\A.{0,150}\z/us', $keyword) === 1 ? $keyword : '',
            'status' => is_string($status) && isset(self::STATUSES[$status]) ? $status : '',
        ];
    }

    public function listJobs(string $keyword = '', string $status = ''): array
    {
        return $this->jobs->all($keyword, $status);
    }

    public function create(array $input): array
    {
        $job = [];
        $errors = [];
        foreach (['title', 'department', 'location', 'status', 'description'] as $field) {
            $value = $input[$field] ?? '';
            $job[$field] = is_string($value) ? trim($value) : '';
            if (!is_string($value) || preg_match('//u', $job[$field]) !== 1) {
                $errors[$field] = 'Giá trị không hợp lệ.';
                $job[$field] = '';
            }
        }

        foreach (['title' => 150, 'department' => 100, 'location' => 100] as $field => $limit) {
            if (preg_match('/\A.{0,' . $limit . '}\z/us', $job[$field]) !== 1) {
                $errors[$field] = "Tối đa $limit ký tự.";
            }
        }
        if ($job['title'] === '') {
            $errors['title'] ??= 'Vui lòng nhập tên vị trí.';
        }
        if (!isset(self::STATUSES[$job['status']])) {
            $errors['status'] = 'Vui lòng chọn trạng thái hợp lệ.';
        }
        if (strlen($job['description']) > 65535) {
            $errors['description'] = 'Mô tả vượt quá dung lượng cho phép.';
        }
        if ($errors === []) {
            $this->jobs->create($job);
        }

        return [$job, $errors];
    }
}
