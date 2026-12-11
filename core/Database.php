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
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
                PDO::ATTR_STRINGIFY_FETCHES => false,
            ];
            if (!empty($config['ssl_ca'])) {
                // PHP 8.4 chuyển hằng số sang Pdo\Mysql và đánh dấu PDO::MYSQL_ATTR_SSL_CA là deprecated.
                $sslCaAttr = defined('Pdo\Mysql::ATTR_SSL_CA') ? constant('Pdo\Mysql::ATTR_SSL_CA') : PDO::MYSQL_ATTR_SSL_CA;
                $options[$sslCaAttr] = $config['ssl_ca'];
            }
            self::$pdo = new PDO($dsn, $config['user'], $config['pass'], $options);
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
