<?php
declare(strict_types=1);

// Front controller: mọi request đi qua file này (xem public/.htaccess).
require dirname(__DIR__) . '/core/bootstrap.php';

$router = new Core\Router();
require APP_ROOT . '/router/web.php';

$router->dispatch(Core\Request::capture());
