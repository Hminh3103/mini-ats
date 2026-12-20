<?php

use Core\Env;

return [
    'host' => Env::get('DB_HOST', '127.0.0.1'),
    'port' => (int) Env::get('DB_PORT', 3306),
    'name' => Env::get('DB_NAME', 'mini_ats'),
    'user' => Env::get('DB_USER', 'root'),
    'pass' => (string) Env::get('DB_PASS', ''),
    'charset' => 'utf8mb4',
    // Đường dẫn file CA để kết nối MySQL qua SSL (bắt buộc với Azure Database for MySQL); để trống khi chạy local.
    'ssl_ca' => Env::get('DB_SSL_CA'),
];
