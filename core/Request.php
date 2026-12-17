<?php

declare(strict_types=1);

namespace Core;

final class Request
{
    /** @param array<string, string> $params Tham số lấy từ đường dẫn, vd {id}. */
    public function __construct(
        private readonly string $method,
        private readonly string $path,
        private readonly array $query,
        private readonly array $body,
        private readonly array $files,
        private readonly array $server,
        private array $params = [],
    ) {
    }

    public static function capture(): self
    {
        $uri = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $base = base_url();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $path = '/' . trim($uri, '/');

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $path === '/index.php' ? '/' : $path,
            $_GET,
            $_POST,
            $_FILES,
            $_SERVER,
        );
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    /** Chuỗi đã trim; mảng hoặc giá trị không phải chuỗi được coi như không gửi. */
    public function input(string $key, string $default = ''): string
    {
        $value = $this->body[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    /** Giá trị thô (không trim) dùng cho mật khẩu. */
    public function raw(string $key): string
    {
        $value = $this->body[$key] ?? '';

        return is_string($value) ? $value : '';
    }

    public function query(string $key, string $default = ''): string
    {
        $value = $this->query[$key] ?? $default;

        return is_string($value) ? trim($value) : $default;
    }

    public function allQuery(): array
    {
        return $this->query;
    }

    public function hasQuery(string $key): bool
    {
        return array_key_exists($key, $this->query);
    }

    public function all(): array
    {
        return $this->body;
    }

    public function file(string $key): ?array
    {
        $file = $this->files[$key] ?? null;

        return is_array($file) && isset($file['error']) && !is_array($file['error']) ? $file : null;
    }

    public function param(string $key): string
    {
        return $this->params[$key] ?? '';
    }

    public function withParams(array $params): self
    {
        $clone = clone $this;
        $clone->params = $params;

        return $clone;
    }

    public function wantsJson(): bool
    {
        return str_contains($this->server['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    /**
     * Đường dẫn nội bộ của trang trước (từ Referer) để quay lại sau thao tác POST.
     * Chỉ chấp nhận cùng host để tránh open redirect.
     */
    public function previousPath(string $fallback = '/'): string
    {
        $referer = $this->server['HTTP_REFERER'] ?? '';
        $parts = $referer !== '' ? parse_url($referer) : false;
        // HTTP_HOST có thể kèm cổng, còn parse_url tách riêng cổng.
        $host = is_array($parts) ? ($parts['host'] ?? '') . (isset($parts['port']) ? ':' . $parts['port'] : '') : '';
        if ($host === '' || $host !== ($this->server['HTTP_HOST'] ?? '')) {
            return $fallback;
        }
        $path = $parts['path'] ?? '/';
        $base = base_url();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        return self::safePath($path . (isset($parts['query']) ? '?' . $parts['query'] : ''), $fallback);
    }

    /** Chỉ nhận đường dẫn tương đối nội bộ dạng "/abc", không nhận "//host" hay "http://". */
    public static function safePath(string $path, string $fallback = '/'): string
    {
        if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//') || str_contains($path, '\\')
            || preg_match('/[\x00-\x1F]/', $path)) {
            return $fallback;
        }

        return $path;
    }

    /** Đường dẫn đầy đủ (kèm query) của request hiện tại, dùng để quay lại sau khi đăng nhập. */
    public function fullPath(): string
    {
        return $this->query ? $this->path . '?' . http_build_query($this->query) : $this->path;
    }
}
