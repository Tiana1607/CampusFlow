<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Annonce;
<<<<<<< HEAD
use app\models\Notification;
=======
>>>>>>> Dev2_annonces
use app\utils\Session;
use flight\Engine;

class AnnonceController
{
    private const PAR_PAGE = 10;

    protected Engine $app;

    private Annonce $annonces;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->annonces = new Annonce($app->db());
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
}