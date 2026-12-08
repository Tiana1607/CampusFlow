<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Demande;
use app\models\Notification;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class DemandeController
{
    private const PER_PAGE = 10;

    protected Engine $app;

    private Demande $demandes;

    private User $users;

    private Notification $notifications;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = $app->db();
        $this->demandes = new Demande($db);
        $this->users = new User($db);
        $this->notifications = new Notification($db);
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
        $result = $this->demandes->paginateForResponsable(
            $filters,
            self::PER_PAGE,
            $filters['mode'] === 'corbeille'
        );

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

    public function show(string $id): void
    {
        $user = $this->requireAllowedUser();

        if ($user === null) {
            return;
        }

        if (!$this->validId($id)) {
            $this->notFound();
            return;
        }

        $isResponsable = $user['role'] === 'responsable';
        $demande = $this->demandes->findById((int) $id, $isResponsable);

        if ($demande === null || (!$isResponsable && (int) $demande['etudiant_id'] !== (int) $user['id'])) {
            $this->notFound();
            return;
        }

        $this->render('demandes/show', [
            'user' => $user,
            'demande' => $demande,
            'historique' => $this->demandes->historyForDemande((int) $id),
            'responsables' => $isResponsable ? $this->demandes->responsables() : [],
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

    public function assign(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        if (!$this->validId($id)) {
            $this->notFound();
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->redirectToDemande($id);
            return;
        }

        $rawResponsableId = $this->app->request()->data->responsable_id ?? '';
        $responsableId = is_scalar($rawResponsableId) ? trim((string) $rawResponsableId) : '';

        if (!ctype_digit($responsableId) || (int) $responsableId < 1) {
            Session::flash('error', 'Veuillez choisir un responsable valide.');
            $this->redirectToDemande($id);
            return;
        }

        $result = $this->demandes->assignToResponsable(
            (int) $id,
            (int) $responsableId,
            (int) $user['id']
        );

        if ($result === null) {
            $this->notFound();
            return;
        }

        Session::flash(
            $result ? 'success' : 'info',
            $result ? 'La demande a été affectée.' : 'Cette demande est déjà affectée à ce responsable.'
        );
        $this->redirectToDemande($id);
    }

    public function changeStatus(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        if (!$this->validId($id)) {
            $this->notFound();
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->redirectToDemande($id);
            return;
        }

        $rawStatus = $this->app->request()->data->statut ?? '';
        $statut = is_string($rawStatus) ? $rawStatus : '';
        $rawMotif = $this->app->request()->data->motif ?? '';
        $motif = is_string($rawMotif) ? trim($rawMotif) : '';
        $allowedStatuses = ['en_cours', 'acceptee', 'refusee'];

        if (!in_array($statut, $allowedStatuses, true)) {
            Session::flash('error', 'Le statut choisi est invalide.');
            $this->redirectToDemande($id);
            return;
        }

        if ($statut === 'refusee' && $motif === '') {
            Session::flash('error', 'Un motif est obligatoire pour refuser une demande.');
            $this->redirectToDemande($id);
            return;
        }

        if ($motif !== '' && $this->textLength($motif) > 1000) {
            Session::flash('error', 'Le motif ne doit pas dépasser 1 000 caractères.');
            $this->redirectToDemande($id);
            return;
        }

        $db = $this->app->db();
        $db->beginTransaction();

        try {
            $change = $this->demandes->changeStatus(
                (int) $id,
                $statut,
                (int) $user['id'],
                $statut === 'refusee' ? $motif : null
            );

            if ($change !== null && $change['changed']) {
                $labels = [
                    'en_cours' => 'en cours',
                    'acceptee' => 'acceptée',
                    'refusee' => 'refusée',
                ];
                $message = 'Le statut de votre demande « ' . $change['objet'] . ' » est passé à « ' . $labels[$statut] . ' ».';
                $this->notifications->notify(
                    $change['etudiant_id'],
                    $message,
                    '/demandes/' . (int) $id
                );
            }

            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            throw $error;
        }

        if ($change === null) {
            $this->notFound();
            return;
        }

        Session::flash(
            $change['changed'] ? 'success' : 'info',
            $change['changed']
                ? 'Le statut a été modifié. Une notification a été créée si l’étudiant a activé les notifications.'
                : 'La demande possède déjà ce statut.'
        );
        $this->redirectToDemande($id);
    }

    public function delete(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        if (!$this->validId($id)) {
            $this->notFound();
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->redirectToDemande($id);
            return;
        }

        if (!$this->demandes->softDelete((int) $id, (int) $user['id'])) {
            $this->notFound();
            return;
        }

        Session::flash('success', 'La demande a été déplacée dans la corbeille.');
        $this->app->redirect(BASE_URL . '/demandes?mode=corbeille');
    }

    public function restore(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        if (!$this->validId($id)) {
            $this->notFound();
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/demandes?mode=corbeille');
            return;
        }

        if (!$this->demandes->restore((int) $id, (int) $user['id'])) {
            $this->notFound();
            return;
        }

        Session::flash('success', 'La demande a été restaurée.');
        $this->app->redirect(BASE_URL . '/demandes?mode=corbeille');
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
     * @return array{recherche: string, statut: string, type: string, responsable_id: string, tri: string, page: int, mode: string}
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
            'mode' => ($query->mode ?? '') === 'corbeille' ? 'corbeille' : 'actives',
        ];
    }

    private function requireResponsable(): ?array
    {
        $user = $this->requireAllowedUser();

        if ($user === null) {
            return null;
        }

        if ($user['role'] !== 'responsable') {
            $this->forbidden();
            return null;
        }

        return $user;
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

    private function validId(string $id): bool
    {
        return ctype_digit($id) && (int) $id > 0;
    }

    private function textLength(string $value): int
    {
        return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
    }

    private function redirectToDemande(string $id): void
    {
        $this->app->redirect(BASE_URL . '/demandes/' . (int) $id);
    }

    private function notFound(): void
    {
        $this->app->halt(404, $this->app->view()->fetch('errors/404'));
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
