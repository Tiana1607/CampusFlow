<?php
namespace app\controllers;

use app\models\DevMailbox;
use app\models\LoginAttempt;
use app\models\Token;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class ProfileController
{
    private const VERIFICATION_MINUTES = 1440;

    protected Engine $app;

    private User $users;

    private Token $tokens;

    private LoginAttempt $attempts;

    private DevMailbox $mailbox;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->tokens = new Token($db);
        $this->attempts = new LoginAttempt($db);
        $this->mailbox = new DevMailbox();
    }

    public function show(): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        $this->render($user, null, null, $this->profileValues($user));
    }

    public function update(): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        $values = [
            'nom' => trim((string) ($this->app->request()->data->nom ?? '')),
            'prenom' => trim((string) ($this->app->request()->data->prenom ?? '')),
            'email' => strtolower(trim((string) ($this->app->request()->data->email ?? ''))),
            'langue' => (string) ($this->app->request()->data->langue ?? 'fr'),
            'notifications' => $this->app->request()->data->notifications ? 1 : 0,
        ];

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->render($user, 'Votre session a expiré. Merci de réessayer.', null, $values);
            return;
        }

        $error = $this->validateProfile($values, (int) $user['id']);

        if ($error !== null) {
            $this->render($user, $error, null, $values);
            return;
        }

        $emailChanged = $values['email'] !== strtolower((string) $user['email']);

        $this->users->updateProfile(
            (int) $user['id'],
            $values['nom'],
            $values['prenom'],
            $values['email'],
            $values['langue'],
            $values['notifications']
        );

        if ($emailChanged) {
            $this->users->markEmailUnverified((int) $user['id']);

            $token = $this->tokens->create((int) $user['id'], 'verification', self::VERIFICATION_MINUTES);
            $link = BASE_URL . '/verifier-email?token=' . urlencode($token);

            $this->mailbox->add(
                $values['email'],
                'Vérification de votre adresse e-mail CampusFlow',
                $link
            );

            error_log('Lien de vérification CampusFlow : ' . $link);
        }

        $fresh = $this->users->findById((int) $user['id']);

        if ($fresh !== null) {
            Session::refresh($fresh);
        }

        Session::flash(
            'success',
            $emailChanged
            ? 'Profil mis à jour. Vérifiez votre nouvelle adresse e-mail.'
            : 'Profil mis à jour.'
        );

        $this->app->redirect(BASE_URL . '/profil');
    }

    public function updatePassword(): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        $current = (string) ($this->app->request()->data->mot_de_passe_actuel ?? '');
        $new = (string) ($this->app->request()->data->nouveau_mot_de_passe ?? '');
        $confirmation = (string) ($this->app->request()->data->confirmation ?? '');

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->render($user, null, 'Votre session a expiré. Merci de réessayer.', $this->profileValues($user));
            return;
        }

        $hash = $this->users->passwordHashById((int) $user['id']);

        if ($hash === null || !password_verify($current, $hash)) {
            $this->render($user, null, 'L\'ancien mot de passe est incorrect.', $this->profileValues($user));
            return;
        }

        if (strlen($new) < 8) {
            $this->render($user, null, 'Le nouveau mot de passe doit contenir au moins 8 caractères.', $this->profileValues($user));
            return;
        }

        if ($new !== $confirmation) {
            $this->render($user, null, 'Les mots de passe ne correspondent pas.', $this->profileValues($user));
            return;
        }

        $this->users->updatePassword((int) $user['id'], password_hash($new, PASSWORD_DEFAULT));
        $this->attempts->clear((string) $user['email']);

        Session::login($user);
        Session::flash('success', 'Mot de passe modifié.');

        $this->app->redirect(BASE_URL . '/profil');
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

    private function validateProfile(array $values, int $userId): ?string
    {
        if ($values['nom'] === '' || $values['prenom'] === '' || $values['email'] === '') {
            return 'Veuillez remplir tous les champs.';
        }

        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            return 'Adresse e-mail invalide.';
        }

        if (!in_array($values['langue'], ['fr', 'en'], true)) {
            return 'Langue invalide.';
        }

        if ($this->users->emailExistsForOther($values['email'], $userId)) {
            return 'Cette adresse e-mail est déjà utilisée.';
        }

        return null;
    }

    private function profileValues(array $user): array
    {
        return [
            'nom' => (string) $user['nom'],
            'prenom' => (string) $user['prenom'],
            'email' => (string) $user['email'],
            'langue' => (string) ($user['langue'] ?? 'fr'),
            'notifications' => (int) ($user['notifications_actives'] ?? 1),
        ];
    }

    private function render(array $user, ?string $profileError, ?string $passwordError, array $values): void
    {
        $this->app->render('profile/show', [
            'user' => $user,
            'values' => $values,
            'profileError' => $profileError,
            'passwordError' => $passwordError,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
            'dashboardUrl' => $this->dashboardUrl((string) $user['role']),
            'mailDev' => DevMailbox::isAvailable(),
        ]);
    }

    private function dashboardUrl(string $role): string
    {
        $urls = [
            'etudiant' => '/espace-etudiant',
            'responsable' => '/espace-responsable',
            'admin' => '/espace-administrateur',
        ];

        return BASE_URL . ($urls[$role] ?? '/');
    }
}