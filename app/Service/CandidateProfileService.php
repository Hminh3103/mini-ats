<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\CandidateProfile;
use App\Model\User;
use Core\Database;

final class CandidateProfileService
{
    public const GENDERS = ['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Khác'];

    public function __construct(
        private readonly CandidateProfile $profiles = new CandidateProfile(),
        private readonly User $users = new User(),
    ) {
    }

    /**
     * Kiểm tra dữ liệu hồ sơ ứng viên (không cần DB). $today để test được quy tắc ngày sinh.
     *
     * @return array{0: array<string, string>, 1: array} [lỗi, dữ liệu đã chuẩn hóa]
     */
    public static function validate(array $input, ?string $today = null): array
    {
        $data = [
            'full_name' => self::cleanLine($input['full_name'] ?? ''),
            'phone' => self::cleanLine($input['phone'] ?? ''),
            'date_of_birth' => self::cleanLine($input['date_of_birth'] ?? ''),
            'gender' => self::cleanLine($input['gender'] ?? ''),
            'headline' => self::cleanLine($input['headline'] ?? ''),
            'address' => self::cleanLine($input['address'] ?? ''),
            'summary' => self::cleanMultiline($input['summary'] ?? ''),
        ];

        $errors = [];
        if ($data['full_name'] === '') {
            $errors['full_name'] = 'Vui lòng nhập họ và tên.';
        } elseif (mb_strlen($data['full_name']) > 150) {
            $errors['full_name'] = 'Họ và tên tối đa 150 ký tự.';
        }
        // Cùng quy tắc với số điện thoại lúc đăng ký / hồ sơ công ty.
        if ($data['phone'] !== '' && !preg_match('/^[0-9+().\s-]{8,30}$/', $data['phone'])) {
            $errors['phone'] = 'Số điện thoại không hợp lệ.';
        }
        if ($data['date_of_birth'] !== '') {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $data['date_of_birth']);
            $today ??= date('Y-m-d');
            if ($date === false || $date->format('Y-m-d') !== $data['date_of_birth']) {
                $errors['date_of_birth'] = 'Ngày sinh không hợp lệ.';
            } elseif ($data['date_of_birth'] > $today || $data['date_of_birth'] < '1900-01-01') {
                // Ngày sinh ở tương lai hoặc quá xa là lỗi nhập liệu, không phải dữ liệu thật.
                $errors['date_of_birth'] = 'Ngày sinh phải nằm trong khoảng từ năm 1900 đến hôm nay.';
            }
        }
        if ($data['gender'] !== '' && !isset(self::GENDERS[$data['gender']])) {
            $errors['gender'] = 'Giới tính không hợp lệ.';
        }
        if (mb_strlen($data['headline']) > 150) {
            $errors['headline'] = 'Chức danh mong muốn tối đa 150 ký tự.';
        }
        if (mb_strlen($data['address']) > 255) {
            $errors['address'] = 'Địa chỉ tối đa 255 ký tự.';
        }
        if (mb_strlen($data['summary']) > 2000) {
            $errors['summary'] = 'Giới thiệu bản thân tối đa 2000 ký tự.';
        }

        return [$errors, $data];
    }

    public function find(int $userId): ?array
    {
        return $this->profiles->findWithUser($userId);
    }

    public function update(int $userId, array $input): void
    {
        [$errors, $data] = self::validate($input);
        if ($errors) {
            throw new ValidationException($errors);
        }

        // Trường bỏ trống lưu NULL để phân biệt "chưa khai báo" với chuỗi rỗng.
        $data = array_map(static fn (string $value): ?string => $value === '' ? null : $value, $data);

        // Họ tên/SĐT nằm ở users, phần còn lại ở candidate_profiles: ghi cùng transaction để không lệch nhau.
        Database::transaction(function () use ($userId, $data): void {
            $this->users->updateContact($userId, (string) $data['full_name'], $data['phone']);
            $this->profiles->save($userId, $data);
        });
    }

    private static function cleanLine(mixed $value): string
    {
        return is_string($value) ? trim((string) preg_replace('/[\x00-\x1F\x7F]+|\s{2,}/u', ' ', $value)) : '';
    }

    /** Giữ xuống dòng cho phần giới thiệu, chỉ bỏ ký tự điều khiển khác. */
    private static function cleanMultiline(mixed $value): string
    {
        if (!is_string($value)) {
            return '';
        }
        $value = str_replace(["\r\n", "\r"], "\n", $value);

        return trim((string) preg_replace('/[\x00-\x09\x0B-\x1F\x7F]+/u', '', $value));
    }
}
