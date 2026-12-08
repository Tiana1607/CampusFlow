<?php

use app\controllers\AuthController;
use app\middlewares\SecurityHeadersMiddleware;
use app\controllers\AnnonceController;
use app\controllers\EvenementController;
use flight\net\Router;

$router = \Flight::router();

$router->group('', function (Router $router) {

	$router->get('/', [AuthController::class, 'index']);
	$router->get('/connexion', [AuthController::class, 'showLogin']);
	$router->post('/connexion', [AuthController::class, 'login']);
	$router->get('/espace-etudiant', [AuthController::class, 'dashboardEtudiant']);
	$router->get('/espace-responsable', [AuthController::class, 'dashboardResponsable']);
	$router->get('/espace-administrateur', [AuthController::class, 'dashboardAdmin']);
	$router->post('/deconnexion', [AuthController::class, 'logout']);
	$router->get('/annonces', [AnnonceController::class, 'index']);
	$router->get('/evenements', [EvenementController::class, 'index']);

}, [SecurityHeadersMiddleware::class]);

\Flight::app()->map('notFound', static function (): void {
    $app = \Flight::app();
    $app->response()->status(404);
    $app->render('errors/error', ['code' => 404]);
});

