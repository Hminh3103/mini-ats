<?php
declare(strict_types=1);

/** @var Core\Router $router  — được khai báo trong public/index.php */

$router->get('/', 'App\Controller\JobController@dashboard');
$router->get('/jobs', 'App\Controller\JobController@index');
$router->get('/jobs/create', 'App\Controller\JobController@create');
$router->post('/jobs', 'App\Controller\JobController@store');
$router->get('/preview/candidate', 'App\Controller\PreviewController@candidate');
$router->get('/preview/recruitment', 'App\Controller\PreviewController@recruitment');
$router->get('/preview/company', 'App\Controller\PreviewController@company');
$router->get('/preview/admin', 'App\Controller\PreviewController@admin');
$router->get('/preview/account', 'App\Controller\PreviewController@account');
