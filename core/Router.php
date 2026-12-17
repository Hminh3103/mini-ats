<?php

declare(strict_types=1);

namespace Core;

final class Router
{
    /** @var list<array{method: string, regex: string, handler: array|callable, options: array}> */
    private array $routes = [];

    /**
     * Tùy chọn của route:
     * - 'auth' => true (mọi vai trò đã đăng nhập) hoặc danh sách vai trò, vd ['candidate'].
     * - 'guest' => true: chỉ dành cho khách (đã đăng nhập thì chuyển về trang của vai trò).
     */
    public function get(string $path, array|callable $handler, array $options = []): void
    {
        $this->add('GET', $path, $handler, $options);
    }

    public function post(string $path, array|callable $handler, array $options = []): void
    {
        $this->add('POST', $path, $handler, $options);
    }

    private function add(string $method, string $path, array|callable $handler, array $options): void
    {
        // {id} chỉ nhận số nguyên dương để tránh truyền chuỗi lạ vào truy vấn.
        $regex = preg_replace('#\{(\w+)\}#', '(?P<$1>[1-9][0-9]{0,9})', rtrim($path, '/') ?: '/');
        $this->routes[] = [
            'method' => $method,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'options' => $options,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $methodAllowed = false;
        foreach ($this->routes as $route) {
            if (!preg_match($route['regex'], $request->path(), $matches)) {
                continue;
            }
            $methodAllowed = true;
            if ($route['method'] !== $request->method()) {
                continue;
            }

            $params = array_filter($matches, 'is_string', ARRAY_FILTER_USE_KEY);
            $request = $request->withParams($params);

            $blocked = $this->guard($request, $route['options']);
            if ($blocked !== null) {
                return $blocked;
            }

            return $this->call($route['handler'], $request);
        }

        throw new HttpException($methodAllowed ? 405 : 404);
    }

    private function guard(Request $request, array $options): ?Response
    {
        // Mọi request thay đổi dữ liệu phải có CSRF token hợp lệ.
        if ($request->isPost() && !Csrf::verify($request->input('_token'))) {
            if ($request->wantsJson()) {
                return Response::json(['message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.'], 419);
            }
            Session::flash('error', 'Phiên làm việc đã hết hạn hoặc biểu mẫu không hợp lệ. Vui lòng thử lại.');

            return Response::redirect($request->previousPath());
        }

        if (!empty($options['guest']) && Auth::check()) {
            return Response::redirect(Auth::homePath());
        }

        $auth = $options['auth'] ?? null;
        if ($auth === null) {
            return null;
        }

        if (!Auth::check()) {
            if ($request->wantsJson()) {
                return Response::json(['message' => 'Vui lòng đăng nhập.', 'login' => url('/login')], 401);
            }
            // Ghi nhớ trang đang mở để quay lại sau khi đăng nhập (chỉ với GET).
            if ($request->method() === 'GET') {
                Session::put('auth_intended', $request->fullPath());
            }
            Session::flash('info', 'Vui lòng đăng nhập để tiếp tục.');

            return Response::redirect('/login');
        }

        if (is_array($auth) && !Auth::hasRole(...$auth)) {
            throw new HttpException(403);
        }

        return null;
    }

    private function call(array|callable $handler, Request $request): Response
    {
        if (is_array($handler)) {
            [$class, $method] = $handler;
            $handler = [new $class(), $method];
        }

        $response = $handler($request);

        return $response instanceof Response ? $response : Response::html((string) $response);
    }
}
