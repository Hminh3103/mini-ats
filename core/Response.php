<?php

declare(strict_types=1);

namespace Core;

final class Response
{
    /** @var callable|null Hàm gửi phần thân đặc biệt (vd: stream tệp tải xuống). */
    private $sender = null;

    private function __construct(
        private string $body = '',
        private int $status = 200,
        private array $headers = [],
    ) {
    }

    public static function html(string $body, int $status = 200): self
    {
        return new self($body, $status, ['Content-Type' => 'text/html; charset=utf-8']);
    }

    public static function json(array $data, int $status = 200): self
    {
        return new self(
            (string) json_encode($data, JSON_UNESCAPED_UNICODE),
            $status,
            ['Content-Type' => 'application/json; charset=utf-8'],
        );
    }

    /** Chuyển hướng tới đường dẫn nội bộ (tự thêm tiền tố thư mục con). */
    public static function redirect(string $path, array $query = []): self
    {
        return new self('', 303, ['Location' => url($path, $query)]);
    }

    /**
     * Hiển thị ảnh nằm ngoài document root ngay trong trang (vd: logo công ty).
     * URL ảnh có kèm phiên bản (?v=) đổi theo tên tệp nên cho phép trình duyệt cache lâu.
     */
    public static function image(string $file, string $mime): self
    {
        $response = new self('', 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) filesize($file),
            'X-Content-Type-Options' => 'nosniff',
            // Chặn mọi script nếu ảnh bị mở trực tiếp, phòng trường hợp nội dung lọt qua kiểm tra.
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'public, max-age=604800',
        ]);
        $response->sender = static function () use ($file): void {
            readfile($file);
        };

        return $response;
    }

    /** Gửi tệp nằm ngoài document root dưới dạng tải xuống. */
    public static function download(string $file, string $downloadName, string $mime): self
    {
        $response = new self('', 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) filesize($file),
            // filename* hỗ trợ tên tiếng Việt; filename là bản ASCII dự phòng.
            'Content-Disposition' => sprintf(
                'attachment; filename="%s"; filename*=UTF-8\'\'%s',
                preg_replace('/[^A-Za-z0-9._-]+/', '_', $downloadName),
                rawurlencode($downloadName),
            ),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
        $response->sender = static function () use ($file): void {
            readfile($file);
        };

        return $response;
    }

    public function withHeader(string $name, string $value): self
    {
        $this->headers[$name] = $value;

        return $this;
    }

    public function status(): int
    {
        return $this->status;
    }

    public function header(string $name): ?string
    {
        return $this->headers[$name] ?? null;
    }

    public function body(): string
    {
        return $this->body;
    }

    public function send(): void
    {
        if (!headers_sent()) {
            http_response_code($this->status);
            header('X-Frame-Options: SAMEORIGIN');
            header('X-Content-Type-Options: nosniff');
            header('Referrer-Policy: same-origin');
            foreach ($this->headers as $name => $value) {
                header($name . ': ' . $value);
            }
        }

        if ($this->sender !== null) {
            ($this->sender)();

            return;
        }
        echo $this->body;
    }
}
