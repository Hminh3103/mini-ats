<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

/**
 * Gửi email văn bản thuần.
 * - smtp: gửi qua máy chủ SMTP (Gmail, Outlook, Mailtrap...) bằng socket, không cần thư viện ngoài.
 * - mail: dùng hàm mail() của PHP (cần sendmail/SMTP cấu hình trong php.ini).
 * - log: ghi email vào storage/logs/mail.log để phát triển khi chưa cấu hình SMTP.
 */
final class Mailer
{
    /** @var resource|null */
    private $socket = null;

    public function send(string $to, string $subject, string $body): void
    {
        // Chặn header injection: địa chỉ nhận và tiêu đề không được chứa xuống dòng.
        if (preg_match('/[\r\n]/', $to . $subject) || filter_var($to, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Địa chỉ hoặc tiêu đề email không hợp lệ.');
        }

        $driver = (string) config('app.mail.driver', 'log');
        $from = (string) config('app.mail.from', 'no-reply@example.com');

        match ($driver) {
            'smtp' => $this->sendSmtp($from, $to, $subject, $body),
            'mail' => $this->sendMail($from, $to, $subject, $body),
            default => $this->writeLog($from, $to, $subject, $body),
        };
    }

    /** Ghi lỗi gửi mail vào log để quản trị viên kiểm tra (không lộ ra cho người dùng). */
    public static function logError(string $message): void
    {
        $dir = (string) config('app.log_path', BASE_PATH . '/storage/logs');
        if (is_dir($dir) || @mkdir($dir, 0775, true)) {
            @file_put_contents($dir . '/mail-error.log', '[' . date('Y-m-d H:i:s') . '] ' . $message . "\n", FILE_APPEND | LOCK_EX);
        }
    }

    private function sendMail(string $from, string $to, string $subject, string $body): void
    {
        $headers = implode("\r\n", [
            'From: ' . $this->fromHeader($from),
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'Content-Transfer-Encoding: base64',
        ]);
        if (!mail($to, self::encodeHeader($subject), chunk_split(base64_encode($body)), $headers)) {
            throw new RuntimeException('Không gửi được email.');
        }
    }

    private function writeLog(string $from, string $to, string $subject, string $body): void
    {
        $dir = (string) config('app.log_path', BASE_PATH . '/storage/logs');
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Không tạo được thư mục log.');
        }
        $entry = sprintf("==== %s ====\nFrom: %s\nTo: %s\nSubject: %s\n\n%s\n\n", date('Y-m-d H:i:s'), $from, $to, $subject, $body);
        file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
    }

    private function sendSmtp(string $from, string $to, string $subject, string $body): void
    {
        $host = (string) config('app.mail.host', '');
        $port = (int) config('app.mail.port', 587);
        $encryption = strtolower((string) config('app.mail.encryption', 'tls'));
        $username = (string) config('app.mail.username', '');
        $password = (string) config('app.mail.password', '');
        $timeout = (int) config('app.mail.timeout', 15);

        if ($host === '') {
            throw new RuntimeException('Chưa cấu hình MAIL_HOST cho driver smtp.');
        }

        // ssl (cổng 465): mã hóa ngay khi kết nối; tls (cổng 587): kết nối thường rồi nâng cấp bằng STARTTLS.
        $remote = ($encryption === 'ssl' ? 'ssl://' : 'tcp://') . $host . ':' . $port;
        $context = stream_context_create(['ssl' => ['peer_name' => $host, 'verify_peer' => true, 'verify_peer_name' => true]]);
        $socket = @stream_socket_client($remote, $errno, $errstr, $timeout, STREAM_CLIENT_CONNECT, $context);
        if ($socket === false) {
            throw new RuntimeException("Không kết nối được SMTP {$host}:{$port} ({$errstr}).");
        }
        $this->socket = $socket;
        stream_set_timeout($socket, $timeout);

        try {
            $this->expect(220);
            $ehloHost = (string) (parse_url((string) config('app.url', ''), PHP_URL_HOST) ?: 'localhost');
            $this->command('EHLO ' . $ehloHost, 250);

            if ($encryption === 'tls') {
                $this->command('STARTTLS', 220);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                    throw new RuntimeException('Không bật được mã hóa TLS với máy chủ SMTP.');
                }
                // Theo RFC 3207, phải chào lại sau khi nâng cấp TLS.
                $this->command('EHLO ' . $ehloHost, 250);
            }

            if ($username !== '') {
                $this->command('AUTH LOGIN', 334);
                $this->command(base64_encode($username), 334);
                $this->command(base64_encode($password), 235, true);
            }

            $this->command('MAIL FROM:<' . $from . '>', 250);
            $this->command('RCPT TO:<' . $to . '>', [250, 251]);
            $this->command('DATA', 354);

            $headers = [
                'Date: ' . date('r'),
                'From: ' . $this->fromHeader($from),
                'To: <' . $to . '>',
                'Subject: ' . self::encodeHeader($subject),
                'Message-ID: <' . bin2hex(random_bytes(12)) . '@' . (substr(strrchr($from, '@') ?: '@localhost', 1)) . '>',
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: base64',
            ];
            // Nội dung mã hóa base64 nên không có dòng nào bắt đầu bằng "." gây kết thúc DATA sớm.
            $message = implode("\r\n", $headers) . "\r\n\r\n" . rtrim(chunk_split(base64_encode($body), 76, "\r\n")) . "\r\n.";
            $this->command($message, 250);
            $this->command('QUIT', 221);
        } finally {
            fclose($socket);
            $this->socket = null;
        }
    }

    /** Gửi một lệnh SMTP và kiểm tra mã phản hồi; $secret = true để không ghi mật khẩu vào thông báo lỗi. */
    private function command(string $line, int|array $expected, bool $secret = false): void
    {
        fwrite($this->socket, $line . "\r\n");
        $this->expect($expected, $secret ? '[ẩn]' : strtok($line, "\r\n"));
    }

    private function expect(int|array $expected, string $after = 'kết nối'): void
    {
        $response = '';
        // Phản hồi nhiều dòng có dạng "250-..." và kết thúc ở dòng "250 ...".
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (strlen($line) < 4 || $line[3] === ' ') {
                break;
            }
        }
        $code = (int) substr($response, 0, 3);
        if (!in_array($code, (array) $expected, true)) {
            throw new RuntimeException('SMTP từ chối sau lệnh "' . $after . '": ' . trim($response ?: 'không có phản hồi'));
        }
    }

    private function fromHeader(string $from): string
    {
        $name = (string) config('app.mail.from_name', config('app.name', 'Mini ATS'));

        return self::encodeHeader($name) . ' <' . $from . '>';
    }

    private static function encodeHeader(string $value): string
    {
        return preg_match('/[^\x20-\x7E]/', $value) ? '=?UTF-8?B?' . base64_encode($value) . '?=' : $value;
    }
}
