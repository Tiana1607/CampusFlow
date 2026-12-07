<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\User;
use app\utils\Session;
use flight\Engine;

class AuthController
{
    private const DASHBOARDS = [
        'etudiant' => '/espace-etudiant',
        'responsable' => '/espace-responsable',
        'admin' => '/espace-administrateur',
    ];

    protected Engine $app;

    private User $users;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->users = new User($app->db());
    }

    public function index(): void
    {
        $user = Session::user();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        $this->app->redirect($this->dashboardUrl($user['role']));
    }

    public function showLogin(): void
    {
        $user = Session::user();

        if ($user !== null) {
            $this->app->redirect($this->dashboardUrl($user['role']));
            return;
        }

        $this->renderLogin(null, '');
    }

    public function login(): void
    {
        $email = trim((string) ($this->app->request()->data->email ?? ''));
        $password = (string) ($this->app->request()->data->mot_de_passe ?? '');

        if ($email === '' || $password === '') {
            $this->renderLogin('Veuillez remplir tous les champs.', $email);
            return;
        }

        $user = $this->users->findByEmail($email);

        if ($user === null || !password_verify($password, $user['mot_de_passe_hash'])) {
            $this->renderLogin('Email ou mot de passe incorrect.', $email);
            return;
        }

        Session::login($user);

        $this->app->redirect($this->dashboardUrl($user['role']));
    }

    public function dashboardEtudiant(): void
    {
        $this->renderDashboard('etudiant');
    }

    public function dashboardResponsable(): void
    {
        $this->renderDashboard('responsable');
    }

    public function dashboardAdmin(): void
    {
        $this->renderDashboard('admin');
    }

    public function logout(): void
    {
        Session::destroy();

        $this->app->redirect(BASE_URL . '/connexion');
    }

    private function renderDashboard(string $role): void
    {
        $user = Session::user();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        if ($user['role'] !== $role) {
            $this->app->response()->status(403);
            $this->app->render('errors/error', ['code' => 403]);
            return;
        }

        $this->app->render('dashboard/' . $role, [
            'user' => $user,
        ]);
    }

    private function dashboardUrl(string $role): string
    {
        return BASE_URL . (self::DASHBOARDS[$role] ?? '/connexion');
    }

    private function renderLogin(?string $error, string $email): void
    {
        $this->app->render('auth/login', [
            'error' => $error,
            'email' => $email,
        ]);
    }
}
