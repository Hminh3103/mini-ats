<?php
declare(strict_types=1);

namespace Core;

use PDO;

final class Database
{
    public static function connect(): PDO
    {
        $config = require APP_ROOT . '/config/database.php';
        $dsn = "{$config['driver']}:host={$config['host']};port={$config['port']}"
            . ";dbname={$config['database']};charset={$config['charset']}";

        return new PDO($dsn, $config['username'], $config['password'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}
