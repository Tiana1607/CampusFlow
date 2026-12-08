<?php
namespace app\controllers;

use app\models\DemandeCompte;
use app\models\Journal;
use app\models\Notification;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class DemandeCompteController
{
    private const PAR_PAGE = 15;

    protected Engine $app;

    private User $users;

    private DemandeCompte $demandes;

    private Notification $notifications;

    private Journal $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->demandes = new DemandeCompte($db);
        $this->notifications = new Notification($db);
        $this->journal = new Journal($db);
    }

    public function index(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $filters = [
            'type' => (string) ($this->app->request()->query->type ?? ''),
            'q' => trim((string) ($this->app->request()->query->q ?? '')),
            'page' => max(1, (int) ($this->app->request()->query->page ?? 1)),
        ];

        if (!in_array($filters['type'], DemandeCompte::TYPES, true)) {
            $filters['type'] = '';
        }

        $result = $this->demandes->paginatePending($filters, self::PAR_PAGE);

        $this->render('demandes/index', [
            'user' => $admin,
            'demandes' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'filters' => $filters,
        ]);
    }

    public function accept(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/demandes-compte');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $demande = $this->demandes->findPending($id);

        if ($demande === null) {
            Session::flash('error', 'Cette demande n’est plus en attente.');
            $this->app->redirect(BASE_URL . '/demandes-compte');
            return;
        }

        if ($demande['type'] === 'email'
            && $this->users->emailExistsForOther(
                (string) $demande['email_demande'],
                (int) $demande['user_id']
            )
        ) {
            Session::flash('error', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
            $this->app->redirect(BASE_URL . '/demandes-compte');
            return;
        }

        if (!$this->demandes->accept($id, (int) $admin['id'])) {
            Session::flash('error', 'Cette demande n’est plus en attente.');
            $this->app->redirect(BASE_URL . '/demandes-compte');
            return;
        }

        $message = $demande['type'] === 'email'
            ? 'Votre demande de changement d’adresse e-mail a été acceptée.'
            : 'Votre demande de changement de mot de passe a été acceptée.';

        $this->notifications->notify((int) $demande['user_id'], $message, BASE_URL . '/profil');

        $this->journal->log(
            (int) $admin['id'],
            'demande_compte_acceptee',
            'user',
            (int) $demande['user_id'],
            DemandeCompte::typeLabel((string) $demande['type']) . ' acceptée'
        );

        Session::flash(
            'success',
            'La demande de ' . $demande['prenom'] . ' ' . $demande['nom'] . ' a été acceptée.'
        );
        $this->app->redirect(BASE_URL . '/demandes-compte');
    }

    public function refuse(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/demandes-compte');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $motif = trim((string) ($this->app->request()->data->motif ?? ''));
        $demande = $this->demandes->findPending($id);

        if ($demande === null) {
            Session::flash('error', 'Cette demande n’est plus en attente.');
            $this->app->redirect(BASE_URL . '/demandes-compte');
            return;
        }

        if ($motif === '' || strlen($motif) > 500) {
            Session::flash('error', 'Merci d’indiquer un motif de refus (500 caractères maximum).');
            $this->app->redirect(BASE_URL . '/demandes-compte');
            return;
        }

        $this->demandes->refuse($id, (int) $admin['id'], $motif);

        $this->notifications->notify(
            (int) $demande['user_id'],
            'Votre demande « ' . DemandeCompte::typeLabel((string) $demande['type'])
            . ' » a été refusée. Motif : ' . $motif,
            BASE_URL . '/profil'
        );

        $this->journal->log(
            (int) $admin['id'],
            'demande_compte_refusee',
            'user',
            (int) $demande['user_id'],
            DemandeCompte::typeLabel((string) $demande['type']) . ' refusée : ' . $motif
        );

        Session::flash(
            'success',
            'La demande de ' . $demande['prenom'] . ' ' . $demande['nom'] . ' a été refusée.'
        );
        $this->app->redirect(BASE_URL . '/demandes-compte');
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
        $data['csrf'] = Session::csrfToken();
        $data['flashes'] = Session::flashes();

        $this->app->render($view, $data);
    }
}
