<?php
namespace app\controllers;

use app\models\ReinitialisationMotDePasse;
use app\models\User;
use app\utils\Mailer;
use app\utils\Session;
use flight\Engine;
use Throwable;

class PasswordRequestController
{
    protected Engine $app;

    private User $users;

    private ReinitialisationMotDePasse $reinitialisations;

    private Mailer $mailer;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->reinitialisations = new ReinitialisationMotDePasse($db);

        $config = (array) $app->get('config');

        $this->mailer = new Mailer((array) ($config['mail'] ?? []));
    }

    public function showRequest(): void
    {
        $this->renderRequest(false, null, '');
    }

    public function submit(): void
    {
        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderRequest(false, 'Votre session a expiré. Merci de réessayer.', $email);
            return;
        }

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->renderRequest(false, 'Veuillez saisir une adresse e-mail valide.', $email);
            return;
        }

        $ip = $this->app->request()->ip ?: null;

        if (
            $this->reinitialisations->recentForEmail($email) >= ReinitialisationMotDePasse::MAX_DEMANDES
            || $this->reinitialisations->recentForIp($ip) >= ReinitialisationMotDePasse::MAX_DEMANDES
        ) {
            $this->renderRequest(
                false,
                'Trop de demandes de réinitialisation. Réessayez dans quelques minutes.',
                $email
            );
            return;
        }

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $user = $this->users->findByEmail($email);
        $eligible = $user !== null
            && ($user['statut'] ?? '') === 'approuve'
            && (int) $user['actif'] === 1;

        $this->reinitialisations->create(
            $eligible ? (int) $user['id'] : null,
            $email,
            $tokenHash,
            $ip
        );

        if ($eligible) {
            $this->sendResetLink($user, $token);
        }

        $this->renderRequest(true, null, $email);
    }

    public function showReset(): void
    {
        $token = trim((string) ($this->app->request()->query->jeton ?? ''));
        $valid = $this->validToken($token);

        $this->renderReset($valid !== null, $token, null);
    }

    public function reset(): void
    {
        $token = trim((string) ($this->app->request()->data->jeton ?? ''));
        $password = (string) ($this->app->request()->data->mot_de_passe ?? '');
        $confirmation = (string) ($this->app->request()->data->confirmation ?? '');
        $valid = $this->validToken($token);

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderReset($valid !== null, $token, 'Votre session a expiré. Merci de réessayer.');
            return;
        }

        if ($valid === null) {
            $this->renderReset(false, '', null);
            return;
        }

        if (strlen($password) < 8) {
            $this->renderReset(true, $token, 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
            return;
        }

        if ($password !== $confirmation) {
            $this->renderReset(true, $token, 'Les mots de passe ne correspondent pas.');
            return;
        }

        $ok = $this->reinitialisations->consume(
            hash('sha256', $token),
            password_hash($password, PASSWORD_DEFAULT)
        );

        if (!$ok) {
            $this->renderReset(false, '', null);
            return;
        }

        Session::flash('success', 'Votre mot de passe a été réinitialisé. Vous pouvez maintenant vous connecter.');
        $this->app->redirect(BASE_URL . '/connexion');
    }

    private function validToken(string $token): ?array
    {
        if ($token === '') {
            return null;
        }

        return $this->reinitialisations->findValid(hash('sha256', $token));
    }

    private function sendResetLink(array $user, string $token): void
    {
        $link = $this->absoluteUrl('/reinitialisation?jeton=' . urlencode($token));
        $nom = trim((string) $user['prenom'] . ' ' . (string) $user['nom']);
        $minutes = ReinitialisationMotDePasse::VALIDITE_MINUTES;

        $html = '<p>Bonjour ' . e($nom) . ',</p>'
            . '<p>Une réinitialisation de votre mot de passe CampusFlow a été demandée.</p>'
            . '<p><a href="' . e($link) . '">Choisir un nouveau mot de passe</a></p>'
            . '<p>Ce lien est valable ' . $minutes . ' minutes et ne peut être utilisé qu’une seule fois.</p>'
            . '<p>Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.</p>';

        $text = 'Bonjour ' . $nom . ",\n\n"
            . "Une réinitialisation de votre mot de passe CampusFlow a été demandée.\n\n"
            . $link . "\n\n"
            . 'Ce lien est valable ' . $minutes . " minutes et ne peut être utilisé qu’une seule fois.\n"
            . "Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.\n";

        try {
            $this->mailer->send(
                (string) $user['email'],
                'Réinitialisation de votre mot de passe CampusFlow',
                $html,
                $text
            );
        } catch (Throwable $exception) {
            error_log('Échec de l’envoi du lien de réinitialisation : ' . $exception->getMessage());
        }
    }

    private function absoluteUrl(string $path): string
    {
        $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

        return ($https ? 'https' : 'http') . '://' . $host . url($path);
    }

    private function csrfValid(): bool
    {
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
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
        ]);
    }

    private function renderReset(bool $valid, string $token, ?string $error): void
    {
        $this->app->render('auth/reset-password', [
            'valid' => $valid,
            'token' => $token,
            'error' => $error,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }
}
