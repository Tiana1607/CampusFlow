<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\CategorieService;
use app\models\Produit;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class CatalogueAdminController
{
    protected Engine $app;

    private User $users;

    private CategorieService $categories;

    private Produit $produits;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = $app->db();
        $this->users = new User($db);
        $this->categories = new CategorieService($db);
        $this->produits = new Produit($db);
    }

    public function index(): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }

        $query = $this->app->request()->query;
        $corbeille = ($query->mode ?? '') === 'corbeille';
        $this->render('catalogue_admin/index', [
            'user' => $user,
            'corbeille' => $corbeille,
            'categories' => $this->categories->listForAdmin($corbeille),
            'products' => $this->produits->listForAdmin($corbeille),
        ]);
    }

    public function createCategory(): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }

        $this->renderCategoryForm($user, [], []);
    }

    public function storeCategory(): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }
        if (!$this->csrfValid()) {
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/catalogue-admin');
            return;
        }

        $values = [
            'nom' => trim((string) ($this->app->request()->data->nom ?? '')),
            'description' => trim((string) ($this->app->request()->data->description ?? '')),
        ];
        $errors = [];
        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom de la catégorie est obligatoire.';
        } elseif ($this->textLength($values['nom']) > 120) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 120 caractères.';
        }
        if ($this->textLength($values['description']) > 2000) {
            $errors['description'] = 'La description ne doit pas dépasser 2 000 caractères.';
        }
        if ($errors !== []) {
            $this->renderCategoryForm($user, $values, $errors);
            return;
        }

        $result = $this->categories->create($values['nom'], $values['description'], (int) $user['id']);
        if (!$result['ok']) {
            $this->renderCategoryForm($user, $values, ['_form' => (string) $result['message']]);
            return;
        }
        $this->finishAction($result, '/catalogue-admin');
    }

    public function editCategory(string $id): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }

        $category = $this->categories->findById((int) $id);
        if ($category === null) {
            $this->notFound();
            return;
        }

        $this->renderCategoryForm($user, $category, [], (int) $id);
    }

    public function updateCategory(string $id): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }
        if (!$this->csrfValid()) {
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/catalogue-admin');
            return;
        }

        $values = [
            'nom' => trim((string) ($this->app->request()->data->nom ?? '')),
            'description' => trim((string) ($this->app->request()->data->description ?? '')),
        ];
        $errors = [];
        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom de la catégorie est obligatoire.';
        } elseif ($this->textLength($values['nom']) > 120) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 120 caractères.';
        }
        if ($this->textLength($values['description']) > 2000) {
            $errors['description'] = 'La description ne doit pas dépasser 2 000 caractères.';
        }
        if ($errors !== []) {
            $this->renderCategoryForm($user, $values, $errors, (int) $id);
            return;
        }

        $result = $this->categories->update(
            (int) $id,
            $values['nom'],
            $values['description'],
            (int) $user['id']
        );
        if (!$result['ok']) {
            $this->renderCategoryForm($user, $values, ['_form' => (string) $result['message']], (int) $id);
            return;
        }
        $this->finishAction($result, '/catalogue-admin');
    }

    public function createProduct(): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }

        $this->renderProductForm($user, ['type' => 'service', 'statut' => 'actif'], []);
    }

    public function storeProduct(): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }
        if (!$this->csrfValid()) {
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/catalogue-admin');
            return;
        }

        [$values, $errors] = $this->postedProduct();
        if ($errors !== []) {
            $this->renderProductForm($user, $values, $errors);
            return;
        }

        $result = $this->produits->create($values, (int) $user['id']);
        if (!$result['ok']) {
            $this->renderProductForm($user, $values, ['_form' => (string) $result['message']]);
            return;
        }
        $this->finishAction($result, '/catalogue-admin');
    }

    public function editProduct(string $id): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }

        $product = $this->produits->findById((int) $id);
        if ($product === null) {
            $this->notFound();
            return;
        }
        $product['evenement_id'] = $product['evenement_id'] === null ? '' : (string) $product['evenement_id'];
        $this->renderProductForm($user, $product, [], (int) $id);
    }

    public function updateProduct(string $id): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }
        if (!$this->csrfValid()) {
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/catalogue-admin');
            return;
        }

        [$values, $errors] = $this->postedProduct();
        if ($errors !== []) {
            $this->renderProductForm($user, $values, $errors, (int) $id);
            return;
        }

        $result = $this->produits->update((int) $id, $values, (int) $user['id']);
        if (!$result['ok']) {
            $this->renderProductForm($user, $values, ['_form' => (string) $result['message']], (int) $id);
            return;
        }
        $this->finishAction($result, '/catalogue-admin');
    }

    public function categoryStatus(string $id): void
    {
        $this->mutateStatus($id, true);
    }

    public function productStatus(string $id): void
    {
        $this->mutateStatus($id, false);
    }

    public function deleteCategory(string $id): void
    {
        $this->mutateDeleted($id, true, false);
    }

    public function deleteProduct(string $id): void
    {
        $this->mutateDeleted($id, false, false);
    }

    public function restoreCategory(string $id): void
    {
        $this->mutateDeleted($id, true, true);
    }

    public function restoreProduct(string $id): void
    {
        $this->mutateDeleted($id, false, true);
    }

    private function mutateStatus(string $id, bool $category): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }
        if (!$this->csrfValid()) {
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/catalogue-admin');
            return;
        }

        $status = (string) ($this->app->request()->data->statut ?? '');
        $result = $category
            ? $this->categories->setStatut((int) $id, $status, (int) $user['id'])
            : $this->produits->setStatut((int) $id, $status, (int) $user['id']);
        $this->finishAction($result, '/catalogue-admin');
    }

    private function mutateDeleted(string $id, bool $category, bool $restore): void
    {
        $user = $this->requireAdmin();
        if ($user === null) {
            return;
        }
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }
        if (!$this->csrfValid()) {
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/catalogue-admin');
            return;
        }

        $model = $category ? $this->categories : $this->produits;
        $result = $restore
            ? $model->restore((int) $id, (int) $user['id'])
            : $model->softDelete((int) $id, (int) $user['id']);
        $this->finishAction($result, $restore ? '/catalogue-admin?mode=corbeille' : '/catalogue-admin');
    }

    private function postedProduct(): array
    {
        $data = $this->app->request()->data;
        $type = (string) ($data->type ?? '');
        $eventText = trim((string) ($data->evenement_id ?? ''));
        $priceText = trim((string) ($data->prix ?? ''));
        $eventId = null;
        $price = null;
        $errors = [];

        if ($priceText !== '' && ctype_digit($priceText)) {
            $validatedPrice = filter_var($priceText, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            if ($validatedPrice !== false) {
                $price = $validatedPrice;
            }
        }

        if ($type === 'billet') {
            if ($eventText !== '' && ctype_digit($eventText) && (int) $eventText > 0) {
                $eventId = (int) $eventText;
            } else {
                $errors['evenement_id'] = 'Sélectionnez un événement pour ce billet.';
            }
        }

        $values = [
            'categorie_id' => (int) ($data->categorie_id ?? 0),
            'nom' => trim((string) ($data->nom ?? '')),
            'description' => trim((string) ($data->description ?? '')),
            'type' => $type,
            'evenement_id' => $eventId,
            'evenement_id_input' => $eventText,
            'prix' => $price,
            'prix_input' => $priceText,
            'statut' => (string) ($data->statut ?? 'actif'),
        ];

        if ($values['categorie_id'] < 1) {
            $errors['categorie_id'] = 'Sélectionnez une catégorie.';
        }
        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom du produit est obligatoire.';
        } elseif ($this->textLength($values['nom']) > 150) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 150 caractères.';
        }
        if ($this->textLength($values['description']) > 5000) {
            $errors['description'] = 'La description ne doit pas dépasser 5 000 caractères.';
        }
        if (!in_array($type, Produit::TYPES, true)) {
            $errors['type'] = 'Choisissez un type de produit valide.';
        }
        if ($price === null) {
            $errors['prix'] = 'Saisissez un prix entier positif ou nul.';
        }
        if (!in_array($values['statut'], Produit::STATUTS, true)) {
            $errors['statut'] = 'Choisissez un statut valide.';
        }
        if ($type === 'service' && $eventText !== '') {
            $errors['evenement_id'] = 'Un service ne peut pas être lié à un événement.';
        }

        return [$values, $errors];
    }

    private function renderCategoryForm(array $user, array $values, array $errors, int $id = 0): void
    {
        $this->render('catalogue_admin/category_form', [
            'user' => $user,
            'values' => $values,
            'errors' => $errors,
            'id' => $id,
        ]);
    }

    private function renderProductForm(array $user, array $values, array $errors, int $id = 0): void
    {
        $this->render('catalogue_admin/product_form', [
            'user' => $user,
            'values' => $values,
            'errors' => $errors,
            'id' => $id,
            'categories' => $this->produits->categoriesForAdmin(),
            'events' => $this->produits->eventsForAdmin(),
        ]);
    }

    private function finishAction(array $result, string $redirect): void
    {
        Session::flash(($result['ok'] ?? false) ? 'success' : 'error', (string) ($result['message'] ?? 'Action impossible.'));
        $this->app->redirect(BASE_URL . $redirect);
    }

    private function textLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function requireAdmin(): ?array
    {
        $stored = Session::user();
        if ($stored === null) {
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
        if (($user['role'] ?? '') !== 'admin') {
            $this->app->response()->status(403);
            $this->app->render('errors/403');
            return null;
        }

        return $user;
    }

    private function csrfValid(): bool
    {
        $token = $this->app->request()->data->_token ?? '';

        return is_string($token) && Session::verifyCsrf($token);
    }

    private function render(string $view, array $data): void
    {
        $data['csrf'] = Session::csrfToken();
        $data['flashes'] = Session::flashes();
        $this->app->render($view, $data);
    }

    private function notFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/404');
    }
}
