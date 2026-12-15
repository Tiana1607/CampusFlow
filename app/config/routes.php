<?php

use app\controllers\AnnonceController;
use app\controllers\AuthController;
use app\controllers\CatalogueController;
use app\controllers\CommandeController;
use app\controllers\CatalogueAdminController;
use app\controllers\DemandeCompteController;
use app\controllers\EmailBloqueController;
use app\controllers\EmailVerificationController;
use app\controllers\EvenementController;
use app\controllers\NotificationController;
use app\controllers\JournalController;
use app\middlewares\SecurityHeadersMiddleware;
use app\controllers\ParametresController;
use app\controllers\PasswordRequestController;
use app\controllers\ProfileController;
use app\controllers\UserController;
use flight\net\Router;

require_once __DIR__ . '/../api/routes.php';

$app->map('notFound', function () use ($app): void {
	if (str_starts_with($app->request()->url, '/api')) {
		Reponse::erreur('Route introuvable', 404);
		return;
	}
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
	$router->get('/reinitialisation', [PasswordRequestController::class, 'showReset']);
	$router->post('/reinitialisation', [PasswordRequestController::class, 'reset']);
	$router->get('/verifier-email', [EmailVerificationController::class, 'verify']);
	$router->get('/renvoyer-verification', [EmailVerificationController::class, 'showResend']);
	$router->post('/renvoyer-verification', [EmailVerificationController::class, 'resend']);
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
	$router->get('/catalogue', [CatalogueController::class, 'index']);
	$router->get('/catalogue-produit', [CatalogueController::class, 'show']);
	$router->get('/catalogue-creer', [CatalogueController::class, 'create']);
	$router->post('/catalogue-creer', [CatalogueController::class, 'store']);
	$router->get('/catalogue-modifier', [CatalogueController::class, 'edit']);
	$router->post('/catalogue-modifier', [CatalogueController::class, 'update']);
	$router->post('/catalogue-supprimer', [CatalogueController::class, 'delete']);
	$router->post('/catalogue-restaurer', [CatalogueController::class, 'restore']);
	$router->post('/catalogue-statut', [CatalogueController::class, 'toggleStatut']);

	$router->get('/commandes/nouvelle', [CommandeController::class, 'catalogue']);
	$router->post('/commandes/previsualiser', [CommandeController::class, 'preview']);
	$router->post('/commandes', [CommandeController::class, 'store']);
	$router->get('/commandes', [CommandeController::class, 'index']);
	$router->get('/commandes/@id', [CommandeController::class, 'show']);
	$router->post('/commandes/@id/confirmer-paiement', [CommandeController::class, 'confirmPayment']);
	$router->post('/commandes/@id/statut', [CommandeController::class, 'updateStatus']);
	$router->post('/commandes/@id/supprimer', [CommandeController::class, 'softDelete']);
	$router->post('/commandes/@id/restaurer', [CommandeController::class, 'restore']);
	$router->get('/catalogue-admin', [CatalogueAdminController::class, 'index']);
	$router->get('/catalogue-admin/categories/nouvelle', [CatalogueAdminController::class, 'createCategory']);
	$router->post('/catalogue-admin/categories', [CatalogueAdminController::class, 'storeCategory']);
	$router->get('/catalogue-admin/categories/@id/modifier', [CatalogueAdminController::class, 'editCategory']);
	$router->post('/catalogue-admin/categories/@id/modifier', [CatalogueAdminController::class, 'updateCategory']);
	$router->post('/catalogue-admin/categories/@id/statut', [CatalogueAdminController::class, 'categoryStatus']);
	$router->post('/catalogue-admin/categories/@id/supprimer', [CatalogueAdminController::class, 'deleteCategory']);
	$router->post('/catalogue-admin/categories/@id/restaurer', [CatalogueAdminController::class, 'restoreCategory']);
	$router->get('/catalogue-admin/produits/nouveau', [CatalogueAdminController::class, 'createProduct']);
	$router->post('/catalogue-admin/produits', [CatalogueAdminController::class, 'storeProduct']);
	$router->get('/catalogue-admin/produits/@id/modifier', [CatalogueAdminController::class, 'editProduct']);
	$router->post('/catalogue-admin/produits/@id/modifier', [CatalogueAdminController::class, 'updateProduct']);
	$router->post('/catalogue-admin/produits/@id/statut', [CatalogueAdminController::class, 'productStatus']);
	$router->post('/catalogue-admin/produits/@id/supprimer', [CatalogueAdminController::class, 'deleteProduct']);
	$router->post('/catalogue-admin/produits/@id/restaurer', [CatalogueAdminController::class, 'restoreProduct']);
	$router->get('/espace-responsable', [AuthController::class, 'dashboardResponsable']);
	$router->get('/espace-administrateur', [AuthController::class, 'dashboardAdmin']);
	$router->post('/deconnexion', [AuthController::class, 'logout']);
	$router->get('/profil', [ProfileController::class, 'show']);
	$router->post('/profil', [ProfileController::class, 'update']);
	$router->post('/profil-email', [ProfileController::class, 'requestEmail']);
	$router->post('/profil-mot-de-passe', [ProfileController::class, 'requestPassword']);
	$router->get('/notifications', [NotificationController::class, 'index']);
	$router->post('/notification-lire', [NotificationController::class, 'open']);
	$router->post('/notification-tout-lire', [NotificationController::class, 'readAll']);
	$router->get('/utilisateurs', [UserController::class, 'index']);
	$router->get('/utilisateur', [UserController::class, 'show']);
	$router->get('/utilisateurs-en-attente', [UserController::class, 'pending']);
	$router->post('/utilisateur-role', [UserController::class, 'updateRole']);
	$router->post('/utilisateur-approuver', [UserController::class, 'approve']);
	$router->post('/utilisateur-refuser', [UserController::class, 'reject']);
	$router->post('/utilisateur-statut', [UserController::class, 'toggle']);
	$router->post('/utilisateur-supprimer', [UserController::class, 'delete']);
	$router->get('/utilisateurs-corbeille', [UserController::class, 'trash']);
	$router->post('/utilisateur-restaurer', [UserController::class, 'restore']);
	$router->get('/demandes-compte', [DemandeCompteController::class, 'index']);
	$router->post('/demande-compte-accepter', [DemandeCompteController::class, 'accept']);
	$router->post('/demande-compte-refuser', [DemandeCompteController::class, 'refuse']);
	$router->get('/emails-bloques', [EmailBloqueController::class, 'index']);
	$router->post('/email-bloquer', [EmailBloqueController::class, 'block']);
	$router->post('/email-debloquer', [EmailBloqueController::class, 'unblock']);
	$router->get('/journal', [JournalController::class, 'index']);
	$router->get('/parametres', [ParametresController::class, 'index']);
	$router->post('/parametres', [ParametresController::class, 'update']);

}, [SecurityHeadersMiddleware::class]);