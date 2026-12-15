<?php
namespace app\controllers;

use app\models\DemandeCompte;
use app\models\EmailBloque;
use app\models\Journal;
use app\models\Notification;
use app\models\Token;
use app\models\User;
use app\utils\Mailer;
use app\utils\MailTemplates;
use app\utils\Session;
use flight\Engine;

class ProfileController
{
    protected Engine $app;

    private User $users;

    private DemandeCompte $demandes;

    private Notification $notifications;

    private Token $tokens;

    private EmailBloque $emailsBloques;

    private Journal $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->demandes = new DemandeCompte($db);
        $this->notifications = new Notification($db);
        $this->tokens = new Token($db);
        $this->emailsBloques = new EmailBloque($db);
        $this->journal = new Journal($db);
    }

    public function show(): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        $this->renderPage($user);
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
            'langue' => (string) ($this->app->request()->data->langue ?? 'fr'),
            'notifications' => $this->app->request()->data->notifications ? 1 : 0,
        ];

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderPage($user, [
                'values' => $values,
                'profileError' => 'Votre session a expiré. Merci de réessayer.',
            ]);
            return;
        }

        $error = $this->validateProfile($values);

        if ($error !== null) {
            $this->renderPage($user, [
                'values' => $values,
                'profileError' => $error,
            ]);
            return;
        }

        $this->users->updateProfile(
            (int) $user['id'],
            $values['nom'],
            $values['prenom'],
            $values['langue'],
            $values['notifications']
        );

        $fresh = $this->users->findById((int) $user['id']);

        if ($fresh !== null) {
            Session::refresh($fresh);
        }

        Session::flash('success', 'Vos informations ont été mises à jour.');
        $this->app->redirect(BASE_URL . '/profil');
    }

    public function requestEmail(): void
    {
        $user = $this->currentUser();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));
        $current = (string) ($this->app->request()->data->mot_de_passe_actuel ?? '');

        $emailValues = [
            'email' => $email,
            'mot_de_passe_actuel' => '',
        ];

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderPage($user, [
                'emailValues' => $emailValues,
                'emailError' => 'Votre session a expiré. Merci de réessayer.',
            ]);
            return;
        }

        $error = $this->validateEmailRequest($user, $email, $current);

        if ($error !== null) {
            $this->renderPage($user, [
                'emailValues' => $emailValues,
                'emailError' => $error,
            ]);
            return;
        }

        $token = $this->tokens->create(
            (int) $user['id'],
            'changement_email',
            $email,
            $this->emailTokenTtl()
        );

        $mail = MailTemplates::emailChange(
            (string) $user['prenom'],
            $email,
            absolute_url('/verifier-email?token=' . urlencode($token))
        );

        $sent = Mailer::send($email, $mail['subject'], $mail['html'], $mail['text']);

        $this->journal->log(
            (int) $user['id'],
            'demande_changement_email',
            'user',
            (int) $user['id'],
            'Demande de changement d’adresse : ' . $user['email'] . ' → ' . $email
        );

        if (!$sent) {
            Session::flash(
                'error',
                'Le lien de confirmation n’a pas pu être envoyé. Vérifiez l’adresse et réessayez.'
            );
            $this->app->redirect(BASE_URL . '/profil');
            return;
        }

        Session::flash(
            'success',
            'Un lien de confirmation a été envoyé à ' . $email
            . '. Votre adresse actuelle reste active tant que vous n’avez pas confirmé.'
        );
        $this->app->redirect(BASE_URL . '/profil');
    }

    public function requestPassword(): void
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
            $this->renderPage($user, [
                'passwordError' => 'Votre session a expiré. Merci de réessayer.',
            ]);
            return;
        }

        $error = $this->validatePasswordRequest($user, $current, $new, $confirmation);

        if ($error !== null) {
            $this->renderPage($user, ['passwordError' => $error]);
            return;
        }

        $this->demandes->createPassword(
            (int) $user['id'],
            password_hash($new, PASSWORD_DEFAULT),
            'mot_de_passe'
        );

        $this->notifications->notifyAdmins(
            'Demande de changement de mot de passe : ' . $user['prenom'] . ' ' . $user['nom']
            . ' (' . $user['email'] . ').',
            BASE_URL . '/demandes-compte'
        );

        Session::flash(
            'success',
            'Votre demande de changement de mot de passe a été transmise. Un administrateur doit la valider.'
        );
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
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
    }

    private function validateProfile(array $values): ?string
    {
        if ($values['nom'] === '' || $values['prenom'] === '') {
            return 'Le nom et le prénom sont obligatoires.';
        }

        if (strlen($values['nom']) > 100 || strlen($values['prenom']) > 100) {
            return 'Le nom et le prénom ne doivent pas dépasser 100 caractères.';
        }

        if (!in_array($values['langue'], ['fr', 'en'], true)) {
            return 'Langue invalide.';
        }

        return null;
    }

    private function validateEmailRequest(array $user, string $email, string $current): ?string
    {
        $hash = $this->users->passwordHashById((int) $user['id']);

        if ($hash === null || !password_verify($current, $hash)) {
            return 'Votre mot de passe actuel est incorrect.';
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Veuillez saisir une adresse e-mail valide.';
        }

        if ($email === strtolower((string) $user['email'])) {
            return 'Cette adresse est déjà votre adresse actuelle.';
        }

        if ($this->emailsBloques->isBlocked($email)) {
            return 'Cette adresse e-mail ne peut pas être utilisée.';
        }

        if ($this->users->emailExistsForOther($email, (int) $user['id'])) {
            return 'Cette adresse e-mail est déjà utilisée.';
        }

        $cooldown = defined('EMAIL_RESEND_COOLDOWN_SECONDS')
            ? max(0, (int) EMAIL_RESEND_COOLDOWN_SECONDS)
            : 60;
        $last = $this->tokens->lastCreatedAt((int) $user['id'], 'changement_email');

        if ($cooldown > 0 && $last !== null) {
            $timestamp = strtotime($last . ' UTC');

            if ($timestamp !== false && time() - $timestamp < $cooldown) {
                return 'Un lien de confirmation a déjà été envoyé récemment. Patientez une minute avant de réessayer.';
            }
        }

        return null;
    }

    private function validatePasswordRequest(array $user, string $current, string $new, string $confirmation): ?string
    {
        $hash = $this->users->passwordHashById((int) $user['id']);

        if ($hash === null || !password_verify($current, $hash)) {
            return 'Votre mot de passe actuel est incorrect.';
        }

        if (strlen($new) < 8) {
            return 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        }

        if ($new !== $confirmation) {
            return 'Les mots de passe ne correspondent pas.';
        }

        if (password_verify($new, $hash)) {
            return 'Le nouveau mot de passe doit être différent de l’actuel.';
        }

        if ($this->demandes->hasPending((int) $user['id'], 'mot_de_passe')) {
            return 'Une demande de changement de mot de passe est déjà en attente.';
        }

        return null;
    }

    private function emailTokenTtl(): int
    {
        return defined('EMAIL_TOKEN_TTL_MINUTES')
            ? max(5, (int) EMAIL_TOKEN_TTL_MINUTES)
            : 1440;
    }

    private function renderPage(array $user, array $overrides = []): void
    {
        $values = array_merge([
            'nom' => (string) $user['nom'],
            'prenom' => (string) $user['prenom'],
            'langue' => (string) ($user['langue'] ?? 'fr'),
            'notifications' => (int) ($user['notifications_actives'] ?? 1),
        ], is_array($overrides['values'] ?? null) ? $overrides['values'] : []);

        $emailValues = array_merge([
            'email' => '',
            'mot_de_passe_actuel' => '',
        ], is_array($overrides['emailValues'] ?? null) ? $overrides['emailValues'] : []);

        $demandes = $this->demandes->pendingForUser((int) $user['id'], 10);
        $hasEmailPending = false;
        $hasPasswordPending = false;

        foreach ($demandes as $demande) {
            if ($demande['statut'] !== 'en_attente') {
                continue;
            }

            if ($demande['type'] === 'email') {
                $hasEmailPending = true;
            }

            if ($demande['type'] === 'mot_de_passe') {
                $hasPasswordPending = true;
            }
        }

        $this->app->render('profile/show', [
            'user' => $user,
            'values' => $values,
            'emailValues' => $emailValues,
            'profileError' => $overrides['profileError'] ?? null,
            'emailError' => $overrides['emailError'] ?? null,
            'passwordError' => $overrides['passwordError'] ?? null,
            'demandes' => $demandes,
            'hasEmailPending' => $hasEmailPending,
            'hasPasswordPending' => $hasPasswordPending,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
            'dashboardUrl' => $this->dashboardUrl((string) $user['role']),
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
