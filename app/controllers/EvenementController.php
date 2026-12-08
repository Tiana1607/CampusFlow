<?php

declare(strict_types=1);

namespace app\controllers;

use app\models\Evenement;
use app\utils\Session;
use flight\Engine;

class EvenementController
{
    private const PAR_PAGE = 10;

    private const STATUTS = ['tous', 'publie', 'annule', 'termine'];

    private const PERIODES = ['toutes', 'avenir', 'passes'];

    private const TRIS = ['prochain', 'recent'];

    protected Engine $app;

    private Evenement $evenements;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->evenements = new Evenement($app->db());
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
        ]);
    }
}
