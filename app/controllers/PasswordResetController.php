<?php
namespace app\controllers;

use app\models\LoginAttempt;
use app\models\Token;
use app\models\User;
use app\utils\Session;
use app\models\DevMailbox;
use flight\Engine;

class PasswordResetController
{
    private const RESET_MINUTES = 60;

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

    public function showRequest(): void
    {
        $this->renderRequest(false, null, '');
    }

    public function sendLink(): void
    {
        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderRequest(false, 'Votre session a expiré. Merci de réessayer.', '');
            return;
        }

        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->renderRequest(false, 'Veuillez saisir une adresse e-mail valide.', $email);
            return;
        }

        $user = $this->users->findByEmail($email);

        if ($user !== null) {
            $userId = (int) $user['id'];

            $this->tokens->deleteUnused($userId, 'reset');

            $token = $this->tokens->create($userId, 'reset', self::RESET_MINUTES);
            $link = BASE_URL . '/reinitialiser-mot-de-passe?token=' . urlencode($token);

            $this->mailbox->add(
                $email,
                'Réinitialisation de votre mot de passe CampusFlow',
                $link
            );

            error_log('Lien de réinitialisation CampusFlow : ' . $link);
        }

        $this->renderRequest(true, null, $email);
    }

    public function showReset(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');

        if ($this->findValidReset($token) === null) {
            $this->renderReset(null, '', false);
            return;
        }

        $this->renderReset(null, $token, true);
    }

    public function reset(): void
    {
        $token = (string) ($this->app->request()->data->token ?? '');
        $password = (string) ($this->app->request()->data->mot_de_passe ?? '');
        $confirmation = (string) ($this->app->request()->data->confirmation ?? '');

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderReset(
                'Votre session a expiré. Merci de réessayer.',
                $token,
                $this->findValidReset($token) !== null
            );
            return;
        }

        $row = $this->findValidReset($token);

        if ($row === null) {
            $this->renderReset(null, '', false);
            return;
        }

        if (strlen($password) < 8) {
            $this->renderReset('Le mot de passe doit contenir au moins 8 caractères.', $token, true);
            return;
        }

        if ($password !== $confirmation) {
            $this->renderReset('Les mots de passe ne correspondent pas.', $token, true);
            return;
        }

        $userId = (int) $row['user_id'];
        $user = $this->users->findById($userId);

        if ($user === null) {
            $this->renderReset(null, '', false);
            return;
        }

        $this->users->updatePassword($userId, password_hash($password, PASSWORD_DEFAULT));
        $this->tokens->markUsed((int) $row['id']);
        $this->tokens->deleteUnused($userId, 'reset');
        $this->attempts->clear($user['email']);

        Session::flash('success', 'Mot de passe modifié. Vous pouvez vous connecter.');

        $this->app->redirect(BASE_URL . '/connexion');
    }

    private function findValidReset(string $token): ?array
    {
        $row = $this->tokens->findValid($token, 'reset');

        if ($row === null) {
            return null;
        }

        if ($this->users->findById((int) $row['user_id']) === null) {
            return null;
        }

        return $row;
    }

    private function csrfValid(): bool
    {
        $token = (string) ($this->app->request()->data->_token ?? '');

        return Session::verifyCsrf($token);
    }

    private function renderRequest(bool $sent, ?string $error, string $email): void
    {
        $this->app->render('auth/forgot-password', [
            'sent' => $sent,
            'error' => $error,
            'email' => $email,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
            'mailDev' => defined('MAIL_DEV') && MAIL_DEV === true,
        ]);
    }

    private function renderReset(?string $error, string $token, bool $valid): void
    {
        $this->app->render('auth/reset-password', [
            'error' => $error,
            'token' => $token,
            'valid' => $valid,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }
}