<?php
declare(strict_types=1);

namespace Core;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $body,
        public readonly array $query = [],
    ) {
    }

    public static function capture(): self
    {
        $path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
        $base = \app_path('');
        if ($base !== '' && ($path === $base || str_starts_with($path, $base . '/'))) {
            $path = substr($path, strlen($base));
        }
        if ($path === '/index.php') {
            $path = '/';
        }

        return new self($_SERVER['REQUEST_METHOD'] ?? 'GET', rtrim($path, '/') ?: '/', $_POST, $_GET);
    }
}
