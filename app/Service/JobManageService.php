<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Job;
use App\Model\JobCategory;
use App\Model\Management;

final class JobManageService
{
    public const STATUS_LABELS = ['draft' => 'Bản nháp', 'open' => 'Đang tuyển', 'closed' => 'Đã đóng'];

    public function __construct(
        private readonly Management $data = new Management(),
        private readonly JobCategory $categories = new JobCategory(),
    ) {
    }

    public function list(int $companyId, string $status): array
    {
        return $this->data->jobs($companyId, array_key_exists($status, self::STATUS_LABELS) ? $status : null);
    }

    public function find(int $id, int $companyId): ?array
    {
        return $this->data->job($id, $companyId);
    }

    public function categories(): array
    {
        return $this->categories->all();
    }

    /** @return array{0: array<string, string>, 1: array} */
    public static function validate(array $input, array $categoryIds): array
    {
        $text = static fn (string $k): string => is_string($input[$k] ?? null) ? trim($input[$k]) : '';
        $errors = [];
        $d = [];
        foreach (['title' => 150, 'department' => 100, 'location' => 100, 'description' => 5000, 'requirements' => 5000, 'benefits' => 5000] as $key => $max) {
            $value = $text($key);
            if (mb_strlen($value) > $max) {
                $errors[$key] = "Tối đa $max ký tự.";
            }
            $d[$key] = $value !== '' ? $value : null;
        }
        if ($d['title'] === null) {
            $errors['title'] = 'Vui lòng nhập tên vị trí.';
        }

        $category = $text('category_id');
        $d['category_id'] = $category === '' ? null : (int) $category;
        if ($d['category_id'] !== null && !in_array($d['category_id'], $categoryIds, true)) {
            $errors['category_id'] = 'Ngành nghề không hợp lệ.';
        }
        $level = $text('level');
        $d['level'] = $level !== '' ? $level : null;
        if ($d['level'] !== null && !array_key_exists($level, Job::LEVELS)) {
            $errors['level'] = 'Cấp bậc không hợp lệ.';
        }
        $d['employment_type'] = $text('employment_type');
        if (!array_key_exists($d['employment_type'], Job::EMPLOYMENT_TYPES)) {
            $errors['employment_type'] = 'Hình thức không hợp lệ.';
        }

        foreach (['salary_min', 'salary_max'] as $key) {
            $value = $text($key);
            $d[$key] = $value === '' ? null : (int) $value;
            if ($value !== '' && (!ctype_digit($value) || strlen($value) > 10 || (int) $value > 4294967295)) {
                $errors[$key] = 'Nhập số tiền VND, không có dấu chấm.';
            }
        }
        if ($d['salary_min'] !== null && $d['salary_max'] !== null && $d['salary_min'] > $d['salary_max']) {
            $errors['salary_max'] = 'Lương tối đa phải lớn hơn hoặc bằng lương tối thiểu.';
        }
        $vacancies = $text('vacancies');
        $d['vacancies'] = (int) $vacancies;
        if (!ctype_digit($vacancies) || $d['vacancies'] < 1 || $d['vacancies'] > 65535) {
            $errors['vacancies'] = 'Số lượng từ 1 đến 65535.';
        }
        $deadline = $text('deadline');
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $deadline);
        if ($deadline !== '' && ($date === false || $date->format('Y-m-d') !== $deadline)) {
            $errors['deadline'] = 'Ngày không hợp lệ.';
        }
        $d['deadline'] = $deadline !== '' ? $deadline : null;

        return [$errors, $d];
    }

    /** Điều kiện để tin được công khai. @return array<string, string> */
    public static function publishErrors(array $job): array
    {
        $errors = [];
        foreach (['location' => 'địa điểm', 'description' => 'mô tả công việc', 'requirements' => 'yêu cầu'] as $key => $label) {
            if (($job[$key] ?? '') === '') {
                $errors[$key] = "Cần nhập $label trước khi đăng tin.";
            }
        }
        if ($job['deadline'] !== null && $job['deadline'] < date('Y-m-d')) {
            $errors['deadline'] = 'Hạn nộp đã qua, hãy sửa trước khi đăng.';
        }

        return $errors;
    }

    /** Tạo mới (id = null) hoặc cập nhật; trả về id tin. */
    public function save(?int $id, int $companyId, int $userId, array $input): int
    {
        [$errors, $d] = self::validate($input, array_map('intval', array_column($this->categories(), 'id')));
        $job = $id === null ? null : ($this->find($id, $companyId) ?? throw new ServiceException('Không tìm thấy tin.'));
        if ($job !== null && $job['status'] === 'open') {
            $errors += self::publishErrors($d);
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        if ($id === null) {
            return $this->data->createJob($d + ['company_id' => $companyId, 'created_by' => $userId]);
        }
        $this->data->updateJob($id, $companyId, $d);

        return $id;
    }

    public function act(int $id, int $companyId, string $action): void
    {
        $job = $this->find($id, $companyId) ?? throw new ServiceException('Không tìm thấy tin.');
        if ($action === 'publish' && $job['status'] !== 'open') {
            $errors = self::publishErrors($job);
            if ($errors) {
                throw new ServiceException(implode(' ', $errors));
            }
            $this->data->publishJob($id);

            return;
        }
        $done = match ($action) {
            'close' => $this->data->closeJob($id, $companyId),
            'delete' => $this->data->deleteDraft($id, $companyId),
            default => false,
        };
        if (!$done) {
            throw new ServiceException('Không thực hiện được thao tác này với tin.');
        }
    }
}
