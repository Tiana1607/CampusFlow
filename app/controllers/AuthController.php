<?php
namespace app\controllers;

use app\models\LoginAttempt;
use app\models\Notification;
use app\models\User;
use app\utils\Session;
use flight\Engine;
use PDOException;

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

    private Notification $notifications;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->attempts = new LoginAttempt($db);
        $this->notifications = new Notification($db);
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

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderLogin('Votre session a expiré. Merci de réessayer.', '');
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

        if (($user['statut'] ?? '') === 'en_attente') {
            $this->renderLogin(
                null,
                $email,
                'Votre compte est en attente de validation par un administrateur.'
            );
            return;
        }

        if (($user['statut'] ?? '') === 'refuse') {
            $this->renderLogin(
                null,
                $email,
                'Votre demande de compte a été refusée. Contactez l’administration.'
            );
            return;
        }

        if ((int) $user['actif'] !== 1) {
            $this->renderLogin(
                null,
                $email,
                'Votre compte est désactivé. Contactez l’administration.'
            );
            return;
        }

        Session::login($user);
        Session::flash('success', 'Connexion réussie.');

        $this->app->redirect($this->dashboardUrl($user['role']));
    }

    public function showRegister(): void
    {
        $user = $this->currentUser();

        if ($user !== null) {
            $this->app->redirect($this->dashboardUrl($user['role']));
            return;
        }

        $this->renderRegister(null, [
            'nom' => '',
            'prenom' => '',
            'email' => '',
        ]);
    }

    public function register(): void
    {
        $user = $this->currentUser();

        if ($user !== null) {
            $this->app->redirect($this->dashboardUrl($user['role']));
            return;
        }

        $old = [
            'nom' => trim((string) ($this->app->request()->data->nom ?? '')),
            'prenom' => trim((string) ($this->app->request()->data->prenom ?? '')),
            'email' => strtolower(trim((string) ($this->app->request()->data->email ?? ''))),
        ];

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderRegister('Votre session a expiré. Merci de réessayer.', $old);
            return;
        }

        $password = (string) ($this->app->request()->data->mot_de_passe ?? '');
        $confirmation = (string) ($this->app->request()->data->confirmation ?? '');

        $error = $this->validateRegistration($old, $password, $confirmation);

        if ($error !== null) {
            $this->renderRegister($error, $old);
            return;
        }

        try {
            $this->users->createPending(
                $old['nom'],
                $old['prenom'],
                $old['email'],
                password_hash($password, PASSWORD_DEFAULT)
            );
        } catch (PDOException $e) {
            $this->renderRegister('Cette adresse e-mail est déjà utilisée.', $old);
            return;
        }

        $this->attempts->clear($old['email']);

        $this->notifications->notifyAdmins(
            'Nouvelle inscription à valider : ' . $old['prenom'] . ' ' . $old['nom']
            . ' (' . $old['email'] . ').',
            BASE_URL . '/utilisateurs-en-attente'
        );

        Session::set('_pending_email', $old['email']);

        $this->app->redirect(BASE_URL . '/inscription-en-attente');
    }

    public function showPending(): void
    {
        $email = Session::get('_pending_email');
        Session::remove('_pending_email');

        $this->app->render('auth/register-pending', [
            'email' => is_string($email) ? $email : '',
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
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

    private function csrfValid(): bool
    {
        $token = (string) ($this->app->request()->data->_token ?? '');

        return Session::verifyCsrf($token);
    }

    private function validateRegistration(array $old, string $password, string $confirmation): ?string
    {
        if ($old['nom'] === '' || $old['prenom'] === '' || $old['email'] === '') {
            return 'Veuillez remplir tous les champs.';
        }

        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Adresse e-mail invalide.';
        }

        if ($this->users->emailExists($old['email'])) {
            return 'Cette adresse e-mail est déjà utilisée.';
        }

        if (strlen($password) < 8) {
            return 'Le mot de passe doit contenir au moins 8 caractères.';
        }

        if ($password !== $confirmation) {
            return 'Les mots de passe ne correspondent pas.';
        }

        return null;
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

    private function renderLogin(?string $error, string $email, ?string $notice = null): void
    {
        $this->app->render('auth/login', [
            'error' => $error,
            'notice' => $notice,
            'email' => $email,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }

    private function renderRegister(?string $error, array $old): void
    {
        $this->app->render('auth/register', [
            'error' => $error,
            'old' => $old,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }
}
