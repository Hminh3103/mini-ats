<?php

declare(strict_types=1);

/*
 * Front controller: mọi request (trừ file tĩnh) đều đi qua đây.
 */

require dirname(__DIR__) . '/core/bootstrap.php';

use Core\Request;
use Core\Router;
use Core\Session;

Session::start();

$router = new Router();
require BASE_PATH . '/router/web.php';

$router->dispatch(new Request());
