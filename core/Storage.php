<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

/**
 * Lưu tệp trong storage/uploads (ngoài document root nên không thể mở hay thực thi trực tiếp qua web).
 * Đường dẫn lưu trong DB là đường dẫn tương đối, vd "cvs/ab12...pdf".
 */
final class Storage
{
    public static function root(): string
    {
        return rtrim((string) config('app.uploads.path', BASE_PATH . '/storage/uploads'), '/\\');
    }

    /** Đường dẫn tuyệt đối của tệp; từ chối đường dẫn có "..", để không đọc ra ngoài thư mục uploads. */
    public static function path(string $relative): string
    {
        if ($relative === '' || str_contains($relative, '..') || !preg_match('#^[a-z0-9_-]+/[A-Za-z0-9._-]+$#', $relative)) {
            throw new RuntimeException('Đường dẫn tệp không hợp lệ.');
        }

        return self::root() . '/' . $relative;
    }

    public static function exists(string $relative): bool
    {
        try {
            return is_file(self::path($relative));
        } catch (RuntimeException) {
            return false;
        }
    }

    /** Tên tệp ngẫu nhiên; không dùng tên gốc của người dùng để tránh trùng và ký tự nguy hiểm. */
    public static function randomName(string $directory, string $extension): string
    {
        return $directory . '/' . bin2hex(random_bytes(16)) . '.' . $extension;
    }

    /** Chuyển tệp vừa upload vào thư mục lưu trữ. */
    public static function storeUploaded(string $tmpPath, string $directory, string $extension): string
    {
        $relative = self::randomName($directory, $extension);
        self::ensureDirectory($directory);
        $target = self::path($relative);
        // move_uploaded_file chỉ nhận tệp do PHP upload; khi chạy CLI (kiểm thử) thì dùng rename.
        $moved = is_uploaded_file($tmpPath) ? move_uploaded_file($tmpPath, $target) : (PHP_SAPI === 'cli' && rename($tmpPath, $target));
        if (!$moved) {
            throw new RuntimeException('Không lưu được tệp tải lên.');
        }

        return $relative;
    }

    /** Sao chép một tệp đã lưu sang thư mục khác (vd: bản sao CV khi nộp hồ sơ). */
    public static function copy(string $relative, string $directory): string
    {
        $extension = pathinfo($relative, PATHINFO_EXTENSION);
        $target = self::randomName($directory, $extension);
        self::ensureDirectory($directory);
        if (!copy(self::path($relative), self::path($target))) {
            throw new RuntimeException('Không sao chép được tệp.');
        }

        return $target;
    }

    public static function delete(string $relative): void
    {
        if (self::exists($relative)) {
            @unlink(self::path($relative));
        }
    }

    private static function ensureDirectory(string $directory): void
    {
        $dir = self::root() . '/' . $directory;
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Không tạo được thư mục lưu trữ.');
        }
    }
}
