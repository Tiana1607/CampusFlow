<?php

use app\controllers\AnnonceController;
use app\controllers\AuthController;
use app\controllers\DemandeCompteController;
use app\controllers\EvenementController;
use app\controllers\EmailVerificationController;
use app\controllers\EvenementController;
use app\controllers\MailboxController;
use app\controllers\PasswordResetController;
use app\middlewares\SecurityHeadersMiddleware;
use app\controllers\PasswordRequestController;
use app\controllers\ProfileController;
use app\controllers\SalleController;
use app\controllers\NotificationController;
use app\controllers\UserController;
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
	$router->get('/inscription-en-attente', [AuthController::class, 'showPending']);
	$router->get('/mot-de-passe-oublie', [PasswordRequestController::class, 'showRequest']);
	$router->post('/mot-de-passe-oublie', [PasswordRequestController::class, 'submit']);
	$router->get('/espace-etudiant', [AuthController::class, 'dashboardEtudiant']);
	$router->get('/annonces', [AnnonceController::class, 'index']);
	$router->get('/gestion-annonces', [AnnonceController::class, 'manage']);
	$router->get('/gestion-annonces/nouvelle', [AnnonceController::class, 'create']);
	$router->post('/gestion-annonces/nouvelle', [AnnonceController::class, 'store']);
	$router->get('/gestion-annonces/@id/modifier', [AnnonceController::class, 'edit']);
	$router->post('/gestion-annonces/@id/modifier', [AnnonceController::class, 'update']);
	$router->post('/gestion-annonces/@id/supprimer', [AnnonceController::class, 'delete']);
	$router->post('/gestion-annonces/@id/restaurer', [AnnonceController::class, 'restore']);
	$router->get('/annonces/@id', [AnnonceController::class, 'show']);
	$router->get('/evenements', [EvenementController::class, 'index']);
	$router->get('/evenements/nouveau', [EvenementController::class, 'create']);
	$router->post('/evenements/nouveau', [EvenementController::class, 'store']);
	$router->get('/evenements/@id/modifier', [EvenementController::class, 'edit']);
	$router->post('/evenements/@id/modifier', [EvenementController::class, 'update']);
	$router->post('/evenements/@id/supprimer', [EvenementController::class, 'delete']);
	$router->post('/evenements/@id/restaurer', [EvenementController::class, 'restore']);
	$router->get('/evenements/@id', [EvenementController::class, 'show']);
	$router->get('/evenements', [EvenementController::class, 'index']);
	$router->get('/espace-responsable', [AuthController::class, 'dashboardResponsable']);
	$router->get('/espace-administrateur', [AuthController::class, 'dashboardAdmin']);
	$router->post('/deconnexion', [AuthController::class, 'logout']);
	$router->get('/profil', [ProfileController::class, 'show']);
	$router->post('/profil', [ProfileController::class, 'update']);
	$router->post('/profil-email', [ProfileController::class, 'requestEmail']);
	$router->post('/profil-mot-de-passe', [ProfileController::class, 'requestPassword']);
	$router->get('/salles', [SalleController::class, 'index']);
	$router->get('/salle', [SalleController::class, 'show']);
	$router->get('/salle-creer', [SalleController::class, 'create']);
	$router->post('/salle-creer', [SalleController::class, 'store']);
	$router->get('/salle-modifier', [SalleController::class, 'edit']);
	$router->post('/salle-modifier', [SalleController::class, 'update']);
	$router->post('/salle-supprimer', [SalleController::class, 'delete']);
	$router->get('/notifications', [NotificationController::class, 'index']);
	$router->post('/notification-lire', [NotificationController::class, 'open']);
	$router->post('/notification-tout-lire', [NotificationController::class, 'readAll']);
	$router->get('/utilisateurs', [UserController::class, 'index']);
	$router->get('/utilisateur', [UserController::class, 'show']);
	$router->get('/utilisateurs-en-attente', [UserController::class, 'pending']);
	$router->post('/utilisateur-approuver', [UserController::class, 'approve']);
	$router->post('/utilisateur-refuser', [UserController::class, 'reject']);
	$router->post('/utilisateur-statut', [UserController::class, 'toggle']);
	$router->post('/utilisateur-supprimer', [UserController::class, 'delete']);
	$router->get('/utilisateurs-corbeille', [UserController::class, 'trash']);
	$router->post('/utilisateur-restaurer', [UserController::class, 'restore']);
	$router->get('/demandes-compte', [DemandeCompteController::class, 'index']);
	$router->post('/demande-compte-accepter', [DemandeCompteController::class, 'accept']);
	$router->post('/demande-compte-refuser', [DemandeCompteController::class, 'refuse']);


}, [SecurityHeadersMiddleware::class]);