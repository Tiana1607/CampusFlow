<?php
namespace app\controllers;

use app\models\DemandeCompte;
use app\models\Notification;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class PasswordRequestController
{
    protected Engine $app;

    private User $users;

    private DemandeCompte $demandes;

    private Notification $notifications;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->demandes = new DemandeCompte($db);
        $this->notifications = new Notification($db);
    }

    public function showRequest(): void
    {
        $this->render(false, null, '');
    }

    public function submit(): void
    {
        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));
        $password = (string) ($this->app->request()->data->mot_de_passe ?? '');
        $confirmation = (string) ($this->app->request()->data->confirmation ?? '');

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->render(false, 'Votre session a expiré. Merci de réessayer.', $email);
            return;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->render(false, 'Veuillez saisir une adresse e-mail valide.', $email);
            return;
        }

        if (strlen($password) < 8) {
            $this->render(false, 'Le nouveau mot de passe doit contenir au moins 8 caractères.', $email);
            return;
        }

        if ($password !== $confirmation) {
            $this->render(false, 'Les mots de passe ne correspondent pas.', $email);
            return;
        }

        $user = $this->users->findByEmail($email);

        if ($user !== null
            && ($user['statut'] ?? '') === 'approuve'
            && (int) $user['actif'] === 1
            && !$this->demandes->hasPending((int) $user['id'], 'reinitialisation')
        ) {
            $this->demandes->createPassword(
                (int) $user['id'],
                password_hash($password, PASSWORD_DEFAULT),
                'reinitialisation'
            );

            $this->notifications->notifyAdmins(
                'Demande de réinitialisation du mot de passe : '
                . $user['prenom'] . ' ' . $user['nom'] . ' (' . $user['email'] . ').',
                BASE_URL . '/demandes-compte'
            );
        }

        $this->render(true, null, $email);
    }

    private function csrfValid(): bool
    {
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
    }

    private function render(bool $sent, ?string $error, string $email): void
    {
        $this->app->render('auth/forgot-password', [
            'sent' => $sent,
            'error' => $error,
            'email' => $email,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }
}
