<?php

use app\controllers\ApiExampleController;
use app\controllers\AuthController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\Engine;
use flight\net\Router;

/**
 * Session PHP native, suffisante pour le login minimal.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/** 
 * @var Router $router 
 * @var Engine $app
 */

// This wraps all routes in the group with the SecurityHeadersMiddleware
$router->group('', function(Router $router) use ($app) {

	$router->get('/', function() use ($app) {
		if (!empty($_SESSION['user_id'])) {
			$app->redirect(BASE_URL . '/accueil');
			return;
		}

		$app->redirect(BASE_URL . '/login');
	});

	$router->get('/login', [ AuthController::class, 'showLogin' ]);
	$router->post('/login', [ AuthController::class, 'login' ]);
	$router->get('/accueil', [ AuthController::class, 'home' ]);
	$router->post('/logout', [ AuthController::class, 'logout' ]);

	$router->get('/hello-world/@name', function($name) {
		echo '<h1>Hello world! Oh hey '.$name.'!</h1>';
	});

	$router->group('/api', function() use ($router) {
		$router->get('/users', [ ApiExampleController::class, 'getUsers' ]);
		$router->get('/users/@id:[0-9]', [ ApiExampleController::class, 'getUser' ]);
		$router->post('/users/@id:[0-9]', [ ApiExampleController::class, 'updateUser' ]);
	});
	
}, [ SecurityHeadersMiddleware::class ]);