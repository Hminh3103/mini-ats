<?php
// Mọi đường dẫn đều vào file này (xem .htaccess). Giao diện là các file HTML tĩnh trong app/View,
// nằm ngoài thư mục web nên trình duyệt không mở trực tiếp được.
// Hiện chỉ có giao diện với dữ liệu mẫu, chưa có controller/backend.

// Đường dẫn => file giao diện tương ứng
$pages = [
    '/'          => 'home/index.html',
    '/index.php' => 'home/index.html',
    '/screens'   => 'screens.html',

    // Xác thực
    '/login'                  => 'auth/login.html',
    '/register'               => 'auth/register.html',
    '/register-company'       => 'auth/register-company.html',
    '/forgot-password'        => 'auth/forgot-password.html',
    '/forgot-password-sent'   => 'auth/forgot-password-sent.html',
    '/reset-password'         => 'auth/reset-password.html',
    '/reset-password-expired' => 'auth/reset-password-expired.html',
    '/account/password'       => 'account/password.html',

    // Công khai
    '/jobs/detail'      => 'jobs/show.html',
    '/companies/detail' => 'companies/show.html',

    // Ứng viên
    '/jobs/apply'                    => 'candidate/apply.html',
    '/candidate/profile'             => 'candidate/profile.html',
    '/candidate/cvs'                 => 'candidate/cvs.html',
    '/candidate/applications'        => 'candidate/applications.html',
    '/candidate/applications/detail' => 'candidate/application-show.html',
    '/candidate/saved-jobs'          => 'candidate/saved-jobs.html',
    '/candidate/interviews'          => 'candidate/interviews.html',
    '/notifications'                 => 'candidate/notifications.html',

    // Tài khoản công ty
    '/company/dashboard' => 'company/dashboard.html',
    '/company/profile'   => 'company/profile.html',
    '/company/hr'        => 'company/hr-index.html',
    '/company/hr/create' => 'company/hr-create.html',

    // HR
    '/hr/dashboard'           => 'hr/dashboard.html',
    '/hr/jobs'                => 'hr/jobs-index.html',
    '/hr/jobs/create'         => 'hr/job-form.html',
    '/hr/applications'        => 'hr/applications-index.html',
    '/hr/applications/detail' => 'hr/application-show.html',
    '/hr/interviews'          => 'hr/interviews-index.html',
    '/hr/interviews/create'   => 'hr/interview-form.html',
    '/hr/reports'             => 'hr/reports.html',
    '/hr/notifications'       => 'hr/notifications.html',

    // Admin
    '/admin/dashboard' => 'admin/dashboard.html',
    '/admin/users'     => 'admin/users.html',
    '/admin/companies' => 'admin/companies.html',
    '/admin/jobs'      => 'admin/jobs.html',

    '/403' => 'errors/403.html',
];

// Bỏ phần thư mục chứa dự án (khi chạy trong thư mục con của XAMPP) để còn lại "/login", "/register"...
$base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'])), '/');
$path = substr(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), strlen($base)) ?: '/';
$path = rtrim($path, '/') ?: '/';

$view = __DIR__ . '/../app/View/';
header('Content-Type: text/html; charset=utf-8');

if (isset($pages[$path])) {
    if ($path === '/403') {
        http_response_code(403);
    }
    readfile($view . $pages[$path]);
} else {
    http_response_code(404);
    readfile($view . 'errors/404.html');
}
