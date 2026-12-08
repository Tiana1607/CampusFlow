<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Demande;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class DemandeController
{
    private const PER_PAGE = 10;

    protected Engine $app;

    private Demande $demandes;

    private User $users;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = $app->db();
        $this->demandes = new Demande($db);
        $this->users = new User($db);
    }

    public function index(): void
    {
        $user = $this->requireAllowedUser();

        if ($user === null) {
            return;
        }

        if ($user['role'] === 'etudiant') {
            $page = max(1, (int) ($this->app->request()->query->page ?? 1));
            $result = $this->demandes->paginateForStudent((int) $user['id'], $page, self::PER_PAGE);

            $this->render('demandes/index', [
                'user' => $user,
                'demandes' => $result['items'],
                'total' => $result['total'],
                'page' => $result['page'],
                'pages' => $result['pages'],
                'responsables' => [],
                'filters' => [],
            ]);
            return;
        }

        $filters = $this->responsableFilters();
        $result = $this->demandes->paginateForResponsable($filters, self::PER_PAGE);

        $this->render('demandes/index', [
            'user' => $user,
            'demandes' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'responsables' => $this->demandes->responsables(),
            'filters' => $filters,
        ]);
    }

    public function create(): void
    {
        $user = $this->requireStudent();

        if ($user === null) {
            return;
        }

        $this->renderForm($user, $this->emptyValues(), []);
    }

    public function store(): void
    {
        $user = $this->requireStudent();

        if ($user === null) {
            return;
        }

        $values = $this->postedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($user, $values, [], 'Votre session a expiré. Merci de réessayer.');
            return;
        }

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm($user, $values, $errors);
            return;
        }

        $this->demandes->create(
            (int) $user['id'],
            $values['type'],
            $values['objet'],
            $values['description']
        );

        Session::flash('success', 'Votre demande a bien été envoyée.');
        $this->app->redirect(BASE_URL . '/demandes');
    }

    private function requireStudent(): ?array
    {
        $user = $this->requireAllowedUser();

        if ($user === null) {
            return null;
        }

        if ($user['role'] !== 'etudiant') {
            $this->forbidden();
            return null;
        }

        return $user;
    }

    private function requireAllowedUser(): ?array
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

        if (!in_array($user['role'], ['etudiant', 'responsable'], true)) {
            $this->forbidden();
            return null;
        }

        return $user;
    }

    /**
     * @return array{recherche: string, statut: string, type: string, responsable_id: string, tri: string, page: int}
     */
    private function responsableFilters(): array
    {
        $query = $this->app->request()->query;
        $statut = (string) ($query->statut ?? '');
        $type = (string) ($query->type ?? '');
        $responsableId = trim((string) ($query->responsable_id ?? ''));
        $tri = (string) ($query->tri ?? 'recent');

        if ($responsableId !== 'none' && (!ctype_digit($responsableId) || (int) $responsableId < 1)) {
            $responsableId = '';
        }

        return [
            'recherche' => trim((string) ($query->recherche ?? '')),
            'statut' => in_array($statut, Demande::STATUTS, true) ? $statut : '',
            'type' => in_array($type, Demande::TYPES, true) ? $type : '',
            'responsable_id' => $responsableId,
            'tri' => in_array($tri, Demande::TRIS, true) ? $tri : 'recent',
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
    }

    /**
     * @return array{type: string, objet: string, description: string}
     */
    private function postedValues(): array
    {
        $data = $this->app->request()->data;
        $type = $data->type ?? '';
        $objet = $data->objet ?? '';
        $description = $data->description ?? '';

        return [
            'type' => is_string($type) ? $type : '',
            'objet' => is_string($objet) ? trim($objet) : '',
            'description' => is_string($description) ? trim($description) : '',
        ];
    }

    /**
     * @param array{type: string, objet: string, description: string} $values
     *
     * @return array<string, string>
     */
    private function validate(array $values): array
    {
        $errors = [];
        $length = static fn (string $value): int => function_exists('mb_strlen')
            ? mb_strlen($value, 'UTF-8')
            : strlen($value);

        if (!in_array($values['type'], Demande::TYPES, true)) {
            $errors['type'] = 'Veuillez choisir un type de demande valide.';
        }

        if ($values['objet'] === '') {
            $errors['objet'] = 'L’objet de la demande est obligatoire.';
        } elseif ($length($values['objet']) > 150) {
            $errors['objet'] = 'L’objet ne doit pas dépasser 150 caractères.';
        }

        if ($values['description'] === '') {
            $errors['description'] = 'La description de la demande est obligatoire.';
        } elseif ($length($values['description']) > 5000) {
            $errors['description'] = 'La description ne doit pas dépasser 5 000 caractères.';
        }

        return $errors;
    }

    private function csrfValid(): bool
    {
        $token = $this->app->request()->data->_token ?? null;

        return is_string($token) && Session::verifyCsrf($token);
    }

    /**
     * @param array{type: string, objet: string, description: string} $values
     * @param array<string, string> $errors
     */
    private function renderForm(array $user, array $values, array $errors, ?string $formError = null): void
    {
        $this->render('demandes/form', [
            'user' => $user,
            'values' => $values,
            'errors' => $errors,
            'formError' => $formError,
        ]);
    }

    /**
     * @return array{type: string, objet: string, description: string}
     */
    private function emptyValues(): array
    {
        return ['type' => '', 'objet' => '', 'description' => ''];
    }

    private function forbidden(): void
    {
        $this->app->halt(403, $this->app->view()->fetch('errors/403'));
    }

    private function render(string $view, array $data): void
    {
        $data['nonce'] = $this->app->get('csp_nonce');
        $data['csrf'] = Session::csrfToken();
        $data['flashes'] = Session::flashes();
        $this->app->render($view, $data);
    }
}
