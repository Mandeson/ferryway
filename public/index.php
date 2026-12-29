<?php

declare(strict_types=1);

use App\Controller\ConnectionsController;
use App\Controller\DefaultController;
use App\Controller\StaticController;
use App\Controller\LoginController;
use App\Controller\RegisterController;
use App\Controller\BookController;
use App\Controller\AdminController;
use App\Controller\DashboardController;
use App\Routing;
use App\Session\Session;

require_once dirname(__DIR__) . '/vendor/autoload.php';

Session::start();

$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';

if (str_starts_with($path, '/static/')) {
    (new StaticController())->serve($path);
    return;
}

$routing = new Routing();

$routing->get('/connections', ConnectionsController::class, 'index');
$routing->get('/connections/{id}', ConnectionsController::class, 'show');
$routing->get('/login', LoginController::class, 'index');
$routing->post('/login', LoginController::class, 'login');
$routing->post('/logout', LoginController::class, 'logout');
$routing->get('/register', RegisterController::class, 'index');
$routing->post('/register', RegisterController::class, 'register');
$routing->get('/book/{id}', BookController::class, 'show');
$routing->get('/admin', AdminController::class, 'index');
$routing->post('/admin/operators', AdminController::class, 'createOperator');
$routing->post('/admin/operators/{id}/delete', AdminController::class, 'deleteOperator');
$routing->get('/dashboard', DashboardController::class, 'index');
$routing->get('/', LoginController::class, 'index');

$routeFound = $routing->dispatch(
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'],
);

if (!$routeFound) {
    http_response_code(404);
    (new DefaultController())->notFound();
}
