<?php

declare(strict_types=1);

use App\Model\User;
use Core\Auth;
use Core\HttpException;
use Core\Request;
use Core\Response;
use Core\Router;
use Core\Session;
use Core\View;

require dirname(__DIR__) . '/core/bootstrap.php';

Session::start();
Auth::setUserResolver(static fn (int $id): ?array => (new User())->findForSession($id));

$router = new Router();
require BASE_PATH . '/router/web.php';

$request = Request::capture();

try {
    $response = $router->dispatch($request);
} catch (HttpException $e) {
    $response = Response::html(View::render('errors/error', ['status' => $e->status], 'layouts/main'), $e->status);
} catch (Throwable $e) {
    error_log((string) $e);
    $response = Response::html(View::render('errors/error', [
        'status' => 500,
        'debug' => config('app.debug') ? $e : null,
    ], 'layouts/main'), 500);
}

$response->send();
