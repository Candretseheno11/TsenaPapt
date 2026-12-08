<?php

use app\controllers\ApiExampleController;
use app\controllers\AuthController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

	$router->get('/', [ AuthController::class, 'landing' ]);
	$router->get('/login', [ AuthController::class, 'login' ]);
	$router->post('/login', [ AuthController::class, 'authenticate' ]);
	$router->get('/register', [ AuthController::class, 'register' ]);
	$router->post('/register', [ AuthController::class, 'createAccount' ]);
	$router->get('/forgot-password', [ AuthController::class, 'forgotPassword' ]);
	$router->post('/forgot-password', [ AuthController::class, 'sendPasswordReset' ]);
	$router->get('/reset-password/@token', [ AuthController::class, 'resetPassword' ]);
	$router->post('/reset-password/@token', [ AuthController::class, 'updatePassword' ]);
	$router->get('/dashboard', [ AuthController::class, 'dashboard' ]);
	$router->post('/logout', [ AuthController::class, 'logout' ]);

	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	});
	
}, [ SecurityHeadersMiddleware::class ]);