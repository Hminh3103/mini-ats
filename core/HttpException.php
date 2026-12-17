<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

/** Dừng xử lý và hiển thị trang lỗi HTTP (403, 404...). */
final class HttpException extends RuntimeException
{
    public function __construct(public readonly int $status, string $message = '')
    {
        parent::__construct($message, $status);
    }
}
