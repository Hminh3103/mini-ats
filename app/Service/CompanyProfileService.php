<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Company;
use Core\Database;
use Core\Storage;

final class CompanyProfileService
{
    public const COMPANY_SIZES = [
        'Dưới 50 nhân viên', '50 - 100 nhân viên', '100 - 200 nhân viên', 'Trên 200 nhân viên',
    ];

    /** Phần mở rộng lưu trữ => MIME thật mà finfo phải nhận diện được. */
    public const LOGO_TYPES = [
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'webp' => 'image/webp',
    ];

    /** Giới hạn kích thước ảnh để tránh ảnh quá lớn làm nặng trang danh sách việc làm. */
    public const LOGO_MAX_DIMENSION = 2000;
    public const LOGO_MIN_DIMENSION = 32;

    public function __construct(private readonly Company $companies = new Company())
    {
    }

    public static function logoMaxBytes(): int
    {
        return (int) config('app.uploads.logo_max_kb', 2048) * 1024;
    }

    /**
     * Kiểm tra dữ liệu hồ sơ công ty (không cần DB).
     *
     * @return array{0: array<string, string>, 1: array} [lỗi, dữ liệu đã chuẩn hóa]
     */
    public static function validateProfile(array $input): array
    {
        $data = [
            'name' => self::cleanLine($input['name'] ?? ''),
            'industry' => self::cleanLine($input['industry'] ?? ''),
            'company_size' => self::cleanLine($input['company_size'] ?? ''),
            'email' => mb_strtolower(self::cleanLine($input['email'] ?? '')),
            'phone' => self::cleanLine($input['phone'] ?? ''),
            'website' => self::cleanLine($input['website'] ?? ''),
            'address' => self::cleanLine($input['address'] ?? ''),
            'description' => self::cleanMultiline($input['description'] ?? ''),
        ];

        $errors = [];
        if ($data['name'] === '') {
            $errors['name'] = 'Vui lòng nhập tên công ty.';
        } elseif (mb_strlen($data['name']) > 150) {
            $errors['name'] = 'Tên công ty tối đa 150 ký tự.';
        }
        if ($data['industry'] !== '' && !in_array($data['industry'], AuthService::INDUSTRIES, true)) {
            $errors['industry'] = 'Lĩnh vực không hợp lệ.';
        }
        if ($data['company_size'] !== '' && !in_array($data['company_size'], self::COMPANY_SIZES, true)) {
            $errors['company_size'] = 'Quy mô không hợp lệ.';
        }
        if ($data['email'] !== '' && (mb_strlen($data['email']) > 190 || filter_var($data['email'], FILTER_VALIDATE_EMAIL) === false)) {
            $errors['email'] = 'Email liên hệ không hợp lệ.';
        }
        if ($data['phone'] !== '' && !preg_match('/^[0-9+().\s-]{8,30}$/', $data['phone'])) {
            $errors['phone'] = 'Số điện thoại không hợp lệ.';
        }
        // Chỉ nhận http/https để liên kết trên trang công khai không thể là javascript: hay data:.
        if ($data['website'] !== '' && (
            mb_strlen($data['website']) > 255
            || filter_var($data['website'], FILTER_VALIDATE_URL) === false
            || !preg_match('#^https?://#i', $data['website'])
        )) {
            $errors['website'] = 'Website phải là địa chỉ bắt đầu bằng http:// hoặc https://.';
        }
        if (mb_strlen($data['address']) > 255) {
            $errors['address'] = 'Địa chỉ tối đa 255 ký tự.';
        }
        if (mb_strlen($data['description']) > 5000) {
            $errors['description'] = 'Giới thiệu công ty tối đa 5000 ký tự.';
        }

        return [$errors, $data];
    }

