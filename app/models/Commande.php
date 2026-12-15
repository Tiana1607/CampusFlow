<?php

declare(strict_types=1);

namespace app\models;

use PDO;
use Throwable;

require_once __DIR__ . '/CommandeRules.php';
require_once __DIR__ . '/CommandeRepository.php';

/**
 * Orchestration des commandes : validation, transactions, journal et notifications.
 * Les requêtes SQL sont dans CommandeRepository, les règles pures dans CommandeRules.
 */
class Commande
{
    public const STATUTS = CommandeRules::STATUTS;

    private CommandeRepository $repo;

    public function __construct(PDO $db)
    {
        $this->repo = new CommandeRepository($db);
    }

    public function availableProducts(int $userId): array
    {
        return $this->repo->availableProducts($userId);
    }

    public function paginateForStudent(int $userId, int $page, int $perPage): array
    {
        return $this->repo->paginateForStudent($userId, $page, $perPage);
    }

    public function paginateAll(array $filters, int $perPage): array
    {
        return $this->repo->paginateAll($filters, $perPage);
    }

    public function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        return $this->repo->lister($statut, $limite, $decalage);
    }

    public function compter(?string $statut = null): int
    {
        return $this->repo->compter($statut);
    }

    public function findForStudent(int $id, int $userId): ?array
    {
        return $this->repo->findDetail($id, $userId);
    }

    public function findForManager(int $id): ?array
    {
        return $this->repo->findDetail($id);
    }

    public static function valider(array $data): array
    {
        $erreurs = [];

        if (trim((string) ($data['client'] ?? '')) === '') {
            $erreurs['client'] = 'obligatoire';
        }

        if (!isset($data['montant'])
            || !is_numeric($data['montant'])
            || (float) $data['montant'] < 0
            || floor((float) $data['montant']) !== (float) $data['montant']
        ) {
            $erreurs['montant'] = 'entier positif attendu';
        }

        if (isset($data['statut'])) {
            $statuts = ['en_attente', 'en_cours', 'terminee', 'annulee', 'refusee', 'payee', 'payée'];
            if (!in_array((string) $data['statut'], $statuts, true)) {
                $erreurs['statut'] = 'statut invalide';
            }
        }

        if (isset($data['date_cmd'])) {
            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', (string) $data['date_cmd']);
            if ($date === false || $date->format('Y-m-d') !== (string) $data['date_cmd']) {
                $erreurs['date_cmd'] = 'format AAAA-MM-JJ attendu';
            }
        }

        return $erreurs;
    }

    public function findActiveStudentByName(string $name): ?array
    {
        return $this->repo->findActiveStudentByName($name);
    }

    public function createApi(int $etudiantId): int
    {
        return $this->repo->insertOrder($etudiantId);
    }

    public function updateApi(int $commandeId, string $statut, string $statutPaiement): bool
    {
        return $this->repo->updateOrderApi($commandeId, $statut, $statutPaiement);
    }

    public function deleteApi(int $commandeId): bool
    {
        return $this->repo->markDeleted($commandeId);
    }

    public function createFromQuote(int $userId, array $quoteLines): array
    {
        if ($quoteLines === []) {
            return ['ok' => false, 'reason' => 'empty'];
        }

        return $this->transactional(function () use ($userId, $quoteLines): array {
            if ($this->repo->findActiveStudent($userId) === null) {
                return ['ok' => false, 'reason' => 'not_student'];
            }

            $prepared = $this->prepareQuoteLines($userId, $quoteLines);
            if ($prepared['reason'] !== null) {
                return ['ok' => false, 'reason' => $prepared['reason']];
            }

            $commandeId = $this->repo->insertOrder($userId);
            $this->repo->replaceLines($commandeId, $prepared['lines']);
            $this->log(
                $userId,
                'commande_creation',
                $commandeId,
                'Commande créée (' . count($prepared['lines']) . ' ligne(s)).'
            );

            return ['ok' => true, 'id' => $commandeId];
        });
    }

    public function updatePendingByStudent(int $commandeId, int $etudiantId, array $lignes): array
    {
        $validation = CommandeRules::validateLignes($lignes);
        if ($validation['errors'] !== []) {
            return ['ok' => false, 'errors' => $validation['errors']];
        }

        return $this->transactional(function () use ($commandeId, $etudiantId, $validation): array {
            if ($this->repo->findOrder($commandeId, $etudiantId, 'en_attente', 'a_payer') === null) {
                return [
                    'ok' => false,
                    'errors' => ['global' => 'La commande est introuvable ou ne peut plus être modifiée.'],
                ];
            }

            $prepared = $this->preparePendingLines($commandeId, $etudiantId, $validation['lignes']);
            if ($prepared['error'] !== null) {
                return ['ok' => false, 'errors' => ['global' => $prepared['error']]];
            }

            $this->repo->replaceLines($commandeId, $prepared['lines']);
            $this->log($etudiantId, 'commande_modification', $commandeId, 'Lignes de commande modifiées.');

            return ['ok' => true, 'errors' => []];
        });
    }

    public function cancelByStudent(int $commandeId, int $etudiantId): array
    {
        return $this->transactional(function () use ($commandeId, $etudiantId): array {
            if ($this->repo->findActiveStudent($etudiantId) === null) {
                return ['ok' => false, 'reason' => 'not_student'];
            }

            $commande = $this->repo->findOrder($commandeId, $etudiantId);
            if ($commande === null) {
                return ['ok' => false, 'reason' => 'not_found'];
            }

            $statut = (string) $commande['statut'];
            if (($commande['statut_paiement'] ?? '') === 'paye') {
                return ['ok' => false, 'reason' => 'already_processed'];
            }
            if (in_array($statut, ['annulee', 'refusee'], true)) {
                return ['ok' => false, 'reason' => 'cancelled'];
            }
            if (in_array($statut, ['terminee', 'annulee', 'refusee'], true)) {
                return ['ok' => false, 'message' => 'Cette commande ne peut plus être annulée.'];
            }

            $this->repo->releaseTickets($commandeId);
            $this->repo->setStatus($commandeId, 'annulee', 'annule');
            $this->log($etudiantId, 'commande_annulee', $commandeId, 'Annulation par l’étudiant.');
            $this->logStatusChange(
                $commandeId,
                $etudiantId,
                $statut,
                'annulee',
                'Annulation par l’étudiant.'
            );

            return ['ok' => true, 'message' => 'Commande annulée.'];
        });
    }

    public function confirmPayment(int $commandeId, int $confirmePar): array
    {
        return $this->transactional(function () use ($commandeId, $confirmePar): array {
            if ($this->repo->findActiveStaff($confirmePar) === null) {
                return ['ok' => false, 'reason' => 'not_found'];
            }

            $commande = $this->repo->findOrder($commandeId);
            if ($commande === null) {
                return ['ok' => false, 'reason' => 'not_found'];
            }
            if (($commande['statut_paiement'] ?? '') === 'paye') {
                return ['ok' => false, 'reason' => 'already_processed'];
            }
            if (in_array((string) $commande['statut'], ['annulee', 'refusee'], true)) {
                return ['ok' => false, 'reason' => 'already_processed'];
            }

            $lines = $this->repo->linesForUpdate($commandeId);
            if ($lines === []) {
                return ['ok' => false, 'reason' => 'not_found'];
            }

            $etudiantId = (int) $commande['etudiant_id'];
            foreach ($lines as $line) {
                if (($line['produit_type'] ?? '') !== 'billet') {
                    continue;
                }

                $eventId = (int) $line['evenement_id'];
                $event = $this->repo->findEventForUpdate($eventId);
                if ($event === null
                    || ($event['statut'] ?? '') !== 'publie'
                    || !empty($event['deleted_at'])
                ) {
                    return ['ok' => false, 'reason' => 'event_unavailable'];
                }
                $inscriptions = $this->repo->inscriptionStatus($eventId, $etudiantId);
                if ($inscriptions['deja_inscrit']) {
                    return ['ok' => false, 'reason' => 'already_registered'];
                }
                if ($inscriptions['inscrits'] >= (int) $event['capacite']) {
                    return ['ok' => false, 'reason' => 'event_full'];
                }

                $this->repo->insertInscription($eventId, $etudiantId, (int) $line['id']);
            }

            if (!$this->repo->setPaymentConfirmed($commandeId, $confirmePar)) {
                return ['ok' => false, 'reason' => 'already_processed'];
            }

            $ancienStatut = (string) $commande['statut'];
            $nouveauStatut = $ancienStatut === 'en_attente' ? 'en_cours' : $ancienStatut;
            $this->log($confirmePar, 'commande_paiement_confirme', $commandeId, 'Paiement confirmé au guichet.');
            $this->logStatusChange(
                $commandeId,
                $confirmePar,
                $ancienStatut,
                $nouveauStatut,
                'Confirmation du paiement.'
            );
            $this->notifyStudent(
                $etudiantId,
                'Le paiement de votre commande #' . $commandeId . ' a été confirmé.',
                '/commandes/' . $commandeId
            );

            return [
                'ok' => true,
                'message' => 'Paiement confirmé.',
                'user_id' => $etudiantId,
            ];
        });
    }

    public function prendreEnCharge(int $commandeId, int $acteurId, ?string $commentaire = null): array
    {
        return $this->transitionStatut($commandeId, $acteurId, 'en_cours', $commentaire);
    }

    public function terminer(int $commandeId, int $acteurId, ?string $commentaire = null): array
    {
        return $this->transitionStatut($commandeId, $acteurId, 'terminee', $commentaire);
    }

    public function refuser(int $commandeId, int $acteurId, ?string $commentaire = null): array
    {
        return $this->transitionStatut($commandeId, $acteurId, 'refusee', $commentaire);
    }

    public function annulerParStaff(int $commandeId, int $acteurId, ?string $commentaire = null): array
    {
        return $this->transitionStatut($commandeId, $acteurId, 'annulee', $commentaire);
    }

    public function transitionStatut(
        int $commandeId,
        int $acteurId,
        string $nouveauStatut,
        ?string $commentaire = null
    ): array {
        $commentaire = CommandeRules::normalizeCommentaire($commentaire);

        if (!in_array($nouveauStatut, self::STATUTS, true)) {
            return ['ok' => false, 'message' => 'Statut de commande invalide.'];
        }
        if ($nouveauStatut === 'refusee' && $commentaire === '') {
            return ['ok' => false, 'message' => 'Un motif est obligatoire pour refuser une commande.'];
        }
        if (strlen($commentaire) > CommandeRules::MAX_COMMENTAIRE) {
            return ['ok' => false, 'message' => 'Le commentaire ne doit pas dépasser 500 caractères.'];
        }

        return $this->transactional(function () use ($commandeId, $acteurId, $nouveauStatut, $commentaire): array {
            if ($this->repo->findActiveStaff($acteurId) === null) {
                return ['ok' => false, 'message' => 'Vous n’êtes pas autorisé à modifier cette commande.'];
            }

            $commande = $this->repo->findOrder($commandeId);
            if ($commande === null) {
                return ['ok' => false, 'message' => 'La commande est introuvable.'];
            }

            $ancienStatut = (string) $commande['statut'];
            if ($ancienStatut === $nouveauStatut) {
                return ['ok' => false, 'message' => 'La commande a déjà ce statut.'];
            }

            $ancienPaiement = (string) $commande['statut_paiement'];
            $erreur = CommandeRules::validateTransition($ancienStatut, $nouveauStatut, $ancienPaiement);
            if ($erreur !== null) {
                return ['ok' => false, 'message' => $erreur];
            }

            $statutPaiement = $ancienPaiement;
            if ($nouveauStatut === 'annulee') {
                $this->repo->releaseTickets($commandeId);
                if ($statutPaiement !== 'paye') {
                    $statutPaiement = 'annule';
                }
            }
            if ($nouveauStatut === 'refusee' && $statutPaiement !== 'paye') {
                $statutPaiement = 'annule';
            }

            $this->repo->setStatus($commandeId, $nouveauStatut, $statutPaiement);
            $details = CommandeRules::buildStatusDetails($ancienStatut, $nouveauStatut, $commentaire);
            $this->logStatusChange($commandeId, $acteurId, $ancienStatut, $nouveauStatut, $commentaire);
            $this->log($acteurId, CommandeRules::actionForStatus($nouveauStatut), $commandeId, $details);
            $this->notifyStudent(
                (int) $commande['etudiant_id'],
                CommandeRules::notificationForStatus($commandeId, $nouveauStatut, $statutPaiement),
                '/commandes/' . $commandeId
            );

            return ['ok' => true, 'message' => CommandeRules::messageForStatus($nouveauStatut, $ancienPaiement)];
        });
    }

    public function softDelete(int $commandeId, int $acteurId): array
    {
        return $this->transactional(function () use ($commandeId, $acteurId): array {
            if ($this->repo->findActiveStaff($acteurId) === null) {
                return ['ok' => false, 'message' => 'Vous n’êtes pas autorisé à supprimer cette commande.'];
            }

            $commande = $this->repo->findOrder($commandeId);
            if ($commande === null) {
                return ['ok' => false, 'message' => 'La commande est introuvable.'];
            }
            if (!in_array((string) $commande['statut'], ['terminee', 'annulee', 'refusee'], true)) {
                return [
                    'ok' => false,
                    'message' => 'Seules les commandes terminées, annulées ou refusées peuvent être mises dans la corbeille.',
                ];
            }

            $this->repo->markDeleted($commandeId);
            $this->log($acteurId, 'commande_suppression', $commandeId, 'Commande mise en corbeille.');

            return ['ok' => true, 'message' => 'Commande supprimée.'];
        });
    }

    public function restore(int $commandeId, int $acteurId): array
    {
        return $this->transactional(function () use ($commandeId, $acteurId): array {
            if ($this->repo->findActiveStaff($acteurId) === null) {
                return ['ok' => false, 'message' => 'Vous n’êtes pas autorisé à restaurer cette commande.'];
            }
            if (!$this->repo->restore($commandeId)) {
                return ['ok' => false, 'message' => 'La commande est introuvable ou déjà active.'];
            }

            $this->log($acteurId, 'commande_restauration', $commandeId, 'Commande restaurée.');

            return ['ok' => true, 'message' => 'Commande restaurée.'];
        });
    }

    public static function allowedTransitions(string $statut, string $statutPaiement): array
    {
        return CommandeRules::allowedTransitions($statut, $statutPaiement);
    }

    public function validateLignes(mixed $lignes): array
    {
        return CommandeRules::validateLignes($lignes);
    }

    public function totalFromLines(array $lines): int
    {
        return CommandeRules::totalFromLines($lines);
    }

    /**
     * Exécute une opération dans une transaction : commit si ok, rollback sinon.
     */
    private function transactional(callable $operation): array
    {
        $this->repo->begin();

        try {
            $result = $operation();
            if (($result['ok'] ?? false) === true) {
                $this->repo->commit();
            } else {
                $this->repo->rollback();
            }

            return $result;
        } catch (Throwable $exception) {
            $this->repo->rollback();
            throw $exception;
        }
    }

    /**
     * Vérifie le panier envoyé par le navigateur contre le catalogue calculé côté serveur.
     */
    private function prepareQuoteLines(int $userId, array $quoteLines): array
    {
        $available = [];
        foreach ($this->repo->availableProducts($userId) as $product) {
            $available[(int) $product['id']] = $product;
        }

        $lines = [];
        $seen = [];
        foreach ($quoteLines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $quantity = (int) ($line['quantity'] ?? 0);
            $quotedPrice = (int) ($line['price'] ?? -1);
            $product = $available[$productId] ?? null;

            if ($product === null || (int) $product['prix'] !== $quotedPrice || isset($seen[$productId])) {
                return ['lines' => [], 'reason' => 'catalogue_changed'];
            }
            if ($quantity < 1
                || $quantity > CommandeRules::MAX_QUANTITE
                || ($product['type'] === 'billet' && $quantity !== 1)
            ) {
                return ['lines' => [], 'reason' => 'invalid_quantity'];
            }

            $seen[$productId] = true;
            $lines[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'price' => (int) $product['prix'],
            ];
        }

        return ['lines' => $lines, 'reason' => null];
    }

    /**
     * Vérifie les lignes d'une commande encore en attente avant réécriture.
     */
    private function preparePendingLines(int $commandeId, int $etudiantId, array $lignes): array
    {
        $prepared = [];
        foreach ($lignes as $line) {
            $product = $this->repo->findPurchasableProductForUpdate((int) $line['produit_id']);
            $quantity = (int) $line['quantite'];

            if ($product === null || $quantity > CommandeRules::MAX_QUANTITE) {
                return ['lines' => [], 'error' => 'Un des articles sélectionnés n’est plus disponible ou sa quantité est invalide.'];
            }
            if (($product['type'] ?? '') === 'billet') {
                if ($quantity !== 1) {
                    return ['lines' => [], 'error' => 'Un billet ne peut être commandé qu’en quantité 1.'];
                }

                $conflict = $this->repo->ticketConflict(
                    $etudiantId,
                    (int) $product['evenement_id'],
                    $commandeId
                );
                if ($conflict !== null) {
                    return ['lines' => [], 'error' => $conflict];
                }
            }

            $prepared[] = [
                'produit_id' => (int) $product['id'],
                'quantite' => $quantity,
                'prix_unitaire' => (int) $product['prix'],
            ];
        }

        return ['lines' => $prepared, 'error' => null];
    }

    private function logStatusChange(
        int $commandeId,
        int $auteurId,
        string $ancienStatut,
        string $nouveauStatut,
        ?string $commentaire
    ): void {
        if ($ancienStatut === $nouveauStatut) {
            return;
        }

        $this->log(
            $auteurId,
            'commande_changement_statut',
            $commandeId,
            CommandeRules::buildStatusDetails($ancienStatut, $nouveauStatut, $commentaire)
        );
    }

    private function log(int $auteurId, string $action, int $commandeId, ?string $details = null): void
    {
        $this->repo->log($auteurId, $action, $commandeId, $details);
    }

    private function notifyStudent(int $etudiantId, string $message, ?string $lien = null): void
    {
        $this->repo->notifyStudent($etudiantId, $message, $lien);
    }
}
