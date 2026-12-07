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

	
}, [ SecurityHeadersMiddleware::class ]);