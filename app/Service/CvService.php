<?php

declare(strict_types=1);

namespace App\Service;

use App\Model\Cv;
use Core\Database;
use Core\Storage;

final class CvService
{
    /** Phần mở rộng được phép => các MIME mà finfo có thể nhận diện cho loại đó. */
    public const ALLOWED_TYPES = [
        'pdf' => ['application/pdf'],
        'doc' => ['application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/vnd.ms-office'],
        'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip'],
    ];

    /** MIME chuẩn lưu vào DB và gửi khi tải xuống, theo phần mở rộng. */
    public const CANONICAL_MIME = [
        'pdf' => 'application/pdf',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];

    public function __construct(private readonly Cv $cvs = new Cv())
    {
    }

    public static function maxBytes(): int
    {
        return (int) config('app.uploads.cv_max_kb', 5120) * 1024;
    }

    public static function maxCount(): int
    {
        return (int) config('app.uploads.cv_max_count', 5);
    }

    /**
     * Kiểm tra tệp tải lên: lỗi upload, dung lượng, phần mở rộng và nội dung thật (finfo),
     * để không nhận tệp thực thi được đổi đuôi thành .pdf.
     *
     * @param array{name?: string, tmp_name?: string, error?: int, size?: int}|null $file
     * @return array{0: ?string, 1: ?array} [thông báo lỗi, thông tin tệp hợp lệ]
     */
    public static function inspectFile(?array $file, int $maxBytes): array
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($file === null || $error === UPLOAD_ERR_NO_FILE) {
            return ['Vui lòng chọn tệp CV.', null];
        }
        if ($error === UPLOAD_ERR_INI_SIZE || $error === UPLOAD_ERR_FORM_SIZE) {
            return ['Tệp CV vượt quá dung lượng cho phép (' . format_bytes($maxBytes) . ').', null];
        }
        if ($error !== UPLOAD_ERR_OK || !is_file((string) ($file['tmp_name'] ?? ''))) {
            return ['Tải tệp lên không thành công, vui lòng thử lại.', null];
        }

        $size = (int) filesize($file['tmp_name']);
        if ($size === 0) {
            return ['Tệp CV đang trống.', null];
        }
        if ($size > $maxBytes) {
            return ['Tệp CV vượt quá dung lượng cho phép (' . format_bytes($maxBytes) . ').', null];
        }

        $originalName = self::cleanFileName((string) ($file['name'] ?? ''));
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!isset(self::ALLOWED_TYPES[$extension])) {
            return ['Chỉ chấp nhận tệp PDF, DOC hoặc DOCX.', null];
        }

        $detected = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        if (!in_array($detected, self::ALLOWED_TYPES[$extension], true)) {
            return ['Nội dung tệp không đúng định dạng ' . strtoupper($extension) . '.', null];
        }

        return [null, [
            'tmp_name' => $file['tmp_name'],
            'extension' => $extension,
            'original_name' => $originalName,
            'mime_type' => self::CANONICAL_MIME[$extension],
            'file_size' => $size,
        ]];
    }

    public static function validateTitle(string $title): ?string
    {
        if ($title === '') {
            return 'Vui lòng nhập tên CV.';
        }
        if (mb_strlen($title) > 150) {
            return 'Tên CV tối đa 150 ký tự.';
        }

        return null;
    }

    public function listForCandidate(int $candidateId): array
    {
        return $this->cvs->listForCandidate($candidateId);
    }

    public function upload(int $candidateId, string $title, ?array $file, bool $makeDefault): void
    {
        $errors = [];
        if (($titleError = self::validateTitle($title)) !== null) {
            $errors['title'] = $titleError;
        }
        [$fileError, $info] = self::inspectFile($file, self::maxBytes());
        if ($fileError !== null) {
            $errors['cv_file'] = $fileError;
        }
        if ($errors) {
            throw new ValidationException($errors);
        }
        if ($this->cvs->countForCandidate($candidateId) >= self::maxCount()) {
            throw new ServiceException('Bạn chỉ lưu được tối đa ' . self::maxCount() . ' CV. Hãy xóa bớt CV cũ trước khi tải lên.');
        }

        $path = Storage::storeUploaded($info['tmp_name'], 'cvs', $info['extension']);
        try {
            Database::transaction(function () use ($candidateId, $title, $info, $path, $makeDefault): void {
                $isFirst = $this->cvs->countForCandidate($candidateId) === 0;
                $id = $this->cvs->create([
                    'candidate_id' => $candidateId,
                    'title' => $title,
                    'file_path' => $path,
                    'original_name' => $info['original_name'],
                    'mime_type' => $info['mime_type'],
                    'file_size' => $info['file_size'],
                ]);
                // CV đầu tiên luôn là mặc định để form ứng tuyển có sẵn lựa chọn.
                if ($makeDefault || $isFirst) {
                    $this->cvs->setDefault($id, $candidateId);
                }
            });
        } catch (\Throwable $e) {
            Storage::delete($path);
            throw $e;
        }
    }

    /** Đổi tên CV và (tùy chọn) thay tệp. Hồ sơ đã nộp giữ bản sao riêng nên không bị ảnh hưởng. */
    public function update(int $cvId, int $candidateId, string $title, ?array $file): void
    {
        $cv = $this->findOrFail($cvId, $candidateId);

        $errors = [];
        if (($titleError = self::validateTitle($title)) !== null) {
            $errors['title'] = $titleError;
        }
        $hasFile = $file !== null && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
        $info = null;
        if ($hasFile) {
            [$fileError, $info] = self::inspectFile($file, self::maxBytes());
            if ($fileError !== null) {
                $errors['cv_file'] = $fileError;
            }
        }
        if ($errors) {
            throw new ValidationException($errors);
        }

        $newPath = $info ? Storage::storeUploaded($info['tmp_name'], 'cvs', $info['extension']) : null;
        try {
            Database::transaction(function () use ($cvId, $title, $info, $newPath): void {
                $this->cvs->updateTitle($cvId, $title);
                if ($newPath !== null) {
                    $this->cvs->replaceFile($cvId, $info + ['file_path' => $newPath]);
                }
            });
        } catch (\Throwable $e) {
            if ($newPath !== null) {
                Storage::delete($newPath);
            }
            throw $e;
        }
        if ($newPath !== null) {
            Storage::delete($cv['file_path']);
        }
    }

    public function setDefault(int $cvId, int $candidateId): void
    {
        $this->findOrFail($cvId, $candidateId);
        Database::transaction(fn () => $this->cvs->setDefault($cvId, $candidateId));
    }

    /** Xóa CV; nếu là CV mặc định thì CV mới nhất còn lại trở thành mặc định. */
    public function delete(int $cvId, int $candidateId): void
    {
        $cv = $this->findOrFail($cvId, $candidateId);

        Database::transaction(function () use ($cv, $candidateId): void {
            $this->cvs->delete((int) $cv['id']);
            if ((int) $cv['is_default'] === 1) {
                $nextId = $this->cvs->newestId($candidateId);
                if ($nextId !== null) {
                    $this->cvs->setDefault($nextId, $candidateId);
                }
            }
        });
        // Hồ sơ ứng tuyển dùng bản sao riêng trong applications/, nên xóa tệp gốc an toàn.
        Storage::delete($cv['file_path']);
    }

    /** CV của ứng viên để tải xuống, hoặc null nếu không thuộc về ứng viên / tệp đã mất. */
    public function findDownloadable(int $cvId, int $candidateId): ?array
    {
        $cv = $this->cvs->findForCandidate($cvId, $candidateId);

        return $cv !== null && Storage::exists($cv['file_path']) ? $cv : null;
    }

    private function findOrFail(int $cvId, int $candidateId): array
    {
        $cv = $this->cvs->findForCandidate($cvId, $candidateId);
        if ($cv === null) {
            throw new ServiceException('Không tìm thấy CV.');
        }

        return $cv;
    }

    /** Giữ tên gốc để hiển thị nhưng bỏ thư mục và ký tự điều khiển. */
    private static function cleanFileName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = trim((string) preg_replace('/[\x00-\x1F\x7F"<>|:*?]+/u', '', $name));

        return mb_substr($name !== '' ? $name : 'cv', -255);
    }
}
