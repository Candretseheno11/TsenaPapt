<?php

use app\controllers\AdminController;
use app\controllers\AuthController;
use app\controllers\GestionnaireController;
use app\controllers\UserController;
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
require_once __DIR__ . '/../controllers/RoleController.php';
require_once __DIR__ . '/../controllers/UserController.php';
require_once __DIR__ . '/../controllers/GestionnaireController.php';
require_once __DIR__ . '/../controllers/AdminController.php';

$router->group('', function (Router $router) {
	$router->get('/', [AuthController::class, 'landing']);
	$router->get('/login', [AuthController::class, 'login']);
	$router->post('/login', [AuthController::class, 'authenticate']);
	$router->get('/register', [AuthController::class, 'publicRegistration']);
	$router->post('/register', [AuthController::class, 'createPublicAccount']);
	$router->get('/verify-email/@token:[a-f0-9]{64}', [AuthController::class, 'verifyEmail']);
	$router->get('/verify-email/resend', [AuthController::class, 'verificationRequest']);
	$router->post('/verify-email/resend', [AuthController::class, 'resendVerification']);
	$router->get('/forgot-password', [AuthController::class, 'forgotPassword']);
	$router->post('/forgot-password', [AuthController::class, 'sendPasswordReset']);
	$router->get('/mail-preview', [AuthController::class, 'mailPreview']);
	$router->get('/verification-mail-preview', [AuthController::class, 'verificationMailPreview']);
	$router->get('/reset-password/@token:[a-f0-9]{64}', [AuthController::class, 'resetPassword']);
	$router->post('/reset-password/@token:[a-f0-9]{64}', [AuthController::class, 'updatePassword']);
	$router->post('/logout', [AuthController::class, 'logout']);
	$router->get('/dashboard', [AuthController::class, 'home']);
	$router->get('/utilisateur', [UserController::class, 'dashboard']);
	$router->get('/gestionnaire', [GestionnaireController::class, 'dashboard']);
	$router->get('/admin', [AdminController::class, 'dashboard']);
	$router->get('/admin/@type:clients|produits|commandes', [AdminController::class, 'adminList']);
	$router->get('/users/new', [AuthController::class, 'register']);
	$router->post('/users/new', [AuthController::class, 'createAccount']);
	$router->get('/profile', [UserController::class, 'profile']);
	$router->post('/profile', [UserController::class, 'updateProfile']);
	$router->post('/profile/email', [UserController::class, 'requestEmailChange']);
	$router->post('/profile/password', [UserController::class, 'changePassword']);

	$router->get('/products', [ProductController::class, 'index']);
	$router->get('/products/@id:[0-9]+', [ProductController::class, 'show']);
	$router->get('/products/new', [ProductController::class, 'newForm']);
	$router->post('/products/new', [ProductController::class, 'create']);
	$router->post('/products/@id:[0-9]+/delete', [ProductController::class, 'delete']);
	$router->post('/products/@id:[0-9]+/purge', [ProductController::class, 'deletePermanently']);

	$router->get('/orders', [OrderController::class, 'index']);
	$router->get('/orders/new', [OrderController::class, 'newForm']);
	$router->post('/orders/new', [OrderController::class, 'create']);
	$router->post('/orders/@id:[0-9]+/approve', [OrderController::class, 'approve']);
	$router->post('/orders/@id:[0-9]+/refuse', [OrderController::class, 'refuse']);
	$router->get('/orders/@id:[0-9]+', [OrderController::class, 'show']);

	$router->get('/customers/new', [CustomerController::class, 'newForm']);
	$router->post('/customers/new', [CustomerController::class, 'create']);
	$router->get('/customers/@id:[0-9]+', [CustomerController::class, 'show']);

}, [SecurityHeadersMiddleware::class]);
