<?php

use Core\Env;

return [
    'name' => Env::get('APP_NAME', 'Mini ATS'),
    'env' => Env::get('APP_ENV', 'production'),
    'debug' => (bool) Env::get('APP_DEBUG', false),
    // URL gốc dùng để tạo liên kết tuyệt đối trong email (vd: liên kết đặt lại mật khẩu).
    'url' => rtrim((string) Env::get('APP_URL', 'http://localhost:8000'), '/'),
    'timezone' => Env::get('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'),

    'contact' => [
        'email' => Env::get('CONTACT_EMAIL', 'contact@example.com'),
        'phone' => Env::get('CONTACT_PHONE', '(+84) 000 000 000'),
        'address' => Env::get('CONTACT_ADDRESS', ''),
    ],

    'session' => [
        'name' => Env::get('SESSION_NAME', 'mini_ats_session'),
        // Phút không hoạt động trước khi phiên đăng nhập hết hạn.
        'lifetime' => (int) Env::get('SESSION_LIFETIME', 120),
    ],

    'password_reset' => [
        // Thời hạn liên kết đặt lại mật khẩu (phút).
        'ttl' => (int) Env::get('PASSWORD_RESET_TTL', 30),
        // Khoảng chờ tối thiểu giữa hai lần gửi liên kết cho cùng một tài khoản (giây).
        'throttle' => (int) Env::get('PASSWORD_RESET_THROTTLE', 60),
    ],

    'mail' => [
        // smtp: gửi thật qua máy chủ SMTP; log: ghi email vào storage/logs/mail.log (khi chưa có SMTP); mail: dùng hàm mail() của PHP.
        'driver' => Env::get('MAIL_DRIVER', 'log'),
        'from' => Env::get('MAIL_FROM', 'no-reply@example.com'),
        'from_name' => Env::get('MAIL_FROM_NAME', Env::get('APP_NAME', 'Mini ATS')),
        'host' => Env::get('MAIL_HOST', ''),
        'port' => (int) Env::get('MAIL_PORT', 587),
        // tls: STARTTLS (cổng 587); ssl: mã hóa ngay từ đầu (cổng 465); none: không mã hóa (chỉ dùng cho SMTP nội bộ).
        'encryption' => Env::get('MAIL_ENCRYPTION', 'tls'),
        'username' => Env::get('MAIL_USERNAME', ''),
        'password' => Env::get('MAIL_PASSWORD', ''),
        'timeout' => (int) Env::get('MAIL_TIMEOUT', 15),
    ],

    // Thư mục ghi log (vd: mail.log). Trên server nên đặt ngoài thư mục mã nguồn để không bị xóa khi cập nhật code.
    'log_path' => rtrim((string) Env::get('LOG_PATH', BASE_PATH . '/storage/logs'), '/\\'),

    'uploads' => [
        // Cùng lý do như log_path: CV phải nằm ở thư mục bền vững, ngoài document root.
        'path' => Env::get('UPLOAD_PATH', BASE_PATH . '/storage/uploads'),
        // Dung lượng tối đa của một tệp CV (KB).
        'cv_max_kb' => (int) Env::get('CV_MAX_KB', 5120),
        'cv_max_count' => (int) Env::get('CV_MAX_COUNT', 5),
        // Dung lượng tối đa của logo công ty (KB).
        'logo_max_kb' => (int) Env::get('LOGO_MAX_KB', 2048),
    ],
];
