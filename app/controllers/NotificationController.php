<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Notification;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class NotificationController
{
    private const PAR_PAGE = 12;

    protected Engine $app;

    private Notification $notifications;

    private User $users;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->notifications = new Notification($db);
        $this->users = new User($db);
    }

    public function index(): void
    {
        $user = $this->requireUser();

        if ($user === null) {
            return;
        }

        $userId = (int) $user['id'];
        $page = max(1, (int) ($this->app->request()->query->page ?? 1));

        $result = $this->notifications->paginateForUser($userId, $page, self::PAR_PAGE);
        $total = $result['total'];
        $pages = max(1, (int) ceil($total / self::PAR_PAGE));

        if ($page > $pages) {
            $page = $pages;
            $result = $this->notifications->paginateForUser($userId, $page, self::PAR_PAGE);
        }

        $this->render('notifications/index', [
            'user' => $user,
            'notifications' => $result['items'],
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'unread' => $this->notifications->unreadCount($userId),
        ]);
    }

    public function open(): void
    {
        $user = $this->requireUser();

        if ($user === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/notifications');
            return;
        }

        $data = $this->app->request()->data;
        $id = (int) ($data->id ?? 0);
        $userId = (int) $user['id'];

        $notification = $this->notifications->findForUser($id, $userId);

        if ($notification === null) {
            $this->app->halt(404, $this->app->view()->fetch('errors/404'));
            return;
        }

        $this->notifications->markRead($id, $userId);

        $lien = (string) ($notification['lien'] ?? '');
        $suivre = (string) ($data->suivre ?? '');

        if ($suivre === '1' && $lien !== '' && str_starts_with($lien, '/') && !str_starts_with($lien, '//')) {
            $this->app->redirect(BASE_URL . $lien);
            return;
        }

        Session::flash('success', 'Notification marquée comme lue.');
        $this->app->redirect(BASE_URL . '/notifications');
    }

    public function readAll(): void
    {
        $user = $this->requireUser();

        if ($user === null) {
            return;
        }

        if (!$this->csrfValid()) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/notifications');
            return;
        }

        $count = $this->notifications->markAllRead((int) $user['id']);

        $message = $count > 0
            ? $count . ' notification' . ($count > 1 ? 's' : '') . ' marquée' . ($count > 1 ? 's' : '') . ' comme lue' . ($count > 1 ? 's' : '') . '.'
            : 'Toutes vos notifications sont déjà lues.';

        Session::flash('success', $message);
        $this->app->redirect(BASE_URL . '/notifications');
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

    private function csrfValid(): bool
    {
        return Session::verifyCsrf((string) ($this->app->request()->data->_token ?? ''));
    }

    private function render(string $view, array $data): void
    {
        $data['nonce'] = $this->app->get('csp_nonce');
        $data['csrf'] = Session::csrfToken();
        $data['flashes'] = Session::flashes();

        $this->app->render($view, $data);
    }
}
