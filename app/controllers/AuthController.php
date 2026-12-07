<?php

declare(strict_types=1);

namespace app\controllers;

use flight\Engine;

/**
 * Authentification minimale : login, accueil, logout.
 * Pas encore de gestion de rôles ni de CSS.
 */
class AuthController
{
    protected Engine $app;

    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    /**
     * Affiche le formulaire de connexion.
     */
    public function showLogin(): void
    {
        if (!empty($_SESSION['user_id'])) {
            $this->app->redirect(BASE_URL . '/accueil');
            return;
        }

        $this->app->render('auth/login', [
            'error' => null,
            'email' => '',
        ]);
    }

    /**
     * Vérifie l'email et le mot de passe, puis ouvre la session.
     */
    public function login(): void
    {
        $email = trim((string) ($this->app->request()->data->email ?? ''));
        $password = (string) ($this->app->request()->data->mot_de_passe ?? '');

        if ($email === '' || $password === '') {
            $this->renderLogin('Veuillez remplir tous les champs.', $email);
            return;
        }

        $user = $this->app->db()->fetchRow(
            'SELECT id, nom, prenom, email, mot_de_passe_hash
             FROM users
             WHERE email = ? AND actif = 1 AND deleted_at IS NULL',
            [$email]
        );

        if (!isset($user['id']) || !password_verify($password, (string) $user['mot_de_passe_hash'])) {
            $this->renderLogin('Email ou mot de passe incorrect.', $email);
            return;
        }

        // Nouvel identifiant de session après connexion.
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];

        $this->app->redirect(BASE_URL . '/accueil');
    }

    /**
     * Page affichée après connexion.
     */
    public function home(): void
    {
        $userId = $_SESSION['user_id'] ?? null;

        if ($userId === null) {
            $this->app->redirect(BASE_URL . '/login');
            return;
        }

        $user = $this->app->db()->fetchRow(
            'SELECT id, nom, prenom, email
             FROM users
             WHERE id = ? AND actif = 1 AND deleted_at IS NULL',
            [(int) $userId]
        );

        if (!isset($user['id'])) {
            $this->logout();
            return;
        }

        $this->app->render('accueil', [
            'user' => $user,
        ]);
    }

    /**
     * Déconnexion et destruction de la session.
     */
    public function logout(): void
    {
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();

            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }

        session_destroy();

        $this->app->redirect(BASE_URL . '/login');
    }

    private function renderLogin(string $error, string $email): void
    {
        $this->app->render('auth/login', [
            'error' => $error,
            'email' => $email,
        ]);
    }
}
