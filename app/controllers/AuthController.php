<?php
namespace app\controllers;

use app\models\LoginAttempt;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class AuthController
{
    private const MAX_ATTEMPTS = 5;
    private const BLOCK_MINUTES = 10;

    private const DASHBOARDS = [
        'etudiant' => '/espace-etudiant',
        'responsable' => '/espace-responsable',
        'admin' => '/espace-administrateur',
    ];

    protected Engine $app;

    private User $users;

    private LoginAttempt $attempts;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->attempts = new LoginAttempt($db);
    }

    public function index(): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        $this->app->redirect($this->dashboardUrl($user['role']));
    }

    public function showLogin(): void
    {
        $user = $this->currentUser();

        if ($user !== null) {
            $this->app->redirect($this->dashboardUrl($user['role']));
            return;
        }

        $this->renderLogin(null, '');
    }

    public function login(): void
    {
        $user = $this->currentUser();

        if ($user !== null) {
            $this->app->redirect($this->dashboardUrl($user['role']));
            return;
        }

        if (!$this->checkCsrf()) {
            return;
        }

        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));
        $password = (string) ($this->app->request()->data->mot_de_passe ?? '');

        if ($email === '' || $password === '') {
            $this->renderLogin('Veuillez remplir tous les champs.', $email);
            return;
        }

        if ($this->attempts->countRecent($email, self::BLOCK_MINUTES) >= self::MAX_ATTEMPTS) {
            $this->renderLogin(
                'Trop de tentatives. Réessayez dans ' . self::BLOCK_MINUTES . ' minutes.',
                $email
            );
            return;
        }

        $user = $this->users->findByEmail($email);

        if ($user === null || !password_verify($password, $user['mot_de_passe_hash'])) {
            $this->attempts->record($email, $this->app->request()->ip ?: null);
            $this->renderLogin('Identifiants incorrects.', $email);
            return;
        }

        $this->attempts->clear($email);

        Session::login($user);
        Session::flash('success', 'Connexion réussie.');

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
        $token = (string) ($this->app->request()->data->_token ?? '');

        if (!Session::verifyCsrf($token)) {
            $this->app->halt(403, $this->app->view()->fetch('errors/403'));
            return;
        }

        Session::destroy();
        Session::start();
        Session::flash('success', 'Vous êtes déconnecté.');

        $this->app->redirect(BASE_URL . '/connexion');
    }

    private function currentUser(): ?array
    {
        $stored = Session::user();

        if ($stored === null) {
            return null;
        }

        $user = $this->users->findById((int) $stored['id']);

        if ($user === null) {
            Session::remove('user');
            Session::flash('error', 'Votre session a expiré. Veuillez vous reconnecter.');

            return null;
        }

        Session::refresh($user);

        return $user;
    }

    private function checkCsrf(): bool
    {
        $token = (string) ($this->app->request()->data->_token ?? '');

        if (Session::verifyCsrf($token)) {
            return true;
        }

        Session::remove('_csrf');
        $this->renderLogin('Votre session a expiré. Merci de réessayer.', '');

        return false;
    }

    private function renderDashboard(string $role): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        if ($user['role'] !== $role) {
            $this->app->halt(403, $this->app->view()->fetch('errors/403'));
            return;
        }

        $this->app->render('dashboard/' . $role, [
            'user' => $user,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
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
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }
}