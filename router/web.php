<?php

/** @var Core\Router $router */

use App\Controller\AccountController;
use App\Controller\AdminJobController;
use App\Controller\ApplicationController;
use App\Controller\AuthController;
use App\Controller\CompanyController;
use App\Controller\CvController;
use App\Controller\HrApplicationController;
use App\Controller\HrJobController;
use App\Controller\InterviewController;
use App\Controller\JobController;
use App\Controller\NotificationController;
use App\Controller\PasswordResetController;
use App\Controller\PreviewController;
use App\Controller\ReportController;
use App\Controller\SavedJobController;

$guest = ['guest' => true];
$candidate = ['auth' => ['candidate']];

// Tìm kiếm và xem tin tuyển dụng (công khai)
$router->get('/', [JobController::class, 'index']);
$router->get('/jobs', [JobController::class, 'index']);
$router->get('/jobs/{id}', [JobController::class, 'show']);

// Tài khoản và xác thực
$router->get('/login', [AuthController::class, 'showLogin'], $guest);
$router->post('/login', [AuthController::class, 'login'], $guest);
$router->get('/register', [AuthController::class, 'showRegister'], $guest);
$router->post('/register', [AuthController::class, 'register'], $guest);
$router->get('/register-company', [AuthController::class, 'showRegisterCompany'], $guest);
$router->post('/register-company', [AuthController::class, 'registerCompany'], $guest);
$router->post('/logout', [AuthController::class, 'logout'], ['auth' => true]);
$router->get('/account/password', [AccountController::class, 'showPassword'], ['auth' => true]);
$router->post('/account/password', [AccountController::class, 'updatePassword'], ['auth' => true]);

// Quên mật khẩu và khôi phục mật khẩu
$router->get('/forgot-password', [PasswordResetController::class, 'showRequest'], $guest);
$router->post('/forgot-password', [PasswordResetController::class, 'sendLink'], $guest);
$router->get('/forgot-password-sent', [PasswordResetController::class, 'sent'], $guest);
$router->get('/reset-password', [PasswordResetController::class, 'showReset']);
$router->post('/reset-password', [PasswordResetController::class, 'reset']);

// Lưu tin tuyển dụng yêu thích
$router->post('/jobs/{id}/save', [SavedJobController::class, 'toggle'], $candidate);
$router->get('/candidate/saved-jobs', [SavedJobController::class, 'index'], $candidate);

// Quản lý CV
$router->get('/candidate/cvs', [CvController::class, 'index'], $candidate);
$router->post('/candidate/cvs', [CvController::class, 'store'], $candidate);
$router->post('/candidate/cvs/{id}/update', [CvController::class, 'update'], $candidate);
$router->post('/candidate/cvs/{id}/default', [CvController::class, 'setDefault'], $candidate);
$router->post('/candidate/cvs/{id}/delete', [CvController::class, 'destroy'], $candidate);
$router->get('/candidate/cvs/{id}/download', [CvController::class, 'download'], $candidate);

// Ứng tuyển, theo dõi và rút hồ sơ
$router->get('/jobs/{id}/apply', [ApplicationController::class, 'create'], $candidate);
$router->post('/jobs/{id}/apply', [ApplicationController::class, 'store'], $candidate);
$router->get('/candidate/applications', [ApplicationController::class, 'index'], $candidate);
$router->get('/candidate/applications/{id}', [ApplicationController::class, 'show'], $candidate);
$router->get('/candidate/applications/{id}/cv', [ApplicationController::class, 'downloadCv'], $candidate);
$router->post('/candidate/applications/{id}/withdraw', [ApplicationController::class, 'withdraw'], $candidate);

// Hồ sơ công ty và logo
$router->get('/company/profile', [CompanyController::class, 'showProfile'], ['auth' => ['company']]);
$router->post('/company/profile', [CompanyController::class, 'updateProfile'], ['auth' => ['company']]);
$router->get('/companies/{id}/logo', [CompanyController::class, 'logo']);
$recruiter = ['auth' => ['hr', 'company']];
$owner = ['auth' => ['company']];
$admin = ['auth' => ['admin']];

