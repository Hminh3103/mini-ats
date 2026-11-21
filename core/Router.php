<?php
declare(strict_types=1);

namespace Core;

final class Router
{
    private array $routes = [];

    public function get(string $path, string $action): void
    {
        $this->routes[$path]['GET'] = $action;
    }

    public function post(string $path, string $action): void
    {
        $this->routes[$path]['POST'] = $action;
    }

    public function dispatch(Request $request): void
    {
        $methods = $this->routes[$request->path] ?? [];
        if ($methods === []) {
            http_response_code(404);
            echo 'Không tìm thấy trang.';
            return;
        }

        $action = $methods[$request->method] ?? null;
        if ($action === null) {
            http_response_code(405);
            header('Allow: ' . implode(', ', array_keys($methods)));
            echo 'Phương thức HTTP không được hỗ trợ.';
            return;
        }

        [$class, $method] = explode('@', $action, 2);
        (new $class())->$method($request);
    }
}
