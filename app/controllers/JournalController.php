<?php
namespace app\controllers;

use app\models\Journal;
use app\models\Parametre;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class JournalController
{
    private const PAR_PAGE = 20;

    protected Engine $app;

    private Journal $journal;

    private User $users;

    private Parametre $parametres;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->journal = new Journal($db);
        $this->users = new User($db);
        $this->parametres = new Parametre($db);
    }

    public function index(): void
    {
        $admin = $this->requireAdmin();

        if ($admin === null) {
            return;
        }

        $filters = $this->filters();
        $perPage = $this->parametres->taillePage(self::PAR_PAGE);
        $result = $this->journal->paginate($filters, $perPage);

        $this->render('journal/index', [
            'user' => $admin,
            'entrees' => $result['items'],
            'total' => $result['total'],
            'page' => $result['page'],
            'pages' => $result['pages'],
            'filters' => $filters,
            'utilisateurs' => $this->journal->users(),
            'actions' => $this->journal->actions(),
            'parPage' => $perPage,
        ]);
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

    private function filters(): array
    {
        $query = $this->app->request()->query;
        $date = trim((string) ($query->date ?? ''));

        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $matches)) {
            $date = '';
        } elseif (!checkdate((int) $matches[2], (int) $matches[3], (int) $matches[1])) {
            $date = '';
        }

        return [
            'user_id' => max(0, (int) ($query->user_id ?? 0)),
            'action' => trim((string) ($query->action ?? '')),
            'date' => $date,
            'page' => max(1, (int) ($query->page ?? 1)),
        ];
    }

    private function render(string $view, array $data): void
    {
        $data['nonce'] = $this->app->get('csp_nonce');
        $data['csrf'] = Session::csrfToken();
        $data['flashes'] = Session::flashes();

        $this->app->render($view, $data);
    }
}
