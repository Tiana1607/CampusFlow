<?php
namespace app\controllers;

use app\models\Produit;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class CatalogueController
{
    private const PER_PAGE = 10;

    protected Engine $app;

    private Produit $produits;

    private User $users;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = $app->db();
        $this->produits = new Produit($db);
        $this->users = new User($db);
    }

    public function index(): void
    {
        $user = $this->requireUser();

        if ($user === null) {
            return;
        }

        $canManage = $this->isManager($user);
        $filters = $this->filters($canManage);
        $result = $this->produits->paginate($filters, self::PER_PAGE, !$canManage);

        $this->render('catalogue/index', [
            'user' => $user,
            'canManage' => $canManage,
            'produits' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'filters' => $filters,
            'categories' => $this->produits->categoriesActives(),
        ]);
    }

    public function show(): void
    {
        $user = $this->requireUser();

        if ($user === null) {
            return;
        }

        $id = (int) ($this->app->request()->query->id ?? 0);
        $produit = $this->produits->findById($id, $this->isManager($user));

        if ($produit === null || (!$this->isManager($user) && !$this->isPubliclyVisible($produit))) {
            Session::flash('error', 'Produit introuvable.');
            $this->app->redirect(BASE_URL . '/catalogue');
            return;
        }

        $this->render('catalogue/show', [
            'user' => $user,
            'canManage' => $this->isManager($user),
            'produit' => $produit,
        ]);
    }

    public function create(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $this->renderForm($user, null, $this->emptyValues(), []);
    }

    public function store(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $values = $this->postedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($user, null, $values, [], 'Votre session a expiré. Merci de réessayer.');
            return;
        }

        $result = $this->produits->create($this->normalizeForModel($values), (int) $user['id']);

        if (!$result['ok']) {
            $this->renderForm($user, null, $values, $this->errorsFromResult($result));
            return;
        }

        Session::flash('success', $result['message'] ?? 'Le produit a été créé.');
        $this->app->redirect(BASE_URL . '/catalogue');
    }

    public function edit(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $produit = $this->findFromQuery($user);

        if ($produit === null) {
            return;
        }

        $this->renderForm($user, $produit, $this->valuesFromProduit($produit), []);
    }

    public function update(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $produit = $this->findFromQuery($user);

        if ($produit === null) {
            return;
        }

        $values = $this->postedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($user, $produit, $values, [], 'Votre session a expiré. Merci de réessayer.');
            return;
        }

        $result = $this->produits->update((int) $produit['id'], $this->normalizeForModel($values), (int) $user['id']);

        if (!$result['ok']) {
            $this->renderForm($user, $produit, $values, $this->errorsFromResult($result));
            return;
        }

        Session::flash('success', $result['message'] ?? 'Le produit a été mis à jour.');
        $this->app->redirect(BASE_URL . '/catalogue');
    }

    public function delete(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/catalogue');
            return;
        }

        $result = $this->produits->softDelete($id, (int) $user['id']);
        Session::flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->app->redirect(BASE_URL . '/catalogue');
    }

    public function restore(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/catalogue');
            return;
        }

        $result = $this->produits->restore($id, (int) $user['id']);
        Session::flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->app->redirect(BASE_URL . '/catalogue');
    }

    public function toggleStatut(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $statut = (string) ($this->app->request()->data->statut ?? '');

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/catalogue');
            return;
        }

        $result = $this->produits->setStatut($id, $statut, (int) $user['id']);
        Session::flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->app->redirect(BASE_URL . '/catalogue');
    }

    private function filters(bool $canManage): array
    {
        $query = $this->app->request()->query;

        $filters = [
            'q' => trim((string) ($query->q ?? '')),
            'categorie_id' => (int) ($query->categorie_id ?? 0),
            'type' => trim((string) ($query->type ?? '')),
            'statut' => trim((string) ($query->statut ?? '')),
            'tri' => trim((string) ($query->tri ?? 'recent')),
            'corbeille' => $canManage && (string) ($query->corbeille ?? '') === '1',
            'page' => (int) ($query->page ?? 1),
        ];

        if (!in_array($filters['type'], ['service', 'billet'], true)) {
            $filters['type'] = '';
        }

        if (!in_array($filters['statut'], ['actif', 'inactif'], true)) {
            $filters['statut'] = '';
        }

        if (!in_array($filters['tri'], ['recent', 'nom', 'prix_asc', 'prix_desc'], true)) {
            $filters['tri'] = 'recent';
        }

        return $filters;
    }

    private function postedValues(): array
    {
        $data = $this->app->request()->data;

        return [
            'nom' => trim((string) ($data->nom ?? '')),
            'description' => trim((string) ($data->description ?? '')),
            'categorie_id' => (int) ($data->categorie_id ?? 0),
            'type' => trim((string) ($data->type ?? 'service')),
            'evenement_id' => (int) ($data->evenement_id ?? 0),
            'prix' => trim((string) ($data->prix ?? '')),
            'statut' => trim((string) ($data->statut ?? 'actif')),
        ];
    }

    private function normalizeForModel(array $values): array
    {
        $type = (string) ($values['type'] ?? 'service');
        $prix = $values['prix'] ?? '';
        $evenementId = (int) ($values['evenement_id'] ?? 0);

        return [
            'nom' => (string) ($values['nom'] ?? ''),
            'description' => (string) ($values['description'] ?? ''),
            'categorie_id' => (int) ($values['categorie_id'] ?? 0),
            'type' => $type,
            'evenement_id' => $type === 'billet' ? ($evenementId > 0 ? $evenementId : null) : null,
            'prix' => (is_numeric((string) $prix) && (string) (int) $prix === trim((string) $prix)) ? (int) $prix : $prix,
            'statut' => (string) ($values['statut'] ?? 'actif'),
        ];
    }

    private function errorsFromResult(array $result): array
    {
        if (!empty($result['errors']) && is_array($result['errors'])) {
            return $result['errors'];
        }

        return ['global' => (string) ($result['message'] ?? 'Une erreur est survenue.')];
    }

    private function emptyValues(): array
    {
        return [
            'nom' => '',
            'description' => '',
            'categorie_id' => 0,
            'type' => 'service',
            'evenement_id' => 0,
            'prix' => '',
            'statut' => 'actif',
        ];
    }

    private function valuesFromProduit(array $produit): array
    {
        return [
            'nom' => (string) ($produit['nom'] ?? ''),
            'description' => (string) ($produit['description'] ?? ''),
            'categorie_id' => (int) ($produit['categorie_id'] ?? 0),
            'type' => (string) ($produit['type'] ?? 'service'),
            'evenement_id' => (int) ($produit['evenement_id'] ?? 0),
            'prix' => (string) ($produit['prix'] ?? ''),
            'statut' => (string) ($produit['statut'] ?? 'actif'),
        ];
    }

    private function renderForm(array $user, ?array $produit, array $values, array $errors, ?string $error = null): void
    {
        $this->render('catalogue/form', [
            'user' => $user,
            'canManage' => true,
            'produit' => $produit,
            'values' => $values,
            'errors' => $errors,
            'error' => $error,
            'categories' => $this->produits->categoriesActives(),
            'evenements' => $this->produits->evenementsDisponibles(),
        ]);
    }

    private function findFromQuery(array $user): ?array
    {
        $id = (int) ($this->app->request()->query->id ?? 0);
        $produit = $this->produits->findById($id, $this->isManager($user));

        if ($produit === null) {
            Session::flash('error', 'Produit introuvable.');
            $this->app->redirect(BASE_URL . '/catalogue');
            return null;
        }

        return $produit;
    }

    private function isPubliclyVisible(array $produit): bool
    {
        if (($produit['statut'] ?? '') !== 'actif' || !empty($produit['deleted_at'])) {
            return false;
        }

        if (($produit['type'] ?? '') === 'billet') {
            return ($produit['evenement_statut'] ?? '') === 'publie' && empty($produit['evenement_deleted_at']);
        }

        return true;
    }

    private function requireUser(): ?array
    {
        $stored = Session::user();

        if ($stored === null) {
            Session::flash('error', 'Veuillez vous connecter.');
            $this->app->redirect(BASE_URL . '/connexion');
            return null;
        }

        $user = $this->users->findById((int) ($stored['id'] ?? 0));

        if ($user === null) {
            Session::remove('user');
            Session::flash('error', 'Votre session a expiré. Veuillez vous reconnecter.');
            $this->app->redirect(BASE_URL . '/connexion');
            return null;
        }

        Session::refresh($user);

        return $user;
    }

    private function requireManager(): ?array
    {
        $user = $this->requireUser();

        if ($user === null) {
            return null;
        }

        if (!$this->isManager($user)) {
            Session::flash('error', "Vous n'avez pas les droits nécessaires.");
            $this->app->redirect(BASE_URL . '/catalogue');
            return null;
        }

        return $user;
    }

    private function isManager(array $user): bool
    {
        return in_array((string) ($user['role'] ?? ''), ['admin', 'responsable'], true);
    }

    private function csrfValid(): bool
    {
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
    }

    private function render(string $view, array $data): void
    {
        $data['flashes'] = Session::flashes();
        $data['csrf'] = Session::csrfToken();
        $data['nonce'] = $this->app->get('csp_nonce');

        $this->app->render($view, $data);
    }
}
