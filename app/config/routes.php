<?php

use app\controllers\ApiExampleController;
use app\controllers\AuthController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** @var Router $router */
/** @var Engine $app */

require_once __DIR__ . '/../helpers.php';
require_once __DIR__ . '/../models/Model.php';
require_once __DIR__ . '/../models/CustomerModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/AuditLogModel.php';
require_once __DIR__ . '/../controllers/CustomerController.php';
require_once __DIR__ . '/../controllers/OrderController.php';
require_once __DIR__ . '/../controllers/ProductController.php';

$router->group('', function (Router $router) {
	$router->get('/', [AuthController::class, 'landing']);
	$router->get('/login', [AuthController::class, 'login']);
	$router->post('/login', [AuthController::class, 'authenticate']);
	$router->post('/logout', [AuthController::class, 'logout']);
	$router->get('/dashboard', [AuthController::class, 'dashboard']);
	$router->get('/utilisateur', [AuthController::class, 'utilisateur']);
	$router->get('/gestionnaire', [AuthController::class, 'gestionnaire']);
	$router->get('/admin', [AuthController::class, 'administrateur']);
	$router->get('/users/new', [AuthController::class, 'register']);
	$router->post('/users/new', [AuthController::class, 'createAccount']);

	$router->get('/products', [ProductController::class, 'index']);
	$router->get('/products/@id:[0-9]+', [ProductController::class, 'show']);
	$router->get('/products/new', [ProductController::class, 'newForm']);
	$router->post('/products/new', [ProductController::class, 'create']);

	$router->get('/orders', [OrderController::class, 'index']);
	$router->get('/orders/new', [OrderController::class, 'newForm']);
	$router->post('/orders/new', [OrderController::class, 'create']);
	$router->post('/orders/@id:[0-9]+/approve', [OrderController::class, 'approve']);
	$router->post('/orders/@id:[0-9]+/refuse', [OrderController::class, 'refuse']);
	$router->get('/orders/@id:[0-9]+', [OrderController::class, 'show']);

	$router->get('/customers/new', [CustomerController::class, 'newForm']);
	$router->post('/customers/new', [CustomerController::class, 'create']);
	$router->get('/customers/@id:[0-9]+', [CustomerController::class, 'show']);

	$router->group('/api', function (Router $router) {
		$router->get('/users', [ApiExampleController::class, 'getUsers']);
		$router->get('/users/@id:[0-9]+', [ApiExampleController::class, 'getUser']);
		$router->post('/users/@id:[0-9]+', [ApiExampleController::class, 'updateUser']);
	});
}, [SecurityHeadersMiddleware::class]);
