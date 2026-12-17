<?php

declare(strict_types=1);

namespace Core;

use PDO;

final class Database
{
    private static ?PDO $pdo = null;

    /** Kết nối được tạo khi cần lần đầu, nên các trang không truy vấn DB không phải mở kết nối. */
    public static function connection(): PDO
    {
        if (self::$pdo === null) {
            $config = config('database');
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $config['host'],
                $config['port'],
                $config['name'],
                $config['charset'],
            );
            self::$pdo = new PDO($dsn, $config['user'], $config['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ]);
            // Đồng bộ múi giờ của CURDATE()/NOW() với PHP để so sánh hạn nộp chính xác.
            self::$pdo->exec("SET time_zone = '" . (new \DateTimeImmutable())->format('P') . "'");
        }

        return self::$pdo;
    }

    /** Chạy $callback trong transaction; lỗi thì rollback và ném lại ngoại lệ. */
    public static function transaction(callable $callback): mixed
    {
        $pdo = self::connection();
        $pdo->beginTransaction();
        try {
            $result = $callback($pdo);
            $pdo->commit();

            return $result;
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
