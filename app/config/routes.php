<?php

use app\controllers\AuthController;
use app\middlewares\SecurityHeadersMiddleware;
use flight\net\Router;

$app->map('notFound', function () use ($app): void {
	$app->halt(404, $app->view()->fetch('errors/404'));
});

$router->group('', function (Router $router) {

	$router->get('/', [AuthController::class, 'index']);
	$router->get('/connexion', [AuthController::class, 'showLogin']);
	$router->post('/connexion', [AuthController::class, 'login']);
	$router->get('/inscription', [AuthController::class, 'showRegister']);
	$router->post('/inscription', [AuthController::class, 'register']);
	$router->get('/inscription-reussie', [AuthController::class, 'showRegisterSuccess']);
	$router->get('/espace-etudiant', [AuthController::class, 'dashboardEtudiant']);
	$router->get('/espace-responsable', [AuthController::class, 'dashboardResponsable']);
	$router->get('/espace-administrateur', [AuthController::class, 'dashboardAdmin']);
	$router->post('/deconnexion', [AuthController::class, 'logout']);


}, [SecurityHeadersMiddleware::class]);