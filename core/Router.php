<?php

declare(strict_types=1);

namespace Core;

/**
 * Router đơn giản: ánh xạ METHOD + path tới [Controller::class, 'action'].
 */
final class Router
{
    /** @var array<string, array<string, array{0: class-string, 1: string}>> */
    private array $routes = [];

    public function get(string $path, array $handler): void
    {
        $this->add('GET', $path, $handler);
    }

    public function post(string $path, array $handler): void
    {
        $this->add('POST', $path, $handler);
    }

    public function dispatch(Request $request): void
    {
        $method = $request->method();
        $path = $request->path();

        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            $allowed = array_keys(array_filter(
                $this->routes,
                static fn (array $routes): bool => isset($routes[$path])
            ));

            if ($allowed !== []) {
                http_response_code(405);
                header('Allow: ' . implode(', ', $allowed));
                echo View::render('errors/405', ['title' => 'Phương thức không được hỗ trợ']);
                return;
            }

            http_response_code(404);
            echo View::render('errors/404', ['title' => 'Không tìm thấy trang']);
            return;
        }

        [$class, $action] = $handler;
        $controller = new $class();
        $controller->$action($request);
    }

    private function add(string $method, string $path, array $handler): void
    {
        $this->routes[$method]['/' . trim($path, '/')] = $handler;
    }
}