// Tin tuyển dụng
$router->get('/hr/jobs', [HrJobController::class, 'index'], $recruiter);
$router->get('/hr/jobs/create', [HrJobController::class, 'create'], $recruiter);
$router->post('/hr/jobs', [HrJobController::class, 'store'], $recruiter);
$router->get('/hr/jobs/{id}/edit', [HrJobController::class, 'edit'], $recruiter);
$router->post('/hr/jobs/{id}', [HrJobController::class, 'update'], $recruiter);
$router->post('/hr/jobs/{id}/action', [HrJobController::class, 'action'], $recruiter);

// Hồ sơ ứng tuyển và phỏng vấn
$router->get('/hr/applications', [HrApplicationController::class, 'index'], $recruiter);
$router->get('/hr/applications/{id}', [HrApplicationController::class, 'show'], $recruiter);
$router->get('/hr/applications/{id}/cv', [HrApplicationController::class, 'downloadCv'], $recruiter);
$router->post('/hr/applications/{id}/status', [HrApplicationController::class, 'updateStatus'], $recruiter);
$router->post('/hr/applications/{id}/interviews', [HrApplicationController::class, 'schedule'], $recruiter);
$router->post('/hr/applications/{id}/interviews/complete', [HrApplicationController::class, 'complete'], $recruiter);
$router->post('/hr/applications/{id}/interviews/reschedule', [HrApplicationController::class, 'reschedule'], $recruiter);
$router->post('/hr/applications/{id}/interviews/cancel', [HrApplicationController::class, 'cancel'], $recruiter);
$router->get('/hr/interviews', [InterviewController::class, 'recruiter'], $recruiter);
$router->get('/hr/interviews/create', [InterviewController::class, 'createHint'], $recruiter);
$router->get('/candidate/interviews', [InterviewController::class, 'candidate'], $candidate);

// Thông báo
$router->get('/notifications', [NotificationController::class, 'index'], ['auth' => true]);
$router->get('/hr/notifications', [NotificationController::class, 'index'], $recruiter);
$router->post('/notifications/{id}/open', [NotificationController::class, 'open'], ['auth' => true]);
$router->post('/notifications/read-all', [NotificationController::class, 'readAll'], ['auth' => true]);

// Thống kê và báo cáo
$router->get('/hr/dashboard', [ReportController::class, 'dashboard'], $recruiter);
$router->get('/company/dashboard', [ReportController::class, 'dashboard'], $owner);
$router->get('/hr/reports', [ReportController::class, 'reports'], $recruiter);
$router->get('/hr/reports/export', [ReportController::class, 'export'], $recruiter);

// Công ty, tài khoản HR và duyệt công ty
$router->get('/company/profile', [CompanyController::class, 'profile'], $owner);
$router->post('/company/profile', [CompanyController::class, 'updateProfile'], $owner);
$router->get('/company/hr', [CompanyController::class, 'hr'], $owner);
$router->get('/company/hr/create', [CompanyController::class, 'hr'], $owner);
$router->post('/company/hr', [CompanyController::class, 'createHr'], $owner);
$router->post('/company/hr/{id}/status', [CompanyController::class, 'hrStatus'], $owner);
$router->get('/admin/companies', [CompanyController::class, 'admin'], $admin);
$router->post('/admin/companies/{id}/status', [CompanyController::class, 'moderate'], $admin);

// Admin giám sát tin tuyển dụng
$router->get('/admin/jobs', [AdminJobController::class, 'index'], $admin);
$router->get('/admin/jobs/{id}', [AdminJobController::class, 'show'], $admin);
$router->post('/admin/jobs/{id}/close', [AdminJobController::class, 'close'], $admin);

// Các màn hình còn là bản xem trước tĩnh (chưa có backend), vẫn kiểm tra quyền theo vai trò.
foreach (PreviewController::PAGES as $path => $page) {
    $options = $page['roles'] === null ? [] : ['auth' => $page['roles']];
    $router->get($path, [PreviewController::class, 'show'], $options);
}
