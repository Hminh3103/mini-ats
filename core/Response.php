<?php

declare(strict_types=1);

namespace Core;

/**
 * Tiện ích phản hồi HTTP.
 */
final class Response
{
    /**
     * Chuyển hướng tới đường dẫn nội bộ. 303 để trình duyệt dùng GET sau khi POST.
     */
    public static function redirect(string $path, int $status = 303): void
    {
        header('Location: ' . url($path), true, $status);
    }
}