    /**
     * Kiểm tra ảnh logo: lỗi upload, dung lượng, nội dung thật (finfo) và kích thước ảnh,
     * để không nhận tệp khác (vd: HTML, SVG chứa script) được đổi đuôi thành ảnh.
     * Trả về [null, null] khi người dùng không chọn ảnh mới.
     *
     * @return array{0: ?string, 1: ?array{tmp_name: string, extension: string}}
     */
    public static function inspectLogo(?array $file, int $maxBytes): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($file === null || $error === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        $limit = 'Ảnh logo vượt quá dung lượng cho phép (' . format_bytes($maxBytes) . ').';
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return [$limit, null];
        }
        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($error !== UPLOAD_ERR_OK || !is_file($tmp)) {
            return ['Tải ảnh lên không thành công, vui lòng thử lại.', null];
        }

        $size = (int) filesize($tmp);
        if ($size === 0) {
            return ['Tệp ảnh đang trống.', null];
        }
        if ($size > $maxBytes) {
            return [$limit, null];
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($tmp);
        $extension = array_search($mime, self::LOGO_TYPES, true);
        if ($extension === false) {
            return ['Chỉ chấp nhận ảnh PNG, JPG hoặc WEBP.', null];
        }

        $dimensions = @getimagesize($tmp);
        if ($dimensions === false) {
            return ['Tệp ảnh bị hỏng hoặc không đọc được.', null];
        }
        [$width, $height] = $dimensions;
        if ($width < self::LOGO_MIN_DIMENSION || $height < self::LOGO_MIN_DIMENSION) {
            return ['Ảnh logo phải có kích thước tối thiểu ' . self::LOGO_MIN_DIMENSION . '×' . self::LOGO_MIN_DIMENSION . ' px.', null];
        }
        if ($width > self::LOGO_MAX_DIMENSION || $height > self::LOGO_MAX_DIMENSION) {
            return ['Ảnh logo tối đa ' . self::LOGO_MAX_DIMENSION . '×' . self::LOGO_MAX_DIMENSION . ' px.', null];
        }

        return [null, ['tmp_name' => $tmp, 'extension' => $extension]];
    }

    public function find(int $companyId): ?array
    {
        return $this->companies->find($companyId);
    }

    /** Lưu hồ sơ và (nếu có) thay logo; $removeLogo = true để quay về logo chữ cái. */
    public function update(int $companyId, array $input, ?array $logoFile, bool $removeLogo): void
    {
        [$errors, $data] = self::validateProfile($input);
        [$logoError, $logo] = self::inspectLogo($logoFile, self::logoMaxBytes());
        if ($logoError !== null) {
            $errors['logo'] = $logoError;
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        // Lưu tệp trước transaction; nếu ghi DB lỗi thì xóa tệp mới để không để lại tệp mồ côi.
        $newPath = $logo !== null ? Storage::storeUploaded($logo['tmp_name'], 'logos', $logo['extension']) : null;
        try {
            $oldPath = Database::transaction(function () use ($companyId, $data, $newPath, $removeLogo): ?string {
                $current = $this->companies->lock($companyId);
                if ($current === null) {
                    throw new ServiceException('Không tìm thấy công ty.');
                }
                $nullable = static fn (string $value): ?string => $value === '' ? null : $value;
                $this->companies->updateProfile($companyId, ['name' => $data['name']] + array_map($nullable, $data));

                if ($newPath !== null || $removeLogo) {
                    $this->companies->updateLogo($companyId, $newPath);

                    return $current['logo_path'];
                }

                return null;
            });
        } catch (\Throwable $e) {
            if ($newPath !== null) {
                Storage::delete($newPath);
            }
            throw $e;
        }

        // Chỉ xóa logo cũ sau khi DB đã trỏ sang logo mới.
        if ($oldPath !== null && $oldPath !== '') {
            Storage::delete($oldPath);
        }
    }

    /** Đường dẫn logo đã lưu của công ty, hoặc null nếu chưa có / tệp đã mất. */
    public function logoPath(int $companyId): ?string
    {
        $path = $this->companies->logoPath($companyId);

        return $path !== null && Storage::exists($path) ? $path : null;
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
