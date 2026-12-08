<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Annonce;
use app\models\Notification;
use app\utils\Session;
use flight\Engine;

class AnnonceController
{
    private const PAR_PAGE = 10;

    private const STATUTS = ['brouillon', 'publie'];

    protected Engine $app;

    private Annonce $annonces;

    private Notification $notifications;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $db = $app->db();
        $this->annonces = new Annonce($db);
        $this->notifications = new Notification($db);
    }

    public function index(): void
    {
        $user = Session::user();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        if ($user['role'] !== 'etudiant') {
            $this->app->response()->status(403);
            $this->app->render('errors/error', ['code' => 403]);
            return;
        }

        $query = $this->app->request()->query;

        $recherche = trim((string) ($query->recherche ?? ''));
        $tri = (string) ($query->tri ?? 'recent');

        if (!in_array($tri, ['recent', 'ancien'], true)) {
            $tri = 'recent';
        }

        $page = max(1, (int) ($query->page ?? 1));

        $resultat = $this->annonces->paginatePublished($recherche, $tri, $page, self::PAR_PAGE);
        $total = $resultat['total'];
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));

        if ($page > $pages) {
            $page = $pages;
            $resultat = $this->annonces->paginatePublished($recherche, $tri, $page, self::PAR_PAGE);
        }

        $this->app->render('annonces/index', [
            'user' => $user,
            'annonces' => $resultat['items'],
            'recherche' => $recherche,
            'tri' => $tri,
            'page' => $page,
            'pages' => $pages,
            'total' => $total,
        ]);
    }

    public function show(string $id): void
    {
        $user = Session::user();

        if ($user === null) {
            $this->app->redirect(BASE_URL . '/connexion');
            return;
        }

        if ($user['role'] !== 'etudiant') {
            $this->app->response()->status(403);
            $this->app->render('errors/error', ['code' => 403]);
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $annonce = $this->annonces->findPublishedById((int) $id);

        if ($annonce === null) {
            $this->app->response()->status(404);
            $this->app->render('errors/404');
            return;
        }

        $this->app->render('annonces/show', [
            'user' => $user,
            'annonce' => $annonce,
        ]);
    }

    public function manage(): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $requestedMode = $this->app->request()->query->mode ?? '';
        $mode = is_string($requestedMode) && in_array($requestedMode, ['gestion', 'corbeille'], true)
            ? $requestedMode
            : 'liste';

        $this->app->render('annonces/manage', [
            'user' => $user,
            'annonces' => $mode === 'corbeille'
                ? $this->annonces->findDeletedByAuthor((int) $user['id'])
                : $this->annonces->findByAuthor((int) $user['id']),
            'mode' => $mode,
            'csrf' => Session::csrfToken(),
            'flashes' => Session::flashes(),
        ]);
    }

    public function create(): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $this->renderForm($user, [
            'titre' => '',
            'contenu' => '',
            'statut' => 'brouillon',
        ], null, false);
    }

    public function store(): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $values = $this->submittedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($user, $values, 'Votre session a expiré. Merci de réessayer.', false);
            return;
        }

        $error = $this->validateAnnouncement($values);

        if ($error !== null) {
            $this->renderForm($user, $values, $error, false);
            return;
        }

        $annonceId = $this->annonces->create(
            (int) $user['id'],
            $values['titre'],
            $values['contenu'],
            $values['statut']
        );

        if ($values['statut'] === 'publie') {
            $notified = $this->notifications->notifyStudents(
                'Nouvelle annonce publiée : « ' . $values['titre'] . ' ».',
                '/annonces/' . $annonceId
            );
            Session::flash('success', 'Annonce publiée. ' . $notified . ' étudiant' . ($notified === 1 ? '' : 's') . ' notifié' . ($notified === 1 ? '' : 's') . '.');
        } else {
            Session::flash('success', 'Annonce enregistrée en brouillon.');
        }

        $this->app->redirect(BASE_URL . '/gestion-annonces?mode=gestion');
    }

    public function edit(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $annonce = $this->findOwnedAnnouncement($id, (int) $user['id']);

        if ($annonce === null) {
            return;
        }

        $this->renderForm($user, [
            'titre' => (string) $annonce['titre'],
            'contenu' => (string) $annonce['contenu'],
            'statut' => (string) $annonce['statut'],
        ], null, true, (int) $annonce['id']);
    }

    public function update(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $annonce = $this->findOwnedAnnouncement($id, (int) $user['id']);

        if ($annonce === null) {
            return;
        }

        $values = $this->submittedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($user, $values, 'Votre session a expiré. Merci de réessayer.', true, (int) $annonce['id']);
            return;
        }

        $error = $this->validateAnnouncement($values);

        if ($error !== null) {
            $this->renderForm($user, $values, $error, true, (int) $annonce['id']);
            return;
        }

        if (!$this->annonces->updateByAuthor(
            (int) $user['id'],
            (int) $annonce['id'],
            $values['titre'],
            $values['contenu'],
            $values['statut']
        )) {
            $this->renderForm($user, $values, 'Cette annonce n’a pas pu être modifiée.', true, (int) $annonce['id']);
            return;
        }

        if (($annonce['statut'] ?? '') !== 'publie' && $values['statut'] === 'publie') {
            $notified = $this->notifications->notifyStudents(
                'Nouvelle annonce publiée : « ' . $values['titre'] . ' ».',
                '/annonces/' . (int) $annonce['id']
            );
            Session::flash('success', 'Annonce publiée. ' . $notified . ' étudiant' . ($notified === 1 ? '' : 's') . ' notifié' . ($notified === 1 ? '' : 's') . '.');
        } else {
            Session::flash('success', 'Annonce modifiée.');
        }

        $this->app->redirect(BASE_URL . '/gestion-annonces?mode=gestion');
    }

    public function delete(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        $annonce = $this->findOwnedAnnouncement($id, (int) $user['id']);

        if ($annonce === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/gestion-annonces?mode=gestion');
            return;
        }

        if (!$this->annonces->softDeleteByAuthor((int) $user['id'], (int) $annonce['id'])) {
            Session::flash('error', 'Cette annonce n’a pas pu être déplacée dans la corbeille.');
            $this->app->redirect(BASE_URL . '/gestion-annonces?mode=gestion');
            return;
        }

        Session::flash('success', 'Annonce déplacée dans la corbeille.');
        $this->app->redirect(BASE_URL . '/gestion-annonces?mode=gestion');
    }

    public function restore(string $id): void
    {
        $user = $this->requireResponsable();

        if ($user === null) {
            return;
        }

        if (!ctype_digit($id) || (int) $id < 1) {
            $this->renderNotFound();
            return;
        }

        $annonce = $this->annonces->findDeletedByAuthorAndId((int) $user['id'], (int) $id);

        if ($annonce === null) {
            $this->renderNotFound();
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/gestion-annonces?mode=corbeille');
            return;
        }

        if (!$this->annonces->restoreByAuthor((int) $user['id'], (int) $id)) {
            Session::flash('error', 'Cette annonce n’a pas pu être restaurée.');
            $this->app->redirect(BASE_URL . '/gestion-annonces?mode=corbeille');
            return;
        }

        Session::flash('success', 'Annonce restaurée.');
        $this->app->redirect(BASE_URL . '/gestion-annonces?mode=corbeille');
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

    private function findOwnedAnnouncement(string $id, int $auteurId): ?array
    {
        if (!ctype_digit($id) || (int) $id < 1) {
            $this->renderNotFound();
            return null;
        }

        $annonce = $this->annonces->findByAuthorAndId($auteurId, (int) $id);

        if ($annonce === null) {
            $this->renderNotFound();
        }

        return $annonce;
    }

    private function renderNotFound(): void
    {
        $this->app->response()->status(404);
        $this->app->render('errors/404');
    }

    /**
     * @return array{titre: string, contenu: string, statut: string}
     */
    private function submittedValues(): array
    {
        $data = $this->app->request()->data;
        $titre = $data->titre ?? '';
        $contenu = $data->contenu ?? '';
        $statut = $data->statut ?? '';

        return [
            'titre' => is_string($titre) ? trim($titre) : '',
            'contenu' => is_string($contenu) ? trim($contenu) : '',
            'statut' => is_string($statut) ? $statut : '',
        ];
    }

    /**
     * @param array{titre: string, contenu: string, statut: string} $values
     */
    private function validateAnnouncement(array $values): ?string
    {
        if ($values['titre'] === '' || $values['contenu'] === '') {
            return 'Le titre et le contenu sont obligatoires.';
        }

        $titleLength = function_exists('mb_strlen')
            ? mb_strlen($values['titre'], 'UTF-8')
            : strlen($values['titre']);
        $contentLength = function_exists('mb_strlen')
            ? mb_strlen($values['contenu'], 'UTF-8')
            : strlen($values['contenu']);

        if ($titleLength > 150) {
            return 'Le titre ne peut pas dépasser 150 caractères.';
        }

        if ($contentLength > 10000) {
            return 'Le contenu ne peut pas dépasser 10 000 caractères.';
        }

        if (!in_array($values['statut'], self::STATUTS, true)) {
            return 'Veuillez choisir un statut valide.';
        }

        return null;
    }

    /**
     * @param array{titre: string, contenu: string, statut: string} $values
     */
    private function renderForm(
        array $user,
        array $values,
        ?string $error,
        bool $editing,
        int $id = 0
    ): void {
        $this->app->render('annonces/form', [
            'user' => $user,
            'values' => $values,
            'formError' => $error,
            'editing' => $editing,
            'annonceId' => $id,
            'csrf' => Session::csrfToken(),
        ]);
    }

    private function csrfValid(): bool
    {
        $token = $this->app->request()->data->_token ?? '';

        return is_string($token) && Session::verifyCsrf($token);
    }

}