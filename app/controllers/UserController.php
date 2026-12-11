<?php
namespace app\controllers;

use app\models\DemandeCompte;
use app\models\Journal;
use app\models\Notification;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class UserController
{
    private const PAR_PAGE = 12;

    protected Engine $app;

    private User $users;

    private Journal $journal;

    private Notification $notifications;

    private DemandeCompte $demandes;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->journal = new Journal($db);
        $this->notifications = new Notification($db);
        $this->demandes = new DemandeCompte($db);
    }

    public function index(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $filters = $this->filters();
        $result = $this->users->paginateAdmin($filters, self::PAR_PAGE);

        $this->render('utilisateurs/index', [
            'user' => $admin,
            'users' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'filters' => $filters,
            'pendingCount' => $this->users->pendingCount(),
            'demandesCount' => $this->demandes->pendingCount(),
        ]);
    }

    public function show(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $target = $this->findTarget();

        if ($target === null) {
            return;
        }

        $this->render('utilisateurs/show', [
            'user' => $admin,
            'target' => $target,
            'roles' => User::ROLES,
            'journal' => $this->journal->forObject('user', (int) $target['id'], 10),
            'demandes' => $this->demandes->pendingForUser((int) $target['id'], 10),
            'self' => (int) $admin['id'] === (int) $target['id'],
        ]);
    }

    public function pending(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $this->render('utilisateurs/pending', [
            'user' => $admin,
            'users' => $this->users->pending(),
            'roles' => User::ROLES,
        ]);
    }

    public function approve(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $target = $this->users->findForAdmin($id);

        if ($target === null || $target['statut'] !== 'en_attente') {
            Session::flash('error', 'Ce compte n’est plus en attente de validation.');
            $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
            return;
        }

        if (($target['email_verified_at'] ?? null) === null) {
            Session::flash(
                'error',
                'Ce compte doit d’abord confirmer son adresse e-mail avant d’être approuvé.'
            );
            $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
            return;
        }

        $role = (string) ($this->app->request()->data->role ?? 'etudiant');
        $groupe = trim((string) ($this->app->request()->data->groupe ?? ''));
        $planning = $role === 'responsable' && $this->app->request()->data->planning ? 1 : 0;

        if (!in_array($role, User::ROLES, true)) {
            Session::flash('error', 'Le rôle choisi est invalide.');
            $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
            return;
        }

        if (strlen($groupe) > 50) {
            Session::flash('error', 'Le groupe ne doit pas dépasser 50 caractères.');
            $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
            return;
        }

        $this->users->approve($id, $role, $groupe !== '' ? $groupe : null, $planning);

        $this->notifications->notify(
            $id,
            'Votre compte a été validé. Bienvenue sur CampusFlow !',
            BASE_URL . '/profil'
        );

        $this->journal->log(
            (int) $admin['id'],
            'approbation_compte',
            'user',
            $id,
            'Compte ' . $target['email'] . ' approuvé avec le rôle ' . role_label($role)
        );

        Session::flash(
            'success',
            'Le compte de ' . $target['prenom'] . ' ' . $target['nom'] . ' a été validé.'
        );
        $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
    }

    public function reject(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $motif = trim((string) ($this->app->request()->data->motif ?? ''));
        $target = $this->users->findForAdmin($id);

        if ($target === null || $target['statut'] !== 'en_attente') {
            Session::flash('error', 'Ce compte n’est plus en attente de validation.');
            $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
            return;
        }

        if ($motif === '' || strlen($motif) > 500) {
            Session::flash('error', 'Merci d’indiquer un motif de refus (500 caractères maximum).');
            $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
            return;
        }

        $this->users->reject($id);

        $this->notifications->notify(
            $id,
            'Votre demande de compte a été refusée. Motif : ' . $motif,
            null,
            false
        );

        $this->journal->log(
            (int) $admin['id'],
            'refus_compte',
            'user',
            $id,
            'Compte ' . $target['email'] . ' refusé : ' . $motif
        );

        Session::flash(
            'success',
            'La demande de compte de ' . $target['prenom'] . ' ' . $target['nom'] . ' a été refusée.'
        );
        $this->app->redirect(BASE_URL . '/utilisateurs-en-attente');
    }

    public function updateRole(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/utilisateurs');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $role = (string) ($this->app->request()->data->role ?? '');
        $target = $this->users->findForAdmin($id);

        if ($target === null) {
            $this->notFound();
            return;
        }

        if ((int) $admin['id'] === $id) {
            Session::flash('error', 'Vous ne pouvez pas modifier votre propre rôle.');
            $this->app->redirect(BASE_URL . '/utilisateur?id=' . $id);
            return;
        }

        if (!in_array($role, User::ROLES, true)) {
            Session::flash('error', 'Le rôle choisi est invalide.');
            $this->app->redirect(BASE_URL . '/utilisateur?id=' . $id);
            return;
        }

        if (
            $target['role'] === 'admin'
            && $role !== 'admin'
            && (int) $target['actif'] === 1
            && $this->users->activeAdminsCount($id) === 0
        ) {
            Session::flash('error', 'Impossible de retirer le rôle du dernier administrateur actif.');
            $this->app->redirect(BASE_URL . '/utilisateur?id=' . $id);
            return;
        }

        $this->users->setRole($id, $role);

        $this->journal->log(
            (int) $admin['id'],
            'changement_role',
            'user',
            $id,
            'Rôle de ' . $target['email'] . ' : ' . role_label((string) $target['role'])
            . ' → ' . role_label($role)
        );

        Session::flash(
            'success',
            'Le rôle de ' . $target['prenom'] . ' ' . $target['nom'] . ' a été mis à jour.'
        );
        $this->app->redirect(BASE_URL . '/utilisateur?id=' . $id);
    }

    public function toggle(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/utilisateurs');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $target = $this->users->findForAdmin($id);

        if ($target === null) {
            $this->notFound();
            return;
        }

        if ((int) $admin['id'] === $id) {
            Session::flash('error', 'Vous ne pouvez pas désactiver votre propre compte.');
            $this->app->redirect(BASE_URL . '/utilisateurs');
            return;
        }

        if ($target['statut'] !== 'approuve') {
            Session::flash('error', 'Seuls les comptes approuvés peuvent être activés ou désactivés.');
            $this->app->redirect(BASE_URL . '/utilisateurs');
            return;
        }

        $actif = (int) $target['actif'] === 1 ? 0 : 1;

        if (
            $actif === 0
            && $target['role'] === 'admin'
            && $this->users->activeAdminsCount($id) === 0
        ) {
            Session::flash('error', 'Impossible de désactiver le dernier administrateur actif.');
            $this->app->redirect(BASE_URL . '/utilisateurs');
            return;
        }

        $this->users->setActive($id, $actif);

        $this->journal->log(
            (int) $admin['id'],
            $actif === 1 ? 'activation_compte' : 'desactivation_compte',
            'user',
            $id,
            'Compte ' . $target['email'] . ' ' . ($actif === 1 ? 'activé' : 'désactivé')
        );

        Session::flash(
            'success',
            'Le compte de ' . $target['prenom'] . ' ' . $target['nom']
            . ' a été ' . ($actif === 1 ? 'activé' : 'désactivé') . '.'
        );

        $this->app->redirect(BASE_URL . '/utilisateurs');
    }

    public function delete(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/utilisateurs');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $target = $this->users->findForAdmin($id);

        if ($target === null) {
            $this->notFound();
            return;
        }

        if ((int) $admin['id'] === $id) {
            Session::flash('error', 'Vous ne pouvez pas supprimer votre propre compte.');
            $this->app->redirect(BASE_URL . '/utilisateurs');
            return;
        }

        if (
            $target['role'] === 'admin'
            && (int) $target['actif'] === 1
            && $this->users->activeAdminsCount($id) === 0
        ) {
            Session::flash('error', 'Impossible de supprimer le dernier administrateur actif.');
            $this->app->redirect(BASE_URL . '/utilisateurs');
            return;
        }

        $this->users->softDelete($id);

        $this->journal->log(
            (int) $admin['id'],
            'suppression_compte',
            'user',
            $id,
            'Compte ' . $target['email'] . ' supprimé'
        );

        Session::flash('success', 'Le compte de ' . $target['prenom'] . ' ' . $target['nom'] . ' a été supprimé.');
        $this->app->redirect(BASE_URL . '/utilisateurs');
    }

    public function trash(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $this->render('utilisateurs/trash', [
            'user' => $admin,
            'users' => $this->users->trashed(),
        ]);
    }

    public function restore(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/utilisateurs-corbeille');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $target = $this->users->findForAdmin($id, true);

        if ($target === null || $target['deleted_at'] === null) {
            $this->notFound();
            return;
        }

        $this->users->restore($id);

        $this->journal->log(
            (int) $admin['id'],
            'restauration_compte',
            'user',
            $id,
            'Compte ' . $target['email'] . ' restauré'
        );

        Session::flash('success', 'Le compte de ' . $target['prenom'] . ' ' . $target['nom'] . ' a été restauré.');
        $this->app->redirect(BASE_URL . '/utilisateurs-corbeille');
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

    private function findTarget(): ?array
    {
        $id = (int) ($this->app->request()->query->id ?? 0);
        $target = $this->users->findForAdmin($id);

        if ($target === null) {
            $this->notFound();
            return null;
        }

        return $target;
    }

    private function filters(): array
    {
        $query = $this->app->request()->query;
        $role = (string) ($query->role ?? '');
        $statut = (string) ($query->statut ?? '');
        $etat = (string) ($query->etat ?? '');
        $tri = (string) ($query->tri ?? 'nom');

        return [
            'q' => trim((string) ($query->q ?? '')),
            'role' => in_array($role, User::ROLES, true) ? $role : '',
            'statut' => in_array($statut, User::STATUTS, true) ? $statut : '',
            'etat' => in_array($etat, ['actif', 'inactif'], true) ? $etat : '',
            'tri' => in_array($tri, ['nom', 'prenom', 'email', 'role', 'statut', 'created_at'], true) ? $tri : 'nom',
            'ordre' => strtolower((string) ($query->ordre ?? 'asc')) === 'desc' ? 'desc' : 'asc',
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
    }

    private function csrfValid(): bool
    {
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
    }

    private function notFound(): void
    {
        $this->app->halt(404, $this->app->view()->fetch('errors/404'));
    }

    private function render(string $view, array $data): void
    {
        $data['nonce'] = $this->app->get('csp_nonce');
        $data['csrf'] = Session::csrfToken();
        $data['flashes'] = Session::flashes();

        $this->app->render($view, $data);
    }
}
