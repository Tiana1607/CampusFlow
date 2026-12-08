<?php
namespace app\controllers;

use app\models\Journal;
use app\models\Parametre;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class ParametresController
{
    protected Engine $app;

    private Parametre $parametres;

    private User $users;

    private Journal $journal;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->parametres = new Parametre($db);
        $this->users = new User($db);
        $this->journal = new Journal($db);
    }

    public function index(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $this->renderForm($admin, $this->parametres->all(), [], null);
    }

    public function update(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            $this->renderForm(
                $admin,
                $this->parametres->all(),
                [],
                'Votre session a expiré. Merci de réessayer.'
            );
            return;
        }

        $values = $this->postedValues();
        $errors = $this->validate($values);

        if ($errors !== []) {
            $this->renderForm($admin, $values, $errors, null);
            return;
        }

        $this->parametres->save($values);

        $this->journal->log(
            (int) $admin['id'],
            'modification_parametres',
            'parametres',
            null,
            'Paramètres généraux mis à jour'
        );

        Session::flash('success', 'Les paramètres généraux ont été enregistrés.');
        $this->app->redirect(BASE_URL . '/parametres');
    }

    private function postedValues(): array
    {
        $data = $this->app->request()->data;

        return [
            'nom_etablissement' => trim((string) ($data->nom_etablissement ?? '')),
            'taille_page' => trim((string) ($data->taille_page ?? '')),
            'tentatives_max' => trim((string) ($data->tentatives_max ?? '')),
            'duree_blocage_min' => trim((string) ($data->duree_blocage_min ?? '')),
        ];
    }

    private function validate(array $values): array
    {
        $errors = [];

        if ($values['nom_etablissement'] === '') {
            $errors['nom_etablissement'] = 'Le nom de l’établissement est obligatoire.';
        } elseif (strlen($values['nom_etablissement']) > 120) {
            $errors['nom_etablissement'] = 'Le nom ne doit pas dépasser 120 caractères.';
        }

        if (!preg_match('/^\d+$/', $values['taille_page'])) {
            $errors['taille_page'] = 'La taille de page doit être un nombre entier.';
        } elseif ((int) $values['taille_page'] < 5 || (int) $values['taille_page'] > 50) {
            $errors['taille_page'] = 'La taille de page doit être comprise entre 5 et 50.';
        }

        if (!preg_match('/^\d+$/', $values['tentatives_max'])) {
            $errors['tentatives_max'] = 'Le nombre de tentatives doit être un nombre entier.';
        } elseif ((int) $values['tentatives_max'] < 3 || (int) $values['tentatives_max'] > 20) {
            $errors['tentatives_max'] = 'Le nombre de tentatives doit être compris entre 3 et 20.';
        }

        if (!preg_match('/^\d+$/', $values['duree_blocage_min'])) {
            $errors['duree_blocage_min'] = 'La durée de blocage doit être un nombre entier.';
        } elseif ((int) $values['duree_blocage_min'] < 1 || (int) $values['duree_blocage_min'] > 120) {
            $errors['duree_blocage_min'] = 'La durée de blocage doit être comprise entre 1 et 120 minutes.';
        }

        return $errors;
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

    private function csrfValid(): bool
    {
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
    }

    private function renderForm(array $admin, array $values, array $errors, ?string $formError): void
    {
        $this->app->render('parametres/index', [
            'user' => $admin,
            'values' => $values,
            'errors' => $errors,
            'formError' => $formError,
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
            'nonce' => $this->app->get('csp_nonce'),
        ]);
    }
}
