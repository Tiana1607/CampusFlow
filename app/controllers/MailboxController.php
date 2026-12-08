<?php
namespace app\controllers;

use app\models\DevMailbox;
use app\utils\Session;
use flight\Engine;

class MailboxController
{
    protected Engine $app;

    private DevMailbox $mailbox;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->mailbox = new DevMailbox();
    }

    public function index(): void
    {
        if (!$this->enabled()) {
            $this->app->halt(404, $this->app->view()->fetch('errors/404'));
            return;
        }

        $this->app->render('dev/mailbox', [
            'mails' => $this->mailbox->all(),
            'flashes' => Session::flashes(),
            'csrf' => Session::csrfToken(),
        ]);
    }

    public function clear(): void
    {
        if (!$this->enabled()) {
            $this->app->halt(404, $this->app->view()->fetch('errors/404'));
            return;
        }

        $token = (string) ($this->app->request()->data->_token ?? '');

        if (!Session::verifyCsrf($token)) {
            Session::remove('_csrf');
            Session::flash('error', 'Votre session a expiré. Merci de réessayer.');
            $this->app->redirect(BASE_URL . '/boite-mail');
            return;
        }

        $this->mailbox->clear();
        Session::flash('success', 'Boîte mail de développement vidée.');

        $this->app->redirect(BASE_URL . '/boite-mail');
    }

    private function enabled(): bool
    {
        return defined('MAIL_DEV') && MAIL_DEV === true;
    }
}