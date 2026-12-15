<?php
namespace app\controllers;

use app\models\EmailBloque;
use app\models\Journal;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class EmailBloqueController
{
    protected Engine $app;

    private EmailBloque $emailsBloques;

    private User $users;

    private Journal $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->emailsBloques = new EmailBloque($db);
        $this->users = new User($db);
        $this->journal = new Journal($db);
    }

    public function index(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $this->render('utilisateurs/emails-bloques', [
            'user' => $admin,
            'emails' => $this->emailsBloques->all(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
            'flashes' => Session::flashes(),
        ]);
    }

    public function block(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/emails-bloques');
            return;
        }

        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));
        $motif = trim((string) ($this->app->request()->data->motif ?? ''));

        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Session::flash('error', 'Veuillez saisir une adresse e-mail valide.');
            $this->app->redirect(BASE_URL . '/emails-bloques');
            return;
        }

        if (strlen($motif) > 500) {
            Session::flash('error', 'Le motif ne doit pas dépasser 500 caractères.');
            $this->app->redirect(BASE_URL . '/emails-bloques');
            return;
        }

        if ($email === strtolower((string) $admin['email'])) {
            Session::flash('error', 'Vous ne pouvez pas bloquer votre propre adresse e-mail.');
            $this->app->redirect(BASE_URL . '/emails-bloques');
            return;
        }

        $target = $this->users->findByEmail($email);

        if (
            $target !== null
            && $target['role'] === 'admin'
            && (int) $target['actif'] === 1
            && $this->users->activeAdminsCount((int) $target['id']) === 0
        ) {
            Session::flash('error', 'Impossible de bloquer le dernier administrateur actif.');
            $this->app->redirect(BASE_URL . '/emails-bloques');
            return;
        }

        $this->emailsBloques->block($email, (int) $admin['id'], $motif !== '' ? $motif : null);

        if ($target !== null) {
            $this->users->setActive((int) $target['id'], 0);
        }

        $this->journal->log(
            (int) $admin['id'],
            'email_bloque',
            'user',
            $target !== null ? (int) $target['id'] : null,
            'Adresse e-mail bloquée : ' . $email . ($motif !== '' ? ' — ' . $motif : '')
        );

        Session::flash('success', 'L’adresse ' . $email . ' a été bloquée.');
        $this->app->redirect(BASE_URL . '/emails-bloques');
    }

    public function unblock(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/emails-bloques');
            return;
        }

        $email = strtolower(trim((string) ($this->app->request()->data->email ?? '')));

        if ($email === '') {
            Session::flash('error', 'Adresse e-mail manquante.');
            $this->app->redirect(BASE_URL . '/emails-bloques');
            return;
        }

        $removed = $this->emailsBloques->unblock($email);
        $target = $this->users->findByEmail($email);

        $this->journal->log(
            (int) $admin['id'],
            'email_debloque',
            'user',
            $target !== null ? (int) $target['id'] : null,
            'Adresse e-mail débloquée : ' . $email
        );

        Session::flash(
            $removed ? 'success' : 'error',
            $removed
                ? 'L’adresse ' . $email . ' a été débloquée.'
                : 'Cette adresse n’était pas bloquée.'
        );
        $this->app->redirect(BASE_URL . '/emails-bloques');
    }

    private function requireAdmin(): ?array
    {
        $stored = Session::user();

        if ($stored === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return null;
        }

        $admin = $this->users->findById((int) $stored['id']);

        if ($admin === null) {
            Session::remove('user');
            Session::flash('error', 'Votre session a expiré. Veuillez vous reconnecter.');
            $this->app->redirect(BASE_URL . '/connexion');
            return null;
        }

        Session::refresh($admin);

        if (($admin['role'] ?? '') !== 'admin') {
            $this->app->halt(403, $this->app->view()->fetch('errors/403'));
            return null;
        }

        return $admin;
    }

    private function csrfValid(): bool
    {
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
    }

    private function render(string $view, array $data): void
    {
        $data['nonce'] = $this->app->get('csp_nonce');

        $this->app->render($view, $data);
    }
}
