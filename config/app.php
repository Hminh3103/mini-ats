<?php
declare(strict_types=1);

return [
    'name'     => getenv('APP_NAME') ?: 'Mini ATS',
    'env'      => getenv('APP_ENV') ?: 'production',
    'debug'    => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
    'url'      => getenv('APP_URL') ?: 'http://localhost:8000',
    'timezone' => 'Asia/Ho_Chi_Minh',
];
