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
            \Reponse::erreur('Commande introuvable', 404);
            return;
        }

        \Reponse::ok($commande);
    }

    public function creer(): void
    {
        $data = json_decode($this->app->request()->getBody(), true);
        if (!is_array($data)) {
            \Reponse::erreur('Corps JSON invalide', 400);
            return;
        }

        $etudiantId = (int) ($data['etudiant_id'] ?? 0);
        if ($etudiantId === 0 && isset($data['client'])) {
            $etudiant = $this->commandes->findActiveStudentByName(trim((string) $data['client']));
            $etudiantId = $etudiant !== null ? (int) $etudiant['id'] : 0;
        }
        if ($etudiantId === 0) {
            \Reponse::erreur('etudiant_id ou client est requis', 400);
            return;
        }
        if (isset($data['montant']) && (!is_numeric($data['montant']) || (float) $data['montant'] < 0)) {
            \Reponse::erreur('Montant invalide', 400);
            return;
        }
        if (isset($data['date_cmd'])) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $data['date_cmd']);
            if ($date === false || $date->format('Y-m-d') !== (string) $data['date_cmd']) {
                \Reponse::erreur('Date invalide', 400);
                return;
            }
        }

        $id = $this->commandes->createApi($etudiantId);

        $this->app->response()->header('Location', "/api/v1/commandes/$id");
        \Reponse::ok(['id' => $id], 201);
    }

    public function modifier(int $id): void
    {
        $commande = $this->commandes->findForManager($id);
        if ($commande === null) {
            \Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $data = json_decode($this->app->request()->getBody(), true);
        if (!is_array($data)) {
            \Reponse::erreur('Corps JSON invalide', 400);
            return;
        }
        if (isset($data['montant']) && (!is_numeric($data['montant']) || (float) $data['montant'] < 0)) {
            \Reponse::erreur('Montant invalide', 400);
            return;
        }
        if (isset($data['date_cmd'])) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $data['date_cmd']);
            if ($date === false || $date->format('Y-m-d') !== (string) $data['date_cmd']) {
                \Reponse::erreur('Date invalide', 400);
                return;
            }
        }

        $statutEnvoye = (string) ($data['statut'] ?? $commande['statut']);
        $statut = in_array($statutEnvoye, ['payee', 'payée'], true)
            ? 'terminee'
            : $statutEnvoye;
        $paiementEnvoye = $data['statut_paiement'] ?? $data['paiement']
            ?? (in_array($statutEnvoye, ['payee', 'payée'], true) ? 'paye' : $commande['statut_paiement']);
        $statutPaiement = in_array((string) $paiementEnvoye, ['payee', 'payée', 'paye'], true)
            ? 'paye'
            : (string) $paiementEnvoye;

        if (!in_array($statut, ['en_attente', 'en_cours', 'terminee', 'annulee', 'refusee'], true)
            || !in_array($statutPaiement, ['a_payer', 'paye', 'annule'], true)
        ) {
            \Reponse::erreur('Statut ou paiement invalide', 400);
            return;
        }

        if (!$this->commandes->updateApi($id, $statut, $statutPaiement)) {
            \Reponse::erreur('Commande introuvable', 404);
            return;
        }
        \Reponse::ok($this->commandes->findForManager($id));
    }

    public function supprimer(int $id): void
    {
        if ($this->commandes->findForManager($id) === null) {
            \Reponse::erreur('Commande introuvable', 404);
            return;
        }
        if (!$this->commandes->deleteApi($id)) {
            \Reponse::erreur('Commande introuvable', 404);
            return;
        }

        $this->app->response()->status(204);
    }
}