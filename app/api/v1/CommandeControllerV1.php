<?php

namespace app\api\v1;

use app\models\Commande;
use flight\Engine;

class CommandeControllerV1
{
    protected Engine $app;
    private Commande $commandes;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->commandes = new Commande($app->db());
    }

    public function lister(): void
    {
        $result = $this->commandes->paginateAll([
            'q' => '',
            'statut' => '',
            'paiement' => '',
            'type' => '',
            'tri' => 'date',
            'ordre' => 'desc',
            'page' => 1,
        ], 100);

        $this->app->json($result['items']);
    }

    public function lire(int $id): void
    {
        $commande = $this->commandes->findForManager($id);

        if ($commande === null) {
            $this->app->json(['erreur' => 'Commande introuvable'], 404);
            return;
        }

        $this->app->json($commande);
    }
}