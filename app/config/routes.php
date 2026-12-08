<?php

use app\controllers\AuthController;
use app\controllers\EmailVerificationController;
use app\controllers\MailboxController;
use app\controllers\PasswordResetController;
use app\middlewares\SecurityHeadersMiddleware;
use app\controllers\AnnonceController;
use app\controllers\EvenementController;
use flight\net\Router;

$router = \Flight::router();

$router->group('', function (Router $router) {

	$router->get('/', [AuthController::class, 'index']);
	$router->get('/connexion', [AuthController::class, 'showLogin']);
	$router->post('/connexion', [AuthController::class, 'login']);
	$router->get('/inscription', [AuthController::class, 'showRegister']);
	$router->post('/inscription', [AuthController::class, 'register']);
	$router->get('/inscription-reussie', [AuthController::class, 'showRegisterSuccess']);
	$router->get('/mot-de-passe-oublie', [PasswordResetController::class, 'showRequest']);
	$router->post('/mot-de-passe-oublie', [PasswordResetController::class, 'sendLink']);
	$router->get('/reinitialiser-mot-de-passe', [PasswordResetController::class, 'showReset']);
	$router->post('/reinitialiser-mot-de-passe', [PasswordResetController::class, 'reset']);
	$router->get('/verifier-email', [EmailVerificationController::class, 'verify']);
	$router->get('/boite-mail', [MailboxController::class, 'index']);
	$router->post('/boite-mail', [MailboxController::class, 'clear']);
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

