<?php

declare(strict_types=1);

namespace App\Service;

use RuntimeException;

/** Vi phạm quy tắc nghiệp vụ; thông điệp được hiển thị trực tiếp cho người dùng. */
final class ServiceException extends RuntimeException
{
}
