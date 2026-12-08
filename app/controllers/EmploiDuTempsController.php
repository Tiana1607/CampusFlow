<?php
namespace app\controllers;

use app\models\Cours;
use app\models\Journal;
use app\models\Salle;
use app\models\User;
use app\utils\Session;
use DateTimeImmutable;
use flight\Engine;

class EmploiDuTempsController
{
    private const PAR_PAGE = 12;

    protected Engine $app;

    private Cours $cours;

    private Salle $salles;

    private User $users;

    private Journal $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->cours = new Cours($db);
        $this->salles = new Salle($db);
        $this->users = new User($db);
        $this->journal = new Journal($db);
    }

    public function index(): void
    {
        $user = $this->requireUser();

        if ($user === null) {
            return;
        }

        $canManage = $this->isManager($user);

        if (($user['role'] ?? '') === 'etudiant') {
            $groupe = (string) ($user['groupe'] ?? '');
            $semaine = $this->weekFromQuery();
            $range = $this->weekRange($semaine);
            $items = $groupe !== '' ? $this->cours->forGroup($groupe, $range['from'], $range['to']) : [];

            $this->render('emploi-du-temps/index', [
                'user' => $user,
                'canManage' => false,
                'mode' => 'etudiant',
                'cours' => $items,
                'total' => count($items),
                'page' => 1,
                'pages' => 1,
                'filters' => [
                    'q' => '',
                    'groupe' => $groupe,
                    'salle_id' => 0,
                    'date' => '',
                    'semaine' => $semaine,
                    'corbeille' => false,
                    'page' => 1,
                ],
                'groupes' => [],
                'salles' => [],
            ]);
            return;
        }

        $filters = $this->filters();
        $range = $this->weekRange((string) $filters['semaine']);
        $filters['from'] = $range['from'];
        $filters['to'] = $range['to'];
        $result = $this->cours->paginate($filters, self::PAR_PAGE);

        $this->render('emploi-du-temps/index', [
            'user' => $user,
            'canManage' => $canManage,
            'mode' => 'gestion',
            'cours' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'filters' => $filters,
            'groupes' => $this->cours->groups(),
            'salles' => $this->salles->paginate([], 10000)['items'],
        ]);
    }

    public function show(): void
    {
        $user = $this->requireUser();

        if ($user === null) {
            return;
        }

        $cours = $this->findFromQuery();

        if ($cours === null) {
            return;
        }

        if (
            ($user['role'] ?? '') === 'etudiant'
            && (string) $cours['groupe'] !== (string) ($user['groupe'] ?? '')
        ) {
            $this->app->halt(403, $this->app->view()->fetch('errors/403'));
            return;
        }

        $this->render('emploi-du-temps/show', [
            'user' => $user,
            'canManage' => $this->isManager($user),
            'cours' => $cours,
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

        $id = $this->cours->create(
            $values['intitule'],
            $values['date'],
            $values['heure_debut'],
            $values['heure_fin'],
            $values['salle_id'],
            $values['groupe'],
            $values['infos']
        );

        $this->journal->log(
            (int) $user['id'],
            'creation_cours',
            'cours',
            $id,
            'Cours « ' . $values['intitule'] . ' » créé pour le groupe ' . $values['groupe']
        );

        Session::flash('success', 'Le cours « ' . $values['intitule'] . ' » a été créé.');
        $this->app->redirect(BASE_URL . '/emploi-du-temps');
    }

    public function edit(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $cours = $this->findFromQuery();

        if ($cours === null) {
            return;
        }

        $this->renderForm($user, $cours, $this->valuesFromCours($cours), []);
    }

    public function update(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $cours = $this->cours->findById($id);

        if ($cours === null) {
            $this->notFound();
            return;
        }

        $values = $this->postedValues();

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm($user, $cours, $values, [], 'Votre session a expiré. Merci de réessayer.');
            return;
        }

        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm($user, $cours, $values, $errors);
            return;
        }

        $this->cours->update(
            $id,
            $values['intitule'],
            $values['date'],
            $values['heure_debut'],
            $values['heure_fin'],
            $values['salle_id'],
            $values['groupe'],
            $values['infos']
        );

        $this->journal->log(
            (int) $user['id'],
            'modification_cours',
            'cours',
            $id,
            'Cours « ' . $values['intitule'] . ' » modifié pour le groupe ' . $values['groupe']
        );

        Session::flash('success', 'Le cours « ' . $values['intitule'] . ' » a été modifié.');
        $this->app->redirect(BASE_URL . '/cours?id=' . $id);
    }

    public function delete(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/emploi-du-temps');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $cours = $this->cours->findById($id);

        if ($cours === null) {
            $this->notFound();
            return;
        }

        $this->cours->softDelete($id);

        $this->journal->log(
            (int) $user['id'],
            'suppression_cours',
            'cours',
            $id,
            'Cours « ' . $cours['intitule'] . ' » supprimé'
        );

        Session::flash('success', 'Le cours « ' . $cours['intitule'] . ' » a été supprimé.');
        $this->app->redirect(BASE_URL . '/emploi-du-temps');
    }

    public function restore(): void
    {
        $user = $this->requireManager();

        if ($user === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/emploi-du-temps?corbeille=1');
            return;
        }

        $id = (int) ($this->app->request()->data->id ?? 0);
        $cours = $this->cours->findById($id, true);

        if ($cours === null || $cours['deleted_at'] === null) {
            $this->notFound();
            return;
        }

        $this->cours->restore($id);

        $this->journal->log(
            (int) $user['id'],
            'restauration_cours',
            'cours',
            $id,
            'Cours « ' . $cours['intitule'] . ' » restauré'
        );

        Session::flash('success', 'Le cours « ' . $cours['intitule'] . ' » a été restauré.');
        $this->app->redirect(BASE_URL . '/emploi-du-temps?corbeille=1');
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
        $cours = $this->cours->findById($id);

        if ($cours === null) {
            $this->notFound();
            return null;
        }

        return $cours;
    }

    private function filters(): array
    {
        $query = $this->app->request()->query;
        $semaine = $this->weekFromQuery();

        return [
            'q' => trim((string) ($query->q ?? '')),
            'groupe' => trim((string) ($query->groupe ?? '')),
            'salle_id' => max(0, (int) ($query->salle_id ?? 0)),
            'date' => $this->validDate((string) ($query->date ?? '')),
            'semaine' => $semaine,
            'corbeille' => (string) ($query->corbeille ?? '') === '1',
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
    }

    private function weekFromQuery(): string
    {
        return $this->validDate((string) ($this->app->request()->query->semaine ?? ''));
    }

    private function validDate(string $date): string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            return '';
        }

        if (!checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            return '';
        }

        return $date;
    }

    private function weekRange(string $semaine): array
    {
        if ($semaine === '') {
            return ['from' => null, 'to' => null];
        }

        $date = new DateTimeImmutable($semaine);
        $lundi = $date->modify('monday this week');

        return [
            'from' => $lundi->format('Y-m-d'),
            'to' => $lundi->modify('+6 days')->format('Y-m-d'),
        ];
    }

    private function postedValues(): array
    {
        $data = $this->app->request()->data;
        $salleId = (int) ($data->salle_id ?? 0);

        return [
            'intitule' => trim((string) ($data->intitule ?? '')),
            'date' => trim((string) ($data->date ?? '')),
            'heure_debut' => trim((string) ($data->heure_debut ?? '')),
            'heure_fin' => trim((string) ($data->heure_fin ?? '')),
            'salle_id' => $salleId > 0 ? $salleId : null,
            'groupe' => trim((string) ($data->groupe ?? '')),
            'infos' => trim((string) ($data->infos ?? '')),
        ];
    }

    private function validate(array $values): array
    {
        $errors = [];

        if ($values['intitule'] === '') {
            $errors['intitule'] = 'L’intitulé du cours est obligatoire.';
        } elseif (strlen($values['intitule']) > 150) {
            $errors['intitule'] = 'L’intitulé ne doit pas dépasser 150 caractères.';
        }

        if ($this->validDate($values['date']) === '') {
            $errors['date'] = 'La date est invalide.';
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $values['heure_debut'])) {
            $errors['heure_debut'] = 'L’heure de début est invalide.';
        }

        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $values['heure_fin'])) {
            $errors['heure_fin'] = 'L’heure de fin est invalide.';
        }

        if (
            !isset($errors['heure_debut'])
            && !isset($errors['heure_fin'])
            && $values['heure_fin'] <= $values['heure_debut']
        ) {
            $errors['heure_fin'] = 'L’heure de fin doit être postérieure à l’heure de début.';
        }

        if ($values['groupe'] === '') {
            $errors['groupe'] = 'Le groupe est obligatoire.';
        } elseif (strlen($values['groupe']) > 50) {
            $errors['groupe'] = 'Le groupe ne doit pas dépasser 50 caractères.';
        }

        if ($values['salle_id'] !== null && $this->salles->findById($values['salle_id']) === null) {
            $errors['salle_id'] = 'La salle choisie est introuvable.';
        }

        if (strlen((string) $values['infos']) > 500) {
            $errors['infos'] = 'Les informations ne doivent pas dépasser 500 caractères.';
        }

        return $errors;
    }

    private function valuesFromCours(array $cours): array
    {
        return [
            'intitule' => (string) $cours['intitule'],
            'date' => (string) $cours['date'],
            'heure_debut' => (string) $cours['heure_debut'],
            'heure_fin' => (string) $cours['heure_fin'],
            'salle_id' => $cours['salle_id'] !== null ? (int) $cours['salle_id'] : null,
            'groupe' => (string) $cours['groupe'],
            'infos' => (string) ($cours['infos'] ?? ''),
        ];
    }

    private function emptyValues(): array
    {
        return [
            'intitule' => '',
            'date' => '',
            'heure_debut' => '',
            'heure_fin' => '',
            'salle_id' => null,
            'groupe' => '',
            'infos' => '',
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

    private function renderForm(
        array $user,
        ?array $cours,
        array $values,
        array $errors,
        ?string $formError = null
    ): void {
        $this->render('emploi-du-temps/form', [
            'user' => $user,
            'cours' => $cours,
            'values' => $values,
            'errors' => $errors,
            'formError' => $formError,
            'salles' => $this->salles->paginate([], 10000)['items'],
            'groupes' => $this->cours->groups(),
        ]);
    }

    private function render(string $view, array $data): void
    {
        $data['nonce'] = $this->app->get('csp_nonce');
        $data['csrf'] = Session::csrfToken();
        $data['flashes'] = Session::flashes();

        $this->app->render($view, $data);
    }
}
