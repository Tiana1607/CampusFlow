<?php
namespace app\controllers;

use app\models\Journal;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class UserController
{
    private const PAR_PAGE = 12;

    protected Engine $app;

    private User $users;

    private Journal $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->journal = new Journal($db);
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
            'journal' => $this->journal->forObject('user', (int) $target['id'], 10),
            'self' => (int) $admin['id'] === (int) $target['id'],
        ]);
    }

    public function create(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $this->renderForm($admin, null, $this->emptyValues(), []);
    }

    public function store(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $values = $this->postedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($admin, null, $values, [], 'Votre session a expiré. Merci de réessayer.');
            return;
        }

        $errors = $this->validate($values, null);

        if ($errors !== []) {
            $this->renderForm($admin, null, $values, $errors);
            return;
        }

        $id = $this->users->createAccount(
            $values['nom'],
            $values['prenom'],
            $values['email'],
            password_hash($values['mot_de_passe'], PASSWORD_DEFAULT),
            $values['role'],
            $values['groupe'] !== '' ? $values['groupe'] : null,
            $values['actif'],
            $values['role'] === 'responsable' ? $values['planning'] : 0
        );

        $this->journal->log(
            (int) $admin['id'],
            'creation_compte',
            'user',
            $id,
            'Compte ' . $values['email'] . ' créé avec le rôle ' . role_label($values['role'])
        );

        Session::flash('success', 'Le compte de ' . $values['prenom'] . ' ' . $values['nom'] . ' a été créé.');
        $this->app->redirect(BASE_URL . '/utilisateurs');
    }

    public function edit(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $target = $this->findTarget();

        if ($target === null) {
            return;
        }

        $this->renderForm($admin, $target, $this->valuesFromUser($target), []);
    }

    public function update(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $target = $this->users->findForAdmin($id);

        if ($target === null) {
            $this->notFound();
            return;
        }

        $values = $this->postedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($admin, $target, $values, [], 'Votre session a expiré. Merci de réessayer.');
            return;
        }

        $errors = $this->validate($values, $target);
        $self = (int) $admin['id'] === $id;

        if ($self && $values['role'] !== 'admin') {
            $errors['role'] = 'Vous ne pouvez pas retirer votre propre rôle administrateur.';
        }

        if ($self && $values['actif'] !== 1) {
            $errors['actif'] = 'Vous ne pouvez pas désactiver votre propre compte.';
        }

        if (
            !$self
            && $target['role'] === 'admin'
            && (int) $target['actif'] === 1
            && ($values['role'] !== 'admin' || $values['actif'] !== 1)
            && $this->users->activeAdminsCount($id) === 0
        ) {
            $errors['role'] = 'Ce compte est le dernier administrateur actif.';
        }

        if ($errors !== []) {
            $this->renderForm($admin, $target, $values, $errors);
            return;
        }

        $emailChanged = strtolower((string) $target['email']) !== $values['email'];
        $emailVerifie = $emailChanged ? 0 : (int) $target['email_verifie'];

        $this->users->updateAccount(
            $id,
            $values['nom'],
            $values['prenom'],
            $values['email'],
            $values['role'],
            $values['groupe'] !== '' ? $values['groupe'] : null,
            $values['actif'],
            $values['role'] === 'responsable' ? $values['planning'] : 0,
            $emailVerifie
        );

        if ($values['mot_de_passe'] !== '') {
            $this->users->updatePassword($id, password_hash($values['mot_de_passe'], PASSWORD_DEFAULT));
        }

        $this->journal->log(
            (int) $admin['id'],
            'modification_compte',
            'user',
            $id,
            'Compte ' . $values['email'] . ' modifié'
        );

        if ($self) {
            $fresh = $this->users->findById($id);

            if ($fresh !== null) {
                Session::refresh($fresh);
            }
        }

        Session::flash('success', 'Le compte de ' . $values['prenom'] . ' ' . $values['nom'] . ' a été modifié.');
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
        $etat = (string) ($query->etat ?? '');
        $tri = (string) ($query->tri ?? 'nom');

        return [
            'q' => trim((string) ($query->q ?? '')),
            'role' => in_array($role, User::ROLES, true) ? $role : '',
            'etat' => in_array($etat, ['actif', 'inactif'], true) ? $etat : '',
            'tri' => in_array($tri, ['nom', 'prenom', 'email', 'role', 'created_at'], true) ? $tri : 'nom',
            'ordre' => strtolower((string) ($query->ordre ?? 'asc')) === 'desc' ? 'desc' : 'asc',
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
    }

    private function postedValues(): array
    {
        $data = $this->app->request()->data;

        return [
            'nom' => trim((string) ($data->nom ?? '')),
            'prenom' => trim((string) ($data->prenom ?? '')),
            'email' => strtolower(trim((string) ($data->email ?? ''))),
            'role' => (string) ($data->role ?? 'etudiant'),
            'groupe' => trim((string) ($data->groupe ?? '')),
            'actif' => $data->actif ? 1 : 0,
            'planning' => $data->planning ? 1 : 0,
            'mot_de_passe' => (string) ($data->mot_de_passe ?? ''),
            'confirmation' => (string) ($data->confirmation ?? ''),
        ];
    }

    private function validate(array $values, ?array $target): array
    {
        $errors = [];
        $isEdit = $target !== null;

        if ($values['prenom'] === '') {
            $errors['prenom'] = 'Le prénom est obligatoire.';
        } elseif (strlen($values['prenom']) > 100) {
            $errors['prenom'] = 'Le prénom ne doit pas dépasser 100 caractères.';
        }

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom est obligatoire.';
        } elseif (strlen($values['nom']) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($values['email'] === '') {
            $errors['email'] = 'L’adresse e-mail est obligatoire.';
        } elseif (!filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Adresse e-mail invalide.';
        } elseif (
            $isEdit
            ? $this->users->emailExistsForOther($values['email'], (int) $target['id'])
            : $this->users->emailExists($values['email'])
        ) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        if (!in_array($values['role'], User::ROLES, true)) {
            $errors['role'] = 'Le rôle choisi est invalide.';
        }

        if ($values['groupe'] !== '' && strlen($values['groupe']) > 50) {
            $errors['groupe'] = 'Le groupe ne doit pas dépasser 50 caractères.';
        }

        if (!$isEdit || $values['mot_de_passe'] !== '') {
            if (strlen($values['mot_de_passe']) < 8) {
                $errors['mot_de_passe'] = 'Le mot de passe doit contenir au moins 8 caractères.';
            } elseif ($values['mot_de_passe'] !== $values['confirmation']) {
                $errors['confirmation'] = 'Les mots de passe ne correspondent pas.';
            }
        }

        return $errors;
    }

    private function renderForm(
        array $admin,
        ?array $target,
        array $values,
        array $errors,
        ?string $formError = null
    ): void {
        $this->render('utilisateurs/form', [
            'user' => $admin,
            'target' => $target,
            'values' => $values,
            'errors' => $errors,
            'formError' => $formError,
            'roles' => User::ROLES,
        ]);
    }

    private function valuesFromUser(array $target): array
    {
        return [
            'nom' => (string) $target['nom'],
            'prenom' => (string) $target['prenom'],
            'email' => (string) $target['email'],
            'role' => (string) $target['role'],
            'groupe' => (string) ($target['groupe'] ?? ''),
            'actif' => (int) $target['actif'],
            'planning' => (int) $target['peut_gerer_planning'],
            'mot_de_passe' => '',
            'confirmation' => '',
        ];
    }

    private function emptyValues(): array
    {
        return [
            'nom' => '',
            'prenom' => '',
            'email' => '',
            'role' => 'etudiant',
            'groupe' => '',
            'actif' => 1,
            'planning' => 0,
            'mot_de_passe' => '',
            'confirmation' => '',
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