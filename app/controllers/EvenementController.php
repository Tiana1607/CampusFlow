<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Evenement;
use app\models\Notification;
use app\utils\Session;
use flight\Engine;

class EvenementController
{
    private const PAR_PAGE = 10;

    private const STATUTS = ['tous', 'publie', 'annule', 'termine'];

    private const STATUTS_GESTION = ['brouillon', 'publie', 'annule', 'termine'];

    private const PERIODES = ['toutes', 'avenir', 'passes'];

    private const TRIS = ['prochain', 'recent'];

    protected Engine $app;

    private Evenement $evenements;

    private Notification $notifications;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = $app->db();
        $this->evenements = new Evenement($db);
        $this->notifications = new Notification($db);
    }

    public function index(): void
    {
        $user = Session::user();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        if (!in_array($user['role'], ['etudiant', 'responsable'], true)) {
            $this->app->response()->status(403);
            $this->app->render('errors/error', ['code' => 403]);
            return;
        }

        $query = $this->app->request()->query;
        $requestedMode = $query->mode ?? '';
        $mode = $user['role'] === 'responsable'
            && is_string($requestedMode)
            && in_array($requestedMode, ['gestion', 'corbeille'], true)
                ? $requestedMode
                : 'liste';

        if ($mode !== 'liste') {
            $this->app->render('evenements/index', [
                'user' => $user,
                'evenements' => $mode === 'corbeille'
                    ? $this->evenements->findDeletedByCreator((int) $user['id'])
                    : $this->evenements->findByCreator((int) $user['id']),
                'mode' => $mode,
                'csrf' => Session::csrfToken(),
                'flashes' => Session::flashes(),
            ]);
            return;
        }

        $recherche = trim((string) ($query->recherche ?? ''));

        $statut = (string) ($query->statut ?? 'tous');
        if (!in_array($statut, self::STATUTS, true)) {
            $statut = 'tous';
        }

        $periode = (string) ($query->periode ?? 'toutes');
        if (!in_array($periode, self::PERIODES, true)) {
            $periode = 'toutes';
        }

        $tri = (string) ($query->tri ?? 'prochain');
        if (!in_array($tri, self::TRIS, true)) {
            $tri = 'prochain';
        }

        $page = max(1, (int) ($query->page ?? 1));

        $resultat = $this->evenements->paginateVisible(
            $recherche,
            $statut,
            $periode,
            $tri,
            $page,
            self::PAR_PAGE
        );
        $total = $resultat['total'];
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));

        if ($page > $pages) {
            $page = $pages;
            $resultat = $this->evenements->paginateVisible(
                $recherche,
                $statut,
                $periode,
                $tri,
                $page,
                self::PAR_PAGE
            );
        }

        $this->app->render('evenements/index', [
            'user' => $user,
            'evenements' => $resultat['items'],
            'recherche' => $recherche,
            'statut' => $statut,
            'periode' => $periode,
            'tri' => $tri,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
            'mode' => 'liste',
            'csrf' => Session::csrfToken(),
            'flashes' => Session::flashes(),
        ]);
    }

    public function show(string $id): void
    {
        $user = Session::user();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        if (!in_array($user['role'], ['etudiant', 'responsable'], true)) {
            $this->app->response()->status(403);
            $this->app->render('errors/error', ['code' => 403]);
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $evenement = $this->evenements->findVisibleById((int) $id);

        if ($evenement === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $capacite = (int) $evenement['capacite'];
        $inscrits = (int) $evenement['inscrits'];
        $evenement['places_restantes'] = max(0, $capacite - $inscrits);
        $participants = $user['role'] === 'responsable'
            ? $this->evenements->participants((int) $evenement['id'])
            : [];

        $this->app->render('evenements/show', [
            'user' => $user,
            'evenement' => $evenement,
            'participants' => $participants,
            'canManage' => $user['role'] === 'responsable'
                && (int) $evenement['createur_id'] === (int) $user['id']
                && $evenement['statut'] === 'publie',
            'flashes' => Session::flashes(),
        ]);
    }

    public function edit(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $evenement = $this->findManageable($id, (int) $user['id']);

        if ($evenement === null) {
            return;
        }

        $this->renderForm($user, $this->valuesFromEvent($evenement), null, (int) $evenement['id']);
    }

    public function create(): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $this->renderForm($user, [
            'titre' => '',
            'description' => '',
            'date_debut' => '',
            'date_fin' => '',
            'lieu' => '',
            'capacite' => '',
            'statut' => 'publie',
        ], null, 0);
    }

    public function store(): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $values = $this->postedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($user, $values, 'Votre session a expiré. Merci de réessayer.', 0);
            return;
        }

        $dates = $this->validateValues($values);

        if (is_string($dates)) {
            $this->renderForm($user, $values, $dates, 0);
            return;
        }

        $evenementId = $this->evenements->createByCreator(
            (int) $user['id'],
            $values['titre'],
            $values['description'],
            $dates['date_debut'],
            $dates['date_fin'],
            $values['lieu'],
            (int) $values['capacite'],
            $values['statut']
        );

        $statusLabels = [
            'brouillon' => 'en brouillon',
            'publie' => 'et publié',
            'annule' => 'avec le statut annulé',
            'termine' => 'avec le statut terminé',
        ];
        Session::flash('success', 'Événement créé ' . $statusLabels[$values['statut']] . '.');
        $destination = $values['statut'] === 'brouillon'
            ? '/evenements?mode=gestion'
            : '/evenements/' . $evenementId;
        $this->app->redirect(BASE_URL . $destination);
    }

    public function update(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $evenement = $this->findManageable($id, (int) $user['id']);

        if ($evenement === null) {
            return;
        }

        $values = $this->postedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($user, $values, 'Votre session a expiré. Merci de réessayer.', (int) $evenement['id']);
            return;
        }

        $dates = $this->validateValues($values);

        if (is_string($dates)) {
            $this->renderForm($user, $values, $dates, (int) $evenement['id']);
            return;
        }

        $capacite = (int) $values['capacite'];
        $statusChanged = (string) $evenement['statut'] !== $values['statut'];
        $changed = (string) $evenement['titre'] !== $values['titre']
            || (string) ($evenement['description'] ?? '') !== $values['description']
            || (string) $evenement['date_debut'] !== $dates['date_debut']
            || (string) $evenement['date_fin'] !== $dates['date_fin']
            || (string) $evenement['lieu'] !== $values['lieu']
            || (int) $evenement['capacite'] !== $capacite
            || $statusChanged;

        if (!$this->evenements->updateByCreator(
            (int) $evenement['id'],
            (int) $user['id'],
            $values['titre'],
            $values['description'],
            $dates['date_debut'],
            $dates['date_fin'],
            $values['lieu'],
            $capacite,
            $values['statut']
        )) {
            $this->renderForm($user, $values, 'Cet événement n’a pas pu être modifié.', (int) $evenement['id']);
            return;
        }

        if ($changed) {
            $message = $statusChanged
                ? $this->statusNotificationMessage($values['titre'], $values['statut'])
                : 'L’événement « ' . $values['titre'] . ' » a été modifié.';
            $lien = $values['statut'] === 'brouillon'
                ? '/evenements'
                : '/evenements/' . (int) $evenement['id'];
            $notified = $this->notifications->notifyEventParticipants(
                (int) $evenement['id'],
                $message,
                $lien
            );
            Session::flash('success', 'Événement modifié. ' . $notified . ' inscrit' . ($notified === 1 ? '' : 's') . ' notifié' . ($notified === 1 ? '' : 's') . '.');
        } else {
            Session::flash('info', 'Aucune modification détectée.');
        }

        $this->app->redirect(BASE_URL . '/evenements?mode=gestion');
    }

    public function delete(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $evenement = $this->findManageable($id, (int) $user['id']);

        if ($evenement === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/evenements?mode=gestion');
            return;
        }

        if (!$this->evenements->softDeleteByCreator((int) $evenement['id'], (int) $user['id'])) {
            Session::flash('error', 'Cet événement n’a pas pu être déplacé dans la corbeille.');
            $this->app->redirect(BASE_URL . '/evenements?mode=gestion');
            return;
        }

        Session::flash('success', 'Événement déplacé dans la corbeille.');
        $this->app->redirect(BASE_URL . '/evenements?mode=gestion');
    }

    public function restore(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/evenements?mode=corbeille');
            return;
        }

        if (!$this->evenements->restoreByCreator((int) $id, (int) $user['id'])) {
            $this->notFound();
            return;
        }

        Session::flash('success', 'Événement restauré.');
        $this->app->redirect(BASE_URL . '/evenements?mode=corbeille');
    }

    private function requireResponsable(): ?array
    {
        $user = Session::user();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return null;
        }

        if (($user['role'] ?? '') !== 'responsable') {
            $this->app->response()->status(403);
            $this->app->render('errors/error', ['code' => 403]);
            return null;
        }

        return $user;
    }

    private function findManageable(string $id, int $createurId): ?array
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->notFound();
            return null;
        }

        $evenement = $this->evenements->findManageableByCreator((int) $id, $createurId);

        if ($evenement === null) {
            $this->notFound();
        }

        return $evenement;
    }

    private function postedValues(): array
    {
        $data = $this->app->request()->data;
        $values = [];

        foreach (['titre', 'description', 'date_debut', 'date_fin', 'lieu', 'capacite', 'statut'] as $field) {
            $value = $data->{$field} ?? '';
            $values[$field] = is_string($value) ? trim($value) : '';
        }

        return $values;
    }

    private function validateValues(array $values)
    {
        if ($values['titre'] === '' || $values['lieu'] === '') {
            return 'Le titre et le lieu sont obligatoires.';
        }

        $length = static fn (string $value): int => function_exists('mb_strlen')
            ? mb_strlen($value, 'UTF-8')
            : strlen($value);

        if ($length($values['titre']) > 150 || $length($values['lieu']) > 150) {
            return 'Le titre et le lieu ne doivent pas dépasser 150 caractères.';
        }

        if ($length($values['description']) > 5000) {
            return 'La description ne doit pas dépasser 5 000 caractères.';
        }

        if (!in_array($values['statut'], self::STATUTS_GESTION, true)) {
            return 'Veuillez choisir un statut valide.';
        }

        $dateDebut = $this->storageDateTime($values['date_debut']);
        $dateFin = $this->storageDateTime($values['date_fin']);

        if ($dateDebut === null || $dateFin === null) {
            return 'Veuillez saisir des dates et horaires valides.';
        }

        if ($dateFin <= $dateDebut) {
            return 'La fin de l’événement doit être après son début.';
        }

        if (!ctype_digit($values['capacite']) || (int) $values['capacite'] < 1 || (int) $values['capacite'] > 10000) {
            return 'La capacité doit être un nombre entier entre 1 et 10 000.';
        }

        return [
            'date_debut' => $dateDebut,
            'date_fin' => $dateFin,
        ];
    }

    private function statusNotificationMessage(string $titre, string $statut): string
    {
        $statusMessages = [
            'brouillon' => 'a été déplacé en brouillon.',
            'publie' => 'est maintenant publié.',
            'annule' => 'a été annulé.',
            'termine' => 'est terminé.',
        ];

        return 'L’événement « ' . $titre . ' » ' . ($statusMessages[$statut] ?? 'a été modifié.');
    }

    private function storageDateTime(string $value): ?string
    {
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value);
        $errors = \DateTimeImmutable::getLastErrors();

        if ($date === false || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            return null;
        }

        if ($date->format('Y-m-d\TH:i') !== $value) {
            return null;
        }

        return $date->format('Y-m-d H:i:s');
    }

    private function valuesFromEvent(array $evenement): array
    {
        return [
            'titre' => (string) $evenement['titre'],
            'description' => (string) ($evenement['description'] ?? ''),
            'date_debut' => date('Y-m-d\TH:i', strtotime((string) $evenement['date_debut'])),
            'date_fin' => date('Y-m-d\TH:i', strtotime((string) $evenement['date_fin'])),
            'lieu' => (string) $evenement['lieu'],
            'capacite' => (string) $evenement['capacite'],
            'statut' => (string) $evenement['statut'],
        ];
    }

    private function renderForm(array $user, array $values, ?string $formError, int $id): void
    {
        $this->app->render('evenements/form', [
            'user' => $user,
            'evenementId' => $id,
            'values' => $values,
            'formError' => $formError,
            'csrf' => Session::csrfToken(),
            'flashes' => Session::flashes(),
        ]);
    }

    private function csrfValid(): bool
    {
        $token = $this->app->request()->data->_token ?? '';

        return is_string($token) && Session::verifyCsrf($token);
    }

    private function notFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/404');
    }
}
