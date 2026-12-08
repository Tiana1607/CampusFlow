<?php
namespace app\controllers;

use app\models\Token;
use app\models\User;
use app\utils\Session;
use flight\Engine;

class EmailVerificationController
{
    protected Engine $app;

    private User $users;

    private Token $tokens;

    public function __construct(Engine $app)
    {
        $this->app = $app;

        $db = $app->db();

        $this->users = new User($db);
        $this->tokens = new Token($db);
    }

    public function verify(): void
    {
        $token = (string) ($this->app->request()->query->token ?? '');
        $row = $this->tokens->findValid($token, 'verification');

        if ($row === null) {
            $this->renderInvalid();
            return;
        }

        $userId = (int) $row['user_id'];

        if ($this->users->findById($userId) === null) {
            $this->tokens->deleteUnused($userId, 'verification');
            $this->renderInvalid();
            return;
        }

        $this->users->markEmailVerified($userId);
        $this->tokens->markUsed((int) $row['id']);
        $this->tokens->deleteUnused($userId, 'verification');

        Session::flash('success', 'Votre adresse e-mail a été vérifiée.');

        $this->app->redirect(BASE_URL . '/connexion');
    }

    private function renderInvalid(): void
    {
        $this->app->render('auth/verify-email', [
            'message' => 'Lien de vérification invalide ou expiré.',
        ]);
    }
}