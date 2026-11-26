<?php

declare(strict_types=1);

return [
    'name'     => env('APP_NAME', 'Mini ATS'),
    'env'      => env('APP_ENV', 'production'),
    'debug'    => (bool) env('APP_DEBUG', false),
    'url'      => env('APP_URL', 'http://localhost:8000'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Ho_Chi_Minh'),

    // Thông tin liên hệ hiển thị ở footer
    'contact_email'   => env('CONTACT_EMAIL', 'contact@mini-ats.local'),
    'contact_phone'   => env('CONTACT_PHONE', '(+84) 000 000 000'),
    'contact_address' => env('CONTACT_ADDRESS', '123 Đường ABC, Quận 1, TP. Hồ Chí Minh'),
];
