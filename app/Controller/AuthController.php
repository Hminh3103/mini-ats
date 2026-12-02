<?php

declare(strict_types=1);

namespace App\Controller;

use App\Service\AuthService;
use App\Service\ServiceException;
use App\Service\ValidationException;
use Core\Auth;
use Core\Request;
use Core\Response;
use Core\Session;

final class AuthController extends Controller
{
    // Giới hạn đăng nhập sai trong một phiên để làm chậm việc dò mật khẩu.
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 300;

    public function __construct(private readonly AuthService $auth = new AuthService())
    {
    }

    public function showLogin(Request $request): Response
    {
        // ?next=/duong-dan: quay lại trang đang xem sau khi đăng nhập (chỉ nhận đường dẫn nội bộ).
        $next = Request::safePath($request->query('next'), '');
        if ($next !== '') {
            Session::put('auth_intended', $next);
        }

        return $this->view('auth/login', ['title' => 'Đăng nhập'], 'layouts/auth');
    }

    public function login(Request $request): Response
    {
        $throttle = Session::get('login_throttle', ['count' => 0, 'until' => 0]);
        if ($throttle['until'] > time()) {
            $minutes = (int) ceil(($throttle['until'] - time()) / 60);
            Session::flashInput([], ['email' => $request->input('email')]);

            return $this->redirectWith('/login', 'error', "Bạn đã đăng nhập sai quá nhiều lần. Vui lòng thử lại sau $minutes phút.");
        }

        try {
            $user = $this->auth->authenticate($request->input('email'), $request->raw('password'));
        } catch (ServiceException $e) {
            $count = $throttle['count'] + 1;
            Session::put('login_throttle', [
                'count' => $count >= self::MAX_ATTEMPTS ? 0 : $count,
                'until' => $count >= self::MAX_ATTEMPTS ? time() + self::LOCK_SECONDS : 0,
            ]);
            Session::flashInput([], ['email' => $request->input('email')]);

            return $this->redirectWith('/login', 'error', $e->getMessage());
        }

        $intended = Request::safePath((string) Session::pull('auth_intended', ''), '');
        Auth::login($user);
        Session::forget('login_throttle');
        Session::flash('success', 'Xin chào ' . $user['full_name'] . ', bạn đã đăng nhập thành công.');

        // Chỉ quay lại trang đã định nếu đó không phải khu vực của vai trò khác.
        return $this->redirect($intended !== '' && $this->allowedFor($user['role'], $intended)
            ? $intended
            : Auth::homePath($user['role']));
    }

    public function logout(Request $request): Response
    {
        Auth::logout();

        return $this->redirectWith('/login', 'success', 'Bạn đã đăng xuất.');
    }

    public function showRegister(Request $request): Response
    {
        return $this->view('auth/register', ['title' => 'Đăng ký'], 'layouts/auth');
    }

    public function register(Request $request): Response
    {
        try {
            $user = $this->auth->registerCandidate($request->all());
        } catch (ValidationException $e) {
            return $this->backWithErrors('/register', $e, $request);
        }

        $intended = Request::safePath((string) Session::pull('auth_intended', ''), '/');
        Auth::login($user);
        Session::flash('success', 'Tạo tài khoản thành công. Chào mừng bạn đến với Mini ATS!');

        return $this->redirect($this->allowedFor('candidate', $intended) ? $intended : '/');
    }

    public function showRegisterCompany(Request $request): Response
    {
        return $this->view('auth/register-company', [
            'title' => 'Đăng ký tài khoản công ty',
            'industries' => AuthService::INDUSTRIES,
        ], 'layouts/auth');
    }

    public function registerCompany(Request $request): Response
    {
        try {
            $this->auth->registerCompany($request->all());
        } catch (ValidationException $e) {
            return $this->backWithErrors('/register-company', $e, $request);
        }

        return $this->redirectWith(
            '/login',
            'success',
            'Đăng ký tài khoản công ty thành công. Bạn có thể đăng nhập sau khi quản trị viên xác minh công ty.',
        );
    }

    private function allowedFor(string $role, string $path): bool
    {
        foreach (['/candidate' => 'candidate', '/hr' => 'hr', '/company' => 'company', '/admin' => 'admin'] as $prefix => $owner) {
            if (($path === $prefix || str_starts_with($path, $prefix . '/')) && $owner !== $role) {
                return $role === 'company' && $owner === 'hr';
            }
        }
        // Trang ứng tuyển chỉ dành cho ứng viên.
        if (preg_match('#^/jobs/\d+/apply#', $path) && $role !== 'candidate') {
            return false;
        }

        return true;
    }
}
