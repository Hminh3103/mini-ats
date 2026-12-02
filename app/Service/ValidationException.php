<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/** Dữ liệu nhập không hợp lệ; $errors là thông báo theo từng trường của form. */
final class ValidationException extends RuntimeException
{
    /** @param array<string, string> $errors */
    public function __construct(public readonly array $errors, string $message = 'Vui lòng kiểm tra lại thông tin đã nhập.')
    {
        parent::__construct($message);
    }
}
