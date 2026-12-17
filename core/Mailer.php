<?php

declare(strict_types=1);

namespace Core;

use RuntimeException;

/**
 * Gửi email văn bản thuần.
 * Driver "log" ghi email vào storage/logs/mail.log để phát triển khi chưa cấu hình SMTP.
 */
final class Mailer
{
    public function send(string $to, string $subject, string $body): void
    {
        $driver = (string) config('app.mail.driver', 'log');
        $from = (string) config('app.mail.from', 'no-reply@example.com');

        if ($driver === 'mail') {
            $headers = implode("\r\n", [
                'From: ' . $from,
                'MIME-Version: 1.0',
                'Content-Type: text/plain; charset=UTF-8',
                'Content-Transfer-Encoding: 8bit',
            ]);
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            if (!mail($to, $encodedSubject, $body, $headers)) {
                throw new RuntimeException('Không gửi được email.');
            }

            return;
        }

        $dir = BASE_PATH . '/storage/logs';
        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new RuntimeException('Không tạo được thư mục storage/logs.');
        }
        $entry = sprintf(
            "==== %s ====\nFrom: %s\nTo: %s\nSubject: %s\n\n%s\n\n",
            date('Y-m-d H:i:s'),
            $from,
            $to,
            $subject,
            $body,
        );
        file_put_contents($dir . '/mail.log', $entry, FILE_APPEND | LOCK_EX);
    }
}
