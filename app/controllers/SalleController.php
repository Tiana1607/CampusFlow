<?php
namespace app\controllers;

use app\models\Salle;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class SalleController
{
    private const PER_PAGE = 10;

    protected Engine $app;

    private Salle $salles;

    private User $users;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->salles = new Salle($db);
        $this->users = new User($db);
    }

    public function index(): void
    {
        $user = $this->requireUser();

        if ($user === null) {
            return;
        }

        $filters = $this->filters();
        $result = $this->salles->paginate($filters, self::PER_PAGE);

        $this->render('salles/index', [
            'user' => $user,
            'canManage' => $this->isManager($user),
            'salles' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'filters' => $filters,
            'batiments' => $this->salles->buildings(),
        ]);
    }

    public function show(): void
    {
        $user = $this->requireUser();

        if ($user === null) {
            return;
        }

        $salle = $this->findFromQuery();

        if ($salle === null) {
            return;
        }

        $id = (int) $salle['id'];

        $this->render('salles/show', [
            'user' => $user,
            'canManage' => $this->isManager($user),
            'salle' => $salle,
            'cours' => $this->salles->coursesForSalle($id),
            'signalements' => $this->salles->signalementsForSalle($id),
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

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm($user, null, $values, $errors);
            return;
        }

        $this->salles->create(
            $values['nom'],
            $values['batiment'],
            $values['capacite'],
            $values['statut']
        );

        Session::flash('success', 'La salle « ' . $values['nom'] . ' » a été créée.');
        $this->app->redirect(BASE_URL . '/salles');
    }

    public function edit(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $salle = $this->findFromQuery();

        if ($salle === null) {
            return;
        }

        $this->renderForm($user, $salle, $this->valuesFromSalle($salle), []);
    }

    public function update(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $salle = $this->salles->findById($id);

        if ($salle === null) {
            $this->notFound();
            return;
        }

        $values = $this->postedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($user, $salle, $values, [], 'Votre session a expiré. Merci de réessayer.');
            return;
        }

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm($user, $salle, $values, $errors);
            return;
        }

        $this->salles->update(
            $id,
            $values['nom'],
            $values['batiment'],
            $values['capacite'],
            $values['statut']
        );

        Session::flash('success', 'La salle « ' . $values['nom'] . ' » a été modifiée.');
        $this->app->redirect(BASE_URL . '/salle?id=' . $id);
    }

    public function delete(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $salle = $this->salles->findById($id);

        if ($salle === null) {
            $this->notFound();
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/salles');
            return;
        }

        $this->salles->softDelete($id);

        Session::flash('success', 'La salle « ' . $salle['nom'] . ' » a été supprimée.');
        $this->app->redirect(BASE_URL . '/salles');
    }

    private function requireUser(): ?array
    {
        $stored = Session::user();

        if ($stored === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return null;
        }

        $user = $this->users->findById((int) $stored['id']);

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
            $this->app->halt(403, $this->app->view()->fetch('errors/403'));
            return null;
        }

        return $user;
    }

    private function isManager(array $user): bool
    {
        if (($user['role'] ?? '') === 'admin') {
            return true;
        }

        return ($user['role'] ?? '') === 'responsable'
            && (int) ($user['peut_gerer_planning'] ?? 0) === 1;
    }

    private function findFromQuery(): ?array
    {
        $id = (int) ($this->app->request()->query->id ?? 0);
        $salle = $this->salles->findById($id);

        if ($salle === null) {
            $this->notFound();
            return null;
        }

        return $salle;
    }

    private function filters(): array
    {
        $query = $this->app->request()->query;
        $statut = (string) ($query->statut ?? '');
        $tri = (string) ($query->tri ?? 'nom');

        return [
            'q' => trim((string) ($query->q ?? '')),
            'batiment' => trim((string) ($query->batiment ?? '')),
            'statut' => in_array($statut, Salle::STATUTS, true) ? $statut : '',
            'tri' => in_array($tri, Salle::SORTS, true) ? $tri : 'nom',
            'ordre' => strtolower((string) ($query->ordre ?? 'asc')) === 'desc' ? 'desc' : 'asc',
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
    }

    private function postedValues(): array
    {
        $data = $this->app->request()->data;

        return [
            'nom' => trim((string) ($data->nom ?? '')),
            'batiment' => trim((string) ($data->batiment ?? '')),
            'capacite' => (int) ($data->capacite ?? 0),
            'statut' => (string) ($data->statut ?? 'disponible'),
        ];
    }

    private function validate(array $values): array
    {
        $errors = [];

        if ($values['nom'] === '') {
            $errors['nom'] = 'Le nom de la salle est obligatoire.';
        } elseif (strlen($values['nom']) > 100) {
            $errors['nom'] = 'Le nom ne doit pas dépasser 100 caractères.';
        }

        if ($values['batiment'] === '') {
            $errors['batiment'] = 'Le bâtiment est obligatoire.';
        } elseif (strlen($values['batiment']) > 100) {
            $errors['batiment'] = 'Le bâtiment ne doit pas dépasser 100 caractères.';
        }

        if ($values['capacite'] <= 0) {
            $errors['capacite'] = 'La capacité doit être un entier supérieur à 0.';
        } elseif ($values['capacite'] > 10000) {
            $errors['capacite'] = 'La capacité ne doit pas dépasser 10 000.';
        }

        if (!in_array($values['statut'], Salle::STATUTS, true)) {
            $errors['statut'] = 'Le statut choisi est invalide.';
        }

        return $errors;
    }

    private function csrfValid(): bool
    {
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
    }

    private function renderForm(
        array $user,
        ?array $salle,
        array $values,
        array $errors,
        ?string $formError = null
    ): void {
        $this->render('salles/form', [
            'user' => $user,
            'salle' => $salle,
            'values' => $values,
            'errors' => $errors,
            'formError' => $formError,
            'statuts' => Salle::STATUTS,
        ]);
    }

    private function valuesFromSalle(array $salle): array
    {
        return [
            'nom' => (string) $salle['nom'],
            'batiment' => (string) $salle['batiment'],
            'capacite' => (int) $salle['capacite'],
            'statut' => (string) $salle['statut'],
        ];
    }

    private function emptyValues(): array
    {
        return [
            'nom' => '',
            'batiment' => '',
            'capacite' => '',
            'statut' => 'disponible',
        ];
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