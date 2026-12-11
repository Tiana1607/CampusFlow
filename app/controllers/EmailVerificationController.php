<?php
namespace app\controllers;

use app\models\EmailBloque;
use app\models\Journal;
use app\models\Notification;
use app\models\Token;
use app\models\User;
use app\utils\EmailCooldown;
use app\utils\Mailer;
use app\utils\MailTemplates;
use app\utils\Session;
use flight\Engine;

class EmailVerificationController
{
    protected Engine $app;

    private User $users;

    private Token $tokens;

    private EmailBloque $emailsBloques;

    private Journal $journal;

    private Notification $notifications;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->tokens = new Token($db);
        $this->emailsBloques = new EmailBloque($db);
        $this->journal = new Journal($db);
        $this->notifications = new Notification($db);
    }

    public function verify(): void
    {
        $token = $this->app->request()->query->token ?? '';
        $token = is_string($token) ? trim($token) : '';

        if ($token === '') {
            $this->render('invalid', 'Ce lien de confirmation est incomplet ou invalide.');
            return;
        }

        $row = $this->tokens->findValid($token);

        if ($row === null) {
            $this->render(
                'invalid',
                'Ce lien de confirmation est invalide, a déjà été utilisé ou a expiré. '
                . 'Vous pouvez demander un nouvel e-mail.'
            );
            return;
        }

        $type = (string) $row['type'];
        $userId = (int) $row['user_id'];

        if ($type === 'inscription') {
            $this->verifyRegistration($row, $userId);
            return;
        }

        if ($type === 'changement_email') {
            $this->verifyEmailChange($row, $userId);
            return;
        }

        $this->render('invalid', 'Ce lien de confirmation n’est pas reconnu.');
    }

    public function showResend(): void
    {
        $email = $this->app->request()->query->email ?? Session::get('_pending_email', '');
        $email = is_string($email) ? strtolower(trim($email)) : '';

        $this->renderResend($email, null, null, EmailCooldown::remaining());
    }

    public function resend(): void
    {
        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderResend($email, 'Votre session a expiré. Merci de réessayer.');
            return;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->renderResend($email, 'Veuillez saisir une adresse e-mail valide.');
            return;
        }

        // Cooldown de 30 s entre deux demandes, mémorisé en session pour
        // s'appliquer de la même façon à toutes les adresses (anti-énumération).
        $remaining = EmailCooldown::remaining();

        if ($remaining > 0) {
            $this->renderResend(
                $email,
                null,
                'Une demande de renvoi a déjà été effectuée. Merci de patienter encore '
                . $remaining . ' seconde' . ($remaining > 1 ? 's' : '') . '.',
                $remaining
            );
            return;
        }

        $user = $this->users->findByEmail($email);

        if ($user !== null
            && ($user['email_verified_at'] ?? null) === null
            && ($user['statut'] ?? '') === 'en_attente'
            && !$this->emailsBloques->isBlocked($email)
        ) {
            $userId = (int) $user['id'];

            if ($this->canResend($userId)) {
                $token = $this->tokens->create($userId, 'inscription', null, $this->emailTokenTtl());

                $mail = MailTemplates::verification(
                    (string) $user['prenom'],
                    absolute_url('/verifier-email?token=' . urlencode($token))
                );

                Mailer::send($email, $mail['subject'], $mail['html'], $mail['text']);

                $this->journal->log(
                    $userId,
                    'renvoi_verification',
                    'user',
                    $userId,
                    'Renvoi de l’e-mail de confirmation à ' . $email
                );
            }
        }

        EmailCooldown::start();

        // Réponse volontairement neutre pour éviter l'énumération de comptes.
        $this->renderResend(
            $email,
            null,
            'Si un compte non confirmé existe pour cette adresse, un nouvel e-mail vient d’être envoyé.',
            EmailCooldown::seconds()
        );
    }

    private function verifyRegistration(array $row, int $userId): void
    {
        $email = strtolower(trim((string) $row['email']));

        if ($this->emailsBloques->isBlocked($email)) {
            $this->render(
                'invalid',
                'Cette adresse e-mail a été bloquée par l’administration. Contactez-la si nécessaire.',
                $email
            );
            return;
        }

        if (!$this->users->verifyEmail($userId)) {
            $this->render('invalid', 'Impossible de confirmer ce compte. Contactez l’administration.', $email);
            return;
        }

        $this->tokens->consume((int) $row['id']);

        $this->journal->log(
            $userId,
            'email_verifie',
            'user',
            $userId,
            'Adresse e-mail confirmée : ' . $email
        );

        $this->notifications->notifyAdmins(
            'Nouveau compte confirmé : ' . $row['prenom'] . ' ' . $row['nom'] . ' (' . $email . ').',
            BASE_URL . '/utilisateurs'
        );

        $user = $this->users->findById($userId);

        if ($user === null) {
            $this->render('success', 'Votre adresse e-mail est confirmée. Vous pouvez vous connecter.', $email);
            return;
        }

        Session::login($user);
        Session::flash('success', 'Votre adresse e-mail est confirmée. Bienvenue sur CampusFlow !');

        $this->app->redirect($this->dashboardUrl((string) $user['role']));
    }

    private function verifyEmailChange(array $row, int $userId): void
    {
        $newEmail = strtolower(trim((string) ($row['email_cible'] ?? '')));
        $oldEmail = strtolower(trim((string) $row['email']));

        if ($newEmail === '' || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $this->render('invalid', 'La nouvelle adresse e-mail est invalide.', $oldEmail);
            return;
        }

        if ($this->emailsBloques->isBlocked($newEmail)) {
            $this->render(
                'invalid',
                'Cette nouvelle adresse e-mail a été bloquée par l’administration.',
                $oldEmail
            );
            return;
        }

        if ($this->users->emailExistsForOther($newEmail, $userId)) {
            $this->render(
                'invalid',
                'Cette adresse e-mail est déjà utilisée par un autre compte.',
                $oldEmail
            );
            return;
        }

        if (!$this->users->confirmEmailChange($userId, $newEmail)) {
            $this->render('invalid', 'Impossible de mettre à jour l’adresse e-mail.', $oldEmail);
            return;
        }

        $this->tokens->consume((int) $row['id']);

        $this->journal->log(
            $userId,
            'email_modifie',
            'user',
            $userId,
            'Adresse e-mail modifiée : ' . $oldEmail . ' → ' . $newEmail
        );

        $this->notifications->notifyAdmins(
            'Changement d’adresse e-mail confirmé : ' . $row['prenom'] . ' ' . $row['nom']
            . ' (' . $oldEmail . ' → ' . $newEmail . ').',
            BASE_URL . '/utilisateur?id=' . $userId
        );

        $sessionUser = Session::user();

        if ($sessionUser !== null && (int) $sessionUser['id'] === $userId) {
            $fresh = $this->users->findById($userId);

            if ($fresh !== null) {
                Session::refresh($fresh);
            }
        }

        Session::flash('success', 'Votre nouvelle adresse e-mail est confirmée.');

        $destination = $sessionUser !== null && (int) $sessionUser['id'] === $userId
            ? '/profil'
            : '/connexion';

        $this->app->redirect(BASE_URL . $destination);
    }

    private function canResend(int $userId): bool
    {
        $cooldown = defined('EMAIL_RESEND_COOLDOWN_SECONDS')
            ? max(0, (int) EMAIL_RESEND_COOLDOWN_SECONDS)
            : 30;
        $maxPerHour = defined('EMAIL_RESEND_MAX_PER_HOUR')
            ? max(1, (int) EMAIL_RESEND_MAX_PER_HOUR)
            : 5;

        if ($cooldown > 0) {
            $last = $this->tokens->lastCreatedAt($userId, 'inscription');

            if ($last !== null) {
                $timestamp = strtotime($last . ' UTC');

                if ($timestamp !== false && time() - $timestamp < $cooldown) {
                    return false;
                }
            }
        }

        return $this->tokens->countRecent($userId, 'inscription', 60) < $maxPerHour;
    }

    private function csrfValid(): bool
    {
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
    }

    private function emailTokenTtl(): int
    {
        return defined('EMAIL_TOKEN_TTL_MINUTES')
            ? max(5, (int) EMAIL_TOKEN_TTL_MINUTES)
            : 1440;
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

    private function render(string $state, string $message, string $email = ''): void
    {
        // Évite de transmettre le jeton via l'en-tête Referer.
        $this->app->response()->header('Referrer-Policy', 'no-referrer');

        $this->app->render('auth/verify-email', [
            'state' => $state,
            'message' => $message,
            'email' => $email,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }

    private function renderResend(string $email, ?string $error, ?string $notice = null, int $cooldown = 0): void
    {
        $this->app->render('auth/resend-verification', [
            'email' => $email,
            'error' => $error,
            'notice' => $notice,
            'cooldown' => max(0, $cooldown),
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }
}
