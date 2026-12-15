<?php

namespace app\api\v2;

use app\models\Commande;
use flight\Engine;

class CommandeControllerV2
{
    private Engine $app;
    private Commande $commandes;

    public function __construct(Engine $app)
    {
        $this->app = $app;
        $this->commandes = new Commande($app->db());
    }

    public function lister(): void
    {
        $query = $this->app->request()->query;
        $page = filter_var($query->page ?? 1, FILTER_VALIDATE_INT);
        $limite = filter_var($query->limite ?? 10, FILTER_VALIDATE_INT);
        $statut = trim((string) ($query->statut ?? ''));
        $champs = [];

        if ($page === false || $page < 1) {
            $champs['page'] = 'doit être un entier positif';
        }
        if ($limite === false || $limite < 1) {
            $champs['limite'] = 'doit être un entier positif';
        }
        if ($statut !== '' && !in_array(
            $statut,
            ['en_attente', 'en_cours', 'terminee', 'annulee', 'refusee', 'payee'],
            true
        )) {
            $champs['statut'] = 'statut invalide';
        }
        if ($champs !== []) {
            $this->app->json([
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Paramètres invalides',
                    'champs' => $champs,
                ],
            ], 400);
            return;
        }

        $filtreStatut = $statut === '' ? null : $statut;
        $commandes = $this->commandes->lister($filtreStatut, $limite, ($page - 1) * $limite);
        $this->app->json([
            'data' => array_map([CommandePresenterV2::class, 'presenter'], $commandes),
            'meta' => [
                'page' => $page,
                'limite' => $limite,
                'total' => $this->commandes->compter($filtreStatut),
            ],
        ]);
    }

    public function lire(int $id): void
    {
        $commande = $this->commandes->findForManager($id);
        if ($commande === null) {
            $this->app->json([
                'erreur' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Commande introuvable',
                    'champs' => [],
                ],
            ], 404);
            return;
        }

        $this->app->json(CommandePresenterV2::presenter($commande));
    }

    public function creer(): void
    {
        $data = json_decode($this->app->request()->getBody(), true);
        if (!is_array($data)) {
            $this->app->json([
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Corps JSON invalide',
                    'champs' => ['corps' => 'JSON invalide'],
                ],
            ], 400);
            return;
        }

        $donneesValidation = $data;
        $donneesValidation['montant'] = is_array($data['montant'] ?? null)
            ? ($data['montant']['valeur'] ?? null)
            : ($data['montant'] ?? null);
        $donneesValidation['date_cmd'] = $data['date_commande'] ?? null;
        $erreurs = Commande::valider($donneesValidation);
        if ($erreurs !== []) {
            if (isset($erreurs['date_cmd'])) {
                $erreurs['date_commande'] = $erreurs['date_cmd'];
                unset($erreurs['date_cmd']);
            }
            $this->app->json([
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Données invalides',
                    'champs' => $erreurs,
                ],
            ], 400);
            return;
        }

        $etudiantId = (int) ($data['etudiant_id'] ?? 0);
        if ($etudiantId === 0) {
            $etudiant = $this->commandes->findActiveStudentByName(trim((string) $data['client']));
            $etudiantId = $etudiant !== null ? (int) $etudiant['id'] : 0;
        }
        if ($etudiantId === 0) {
            $this->app->json([
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Données invalides',
                    'champs' => ['client' => 'étudiant introuvable'],
                ],
            ], 400);
            return;
        }

        $id = $this->commandes->createApi($etudiantId);
        $commande = $this->commandes->findForManager($id);
        $this->app->response()->header('Location', "/api/v2/commandes/$id");
        $this->app->json(CommandePresenterV2::presenter($commande), 201);
    }

    public function modifier(int $id): void
    {
        $commande = $this->commandes->findForManager($id);
        if ($commande === null) {
            $this->app->json([
                'erreur' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Commande introuvable',
                    'champs' => [],
                ],
            ], 404);
            return;
        }

        $data = json_decode($this->app->request()->getBody(), true);
        if (!is_array($data)) {
            $this->app->json([
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Corps JSON invalide',
                    'champs' => ['corps' => 'JSON invalide'],
                ],
            ], 400);
            return;
        }

        $donneesValidation = $data;
        $donneesValidation['montant'] = is_array($data['montant'] ?? null)
            ? ($data['montant']['valeur'] ?? null)
            : ($data['montant'] ?? null);
        $donneesValidation['date_cmd'] = $data['date_commande'] ?? null;
        $erreurs = Commande::valider($donneesValidation);
        if ($erreurs !== []) {
            if (isset($erreurs['date_cmd'])) {
                $erreurs['date_commande'] = $erreurs['date_cmd'];
                unset($erreurs['date_cmd']);
            }
            $this->app->json([
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Données invalides',
                    'champs' => $erreurs,
                ],
            ], 400);
            return;
        }

        $statutEnvoye = (string) ($data['statut'] ?? $commande['statut']);
        $statut = in_array($statutEnvoye, ['payee', 'payée'], true) ? 'terminee' : $statutEnvoye;
        $statutPaiement = in_array($statutEnvoye, ['payee', 'payée'], true)
            ? 'paye'
            : (string) ($data['statut_paiement'] ?? $commande['statut_paiement']);
        if (!in_array($statut, ['en_attente', 'en_cours', 'terminee', 'annulee', 'refusee'], true)
            || !in_array($statutPaiement, ['a_payer', 'paye', 'annule'], true)
        ) {
            $this->app->json([
                'erreur' => [
                    'code' => 'VALIDATION',
                    'message' => 'Données invalides',
                    'champs' => ['statut' => 'statut ou paiement invalide'],
                ],
            ], 400);
            return;
        }

        if (!$this->commandes->updateApi($id, $statut, $statutPaiement)) {
            $this->app->json([
                'erreur' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Commande introuvable',
                    'champs' => [],
                ],
            ], 404);
            return;
        }

        $this->app->json(CommandePresenterV2::presenter($this->commandes->findForManager($id)));
    }

    public function supprimer(int $id): void
    {
        if ($this->commandes->findForManager($id) === null || !$this->commandes->deleteApi($id)) {
            $this->app->json([
                'erreur' => [
                    'code' => 'NOT_FOUND',
                    'message' => 'Commande introuvable',
                    'champs' => [],
                ],
            ], 404);
            return;
        }

        $this->app->response()->status(204);
    }
}
