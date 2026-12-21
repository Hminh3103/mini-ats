<?php

declare(strict_types=1);

namespace Core;

final class Env
{
    /** Đọc file .env đơn giản (KEY=VALUE); biến môi trường thật của máy chủ được ưu tiên. */
    public static function load(string $file): void
    {
        if (!is_file($file)) {
            return;
        }

        foreach (file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) {
                continue;
            }

            [$key, $value] = array_map('trim', explode('=', $line, 2));
            $length = strlen($value);
            if ($length >= 2 && ($value[0] === '"' || $value[0] === "'") && $value[$length - 1] === $value[0]) {
                $value = substr($value, 1, -1);
            }

            if (getenv($key) === false) {
                // Hosting miễn phí (vd InfinityFree) có thể tắt putenv(); get() đọc $_ENV trước nên vẫn đủ.
                if (function_exists('putenv')) {
                    putenv("$key=$value");
                }
                $_ENV[$key] = $value;
            }
        }
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $value = $_ENV[$key] ?? getenv($key);
        if ($value === false || $value === null) {
            return $default;
        }

        return match (strtolower((string) $value)) {
            'true' => true,
            'false' => false,
            'null', '' => $default,
            default => $value,
        };
    }
}
