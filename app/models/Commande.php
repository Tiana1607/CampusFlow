<?php

declare(strict_types=1);

namespace app\models;

use PDO;
use Throwable;

class Commande
{
    public const STATUTS = ['en_attente', 'en_cours', 'terminee', 'annulee', 'refusee'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    public function availableProducts(int $userId): array
    {
        $statement = $this->db->prepare(
            "SELECT p.id, p.nom, p.description, p.type, p.prix,
                    c.nom AS categorie,
                    e.id AS evenement_id, e.titre AS evenement_titre,
                    e.date_debut, e.date_fin, e.lieu, e.capacite,
                    (SELECT COUNT(*) FROM inscriptions i WHERE i.evenement_id = e.id) AS inscrits
             FROM produits p
             INNER JOIN categories_services c ON c.id = p.categorie_id
             LEFT JOIN evenements e ON e.id = p.evenement_id
             WHERE p.statut = 'actif'
               AND p.deleted_at IS NULL
               AND c.statut = 'actif'
               AND c.deleted_at IS NULL
               AND (
                    p.type = 'service'
                    OR (
                        e.statut = 'publie'
                        AND e.deleted_at IS NULL
                        AND e.date_fin >= datetime('now')
                        AND NOT EXISTS (
                            SELECT 1 FROM inscriptions i2
                            WHERE i2.evenement_id = e.id AND i2.user_id = :uid1
                        )
                        AND NOT EXISTS (
                            SELECT 1 FROM commandes co
                            INNER JOIN lignes_commande lc ON lc.commande_id = co.id
                            WHERE co.etudiant_id = :uid2
                              AND co.deleted_at IS NULL
                              AND co.statut NOT IN ('annulee', 'refusee')
                              AND lc.produit_id = p.id
                        )
                        AND (SELECT COUNT(*) FROM inscriptions i3 WHERE i3.evenement_id = e.id) < e.capacite
                    )
               )
             ORDER BY p.type ASC, c.nom ASC, p.nom ASC"
        );
        $statement->execute([':uid1' => $userId, ':uid2' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function paginateForStudent(int $userId, int $page, int $perPage): array
    {
        return $this->paginate(
            'WHERE c.etudiant_id = :user_id AND c.deleted_at IS NULL',
            [':user_id' => $userId],
            $page,
            $perPage,
            'c.created_at DESC, c.id DESC'
        );
    }

    public function paginateAll(array $filters, int $perPage): array
    {
        $mode = (string) ($filters['mode'] ?? '');
        $conditions = [$mode === 'corbeille'
            ? 'c.deleted_at IS NOT NULL'
            : ($mode === 'toutes' ? '1 = 1' : 'c.deleted_at IS NULL')];
        $params = [];

        if (($filters['statut'] ?? '') !== '') {
            $conditions[] = 'c.statut = :statut';
            $params[':statut'] = (string) $filters['statut'];
        }

        if (($filters['paiement'] ?? '') !== '') {
            $conditions[] = 'c.statut_paiement = :paiement';
            $params[':paiement'] = (string) $filters['paiement'];
            if (($filters['paiement'] ?? '') !== 'annule') {
                $conditions[] = "c.statut NOT IN ('annulee', 'refusee')";
            }
        }

        $dateField = ($filters['paiement'] ?? '') === 'paye' ? 'date(c.paye_at)' : 'date(c.created_at)';
        foreach (['date_debut' => '>=', 'date_fin' => '<='] as $filter => $operator) {
            if (($filters[$filter] ?? '') !== '') {
                $conditions[] = $dateField . ' ' . $operator . ' :' . $filter;
                $params[':' . $filter] = (string) $filters[$filter];
            }
        }

        if (($filters['type'] ?? '') !== '') {
            $conditions[] = 'EXISTS (
                SELECT 1 FROM lignes_commande lf
                INNER JOIN produits pf ON pf.id = lf.produit_id
                WHERE lf.commande_id = c.id AND pf.type = :type
            )';
            $params[':type'] = (string) $filters['type'];
        }

        $search = trim((string) ($filters['q'] ?? ''));
        if ($search !== '') {
            $conditions[] = "(
                CAST(c.id AS TEXT) LIKE :q_id
                OR u.nom LIKE :q_nom
                OR u.prenom LIKE :q_prenom
                OR u.email LIKE :q_email
                OR EXISTS (
                    SELECT 1 FROM lignes_commande ls
                    INNER JOIN produits ps ON ps.id = ls.produit_id
                    WHERE ls.commande_id = c.id AND ps.nom LIKE :q_produit
                )
            )";
            $like = '%' . $search . '%';
            $params[':q_id'] = $like;
            $params[':q_nom'] = $like;
            $params[':q_prenom'] = $like;
            $params[':q_email'] = $like;
            $params[':q_produit'] = $like;
        }

        $sorts = [
            'date' => 'c.created_at',
            'total' => 'total',
            'etudiant' => 'u.nom',
            'statut' => 'c.statut',
        ];
        $sort = $sorts[(string) ($filters['tri'] ?? 'date')] ?? $sorts['date'];
        $direction = ($filters['ordre'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';
        $orderBy = $sort . ' ' . $direction . ', c.id DESC';

        return $this->paginate(
            'WHERE ' . implode(' AND ', $conditions),
            $params,
            $page = (int) ($filters['page'] ?? 1),
            $perPage,
            $orderBy
        );
    }

    public function findForStudent(int $id, int $userId): ?array
    {
        return $this->find($id, $userId);
    }

    public function findForManager(int $id): ?array
    {
        return $this->find($id, null);
    }

    public function createFromQuote(int $userId, array $quoteLines): array
    {
        if ($quoteLines === []) {
            return ['ok' => false, 'reason' => 'empty'];
        }

        $this->begin();

        try {
            $student = $this->findActiveStudent($userId);
            if ($student === null) {
                $this->rollback();
                return ['ok' => false, 'reason' => 'not_student'];
            }

            $available = [];
            foreach ($this->availableProducts($userId) as $product) {
                $available[(int) $product['id']] = $product;
            }

            $lines = [];
            foreach ($quoteLines as $quoteLine) {
                $productId = (int) ($quoteLine['product_id'] ?? 0);
                $quantity = (int) ($quoteLine['quantity'] ?? 0);
                $quotedPrice = (int) ($quoteLine['price'] ?? -1);
                $product = $available[$productId] ?? null;

                if ($product === null || (int) $product['prix'] !== $quotedPrice) {
                    $this->rollback();
                    return ['ok' => false, 'reason' => 'catalogue_changed'];
                }

                if ($quantity < 1 || $quantity > 99 || ($product['type'] === 'billet' && $quantity !== 1)) {
                    $this->rollback();
                    return ['ok' => false, 'reason' => 'invalid_quantity'];
                }

                $lines[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'price' => (int) $product['prix'],
                ];
            }

            $statement = $this->db->prepare(
                "INSERT INTO commandes (etudiant_id, statut, statut_paiement, mode_paiement)
                 VALUES (?, 'en_attente', 'a_payer', 'guichet_especes')"
            );
            $statement->execute([$userId]);
            $orderId = (int) $this->db->lastInsertId();

            $lineStatement = $this->db->prepare(
                'INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
                 VALUES (?, ?, ?, ?)'
            );

            foreach ($lines as $line) {
                $lineStatement->execute([$orderId, $line['product_id'], $line['quantity'], $line['price']]);
            }

            $this->log($userId, 'commande_creation', $commandeId, 'Commande créée (' . count($lines) . ' ligne(s)).');

            $this->db->commit();

            return ['ok' => true, 'id' => $orderId];
        } catch (Throwable $exception) {
            $this->rollback();
            throw $exception;
        }
    }

    public function updatePendingByStudent(int $commandeId, int $etudiantId, array $lignes): array
    {
        $validation = $this->validateLignes($lignes);
        if ($validation['errors'] !== []) {
            return ['ok' => false, 'errors' => $validation['errors']];
        }

        $this->begin();

        try {
            $commande = $this->findOwnedPendingForUpdate($commandeId, $etudiantId);
            if ($commande === null) {
                $this->rollback();

                return ['ok' => false, 'errors' => ['global' => 'La commande est introuvable ou ne peut plus être modifiée.']];
            }

            $preparedLines = [];
            foreach ($validation['lignes'] as $line) {
                $product = $this->findPurchasableProductForUpdate((int) $line['produit_id']);
                $quantity = (int) $line['quantite'];
                if ($product === null || $quantity > 99) {
                    $this->rollback();

                    return ['ok' => false, 'errors' => ['global' => 'Un des articles sélectionnés n’est plus disponible ou sa quantité est invalide.']];
                }

                if (($product['type'] ?? '') === 'billet') {
                    if ($quantity !== 1) {
                        $this->rollback();

                        return ['ok' => false, 'errors' => ['global' => 'Un billet ne peut être commandé qu’en quantité 1.']];
                    }

                    $conflict = $this->ticketConflict(
                        $etudiantId,
                        (int) $product['evenement_id'],
                        $commandeId
                    );
                    if ($conflict !== null) {
                        $this->rollback();

                        return ['ok' => false, 'errors' => ['global' => $conflict]];
                    }
                }

                $preparedLines[] = [
                    'produit_id' => (int) $product['id'],
                    'quantite' => $quantity,
                    'prix_unitaire' => (int) $product['prix'],
                ];
            }

            $delete = $this->db->prepare('DELETE FROM lignes_commande WHERE commande_id = ?');
            $delete->execute([$commandeId]);
            $insert = $this->db->prepare(
                'INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($preparedLines as $line) {
                $insert->execute([$commandeId, $line['produit_id'], $line['quantite'], $line['prix_unitaire']]);
            }

            $update = $this->db->prepare(
                "UPDATE commandes SET updated_at = datetime('now') WHERE id = ? AND etudiant_id = ?"
            );
            $update->execute([$commandeId, $etudiantId]);
            $this->log($etudiantId, 'commande_modification', $commandeId, 'Lignes de commande modifiées.');
            $this->commit();

            return ['ok' => true, 'errors' => []];
        } catch (Throwable $exception) {
            $this->rollback();

            throw $exception;
        }
    }

    public function cancelByStudent(int $commandeId, int $etudiantId): array
    {
        $this->begin();
        try {
            $staff = $this->findActiveStaff($responsableId);
            if ($staff === null) {
                $this->rollback();
                return ['ok' => false, 'reason' => 'not_manager'];
            }

            $order = $this->findRawForUpdate($id);
            if ($order === null) {
                $this->rollback();
                return ['ok' => false, 'reason' => 'not_found'];
            }
            if (($order['statut_paiement'] ?? '') === 'paye') {
                $this->rollback();
                return ['ok' => false, 'reason' => 'already_processed'];
            }
            if (in_array(($order['statut'] ?? ''), ['annulee', 'refusee'], true)) {
                $this->rollback();
                return ['ok' => false, 'reason' => 'cancelled'];
            }

            if (in_array(($commande['statut'] ?? ''), ['annulee', 'refusee', 'terminee'], true)) {
                $this->rollback();

                return ['ok' => false, 'message' => "Cette commande ne peut plus être annulée."];
            }

            $this->releaseTickets($commandeId);

            $statement = $this->db->prepare(
                "UPDATE commandes
                 SET statut = 'annulee',
                     statut_paiement = CASE WHEN statut_paiement = 'paye' THEN statut_paiement ELSE 'annule' END,
                     updated_at = datetime('now')
                 WHERE id = ? AND etudiant_id = ?"
            );
            $statement->execute([$commandeId, $etudiantId]);

            $this->log($etudiantId, 'commande_annulee', $commandeId, 'Annulation par l\'étudiant.');
            $this->logStatusChange($commandeId, $etudiantId, (string) $commande['statut'], 'annulee', 'Annulation par l\'étudiant.');

            $this->commit();

            return ['ok' => true, 'message' => 'Commande annulée.'];
        } catch (Throwable $exception) {
            $this->rollback();

            throw $exception;
        }
    }

    public function confirmPayment(int $commandeId, int $confirmePar): array
    {
        $this->begin();

        try {
            $confirmeur = $this->findActiveStaff($confirmePar);

            if ($confirmeur === null) {
                $this->rollback();

                return ['ok' => false, 'reason' => 'not_found'];
            }

            $commande = $this->findForUpdate($commandeId);

            if ($commande === null) {
                $this->rollback();

                return ['ok' => false, 'reason' => 'not_found'];
            }

            if (($commande['statut_paiement'] ?? '') === 'paye') {
                $this->rollback();

                return ['ok' => false, 'reason' => 'already_processed'];
            }

            if (in_array(($commande['statut'] ?? ''), ['annulee', 'refusee'], true)) {
                $this->rollback();

                return ['ok' => false, 'reason' => 'already_processed'];
            }

            $lines = $this->linesForUpdate($commandeId);

            if (empty($lines)) {
                $this->rollback();

                return ['ok' => false, 'reason' => 'not_found'];
            }

            foreach ($lines as $line) {
                if (($line['produit_type'] ?? '') !== 'billet') {
                    continue;
                }
                $eventId = (int) $line['evenement_id'];
                $studentId = (int) $order['etudiant_id'];
                $event = $this->findEventForUpdate($eventId);
                if ($event === null || ($event['statut'] ?? '') !== 'publie' || !empty($event['deleted_at'])) {
                    $this->rollback();
                    return ['ok' => false, 'reason' => 'event_unavailable'];
                }

                $exists = $this->db->prepare('SELECT id FROM inscriptions WHERE evenement_id = ? AND user_id = ? LIMIT 1');
                $exists->execute([$eventId, $studentId]);
                if ($exists->fetchColumn() !== false) {
                    $this->rollback();

                    return ['ok' => false, 'reason' => 'already_registered'];
                }

                $count->execute([$eventId]);
                $inscrits = (int) $count->fetchColumn();
                if ($inscrits >= (int) $event['capacite']) {
                    $this->rollback();

                    return ['ok' => false, 'reason' => 'event_full'];
                }

                $code = $this->generateTicketCode();

                $insert = $this->db->prepare(
                    'INSERT INTO inscriptions (evenement_id, user_id, ligne_commande_id, code_billet)
                     VALUES (?, ?, ?, ?)'
                );
                $insert->execute([$eventId, $studentId, (int) $line['id'], $code]);
            }

            $update = $this->db->prepare(
                "UPDATE commandes
                 SET statut = CASE WHEN statut = 'en_attente' THEN 'en_cours' ELSE statut END,
                     statut_paiement = 'paye',
                     mode_paiement = 'guichet_especes',
                     paiement_confirme_par = ?,
                     paye_at = datetime('now'),
                     updated_at = datetime('now')
                 WHERE id = ?
                   AND statut_paiement = 'a_payer'
                   AND statut NOT IN ('annulee', 'refusee')
                   AND deleted_at IS NULL"
            );
            $update->execute([$confirmePar, $commandeId]);
            if ($update->rowCount() !== 1) {
                $this->rollback();

                return ['ok' => false, 'reason' => 'already_processed'];
            }

            $this->log($confirmePar, 'commande_paiement_confirme', $commandeId, 'Paiement confirmé au guichet.');
            $this->logStatusChange($commandeId, $confirmePar, $ancienStatut, 'en_cours', 'Confirmation du paiement.');

            $this->notifyStudent(
                (int) $commande['etudiant_id'],
                'Le paiement de votre commande #' . $commandeId . ' a été confirmé.',
                '/commandes/' . $commandeId
            );
            $this->commit();

            return ['ok' => true, 'message' => 'Paiement confirmé.', 'user_id' => (int) $commande['etudiant_id']];
        }
        catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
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

    public function transitionStatut(int $commandeId, int $acteurId, string $nouveauStatut, ?string $commentaire = null): array
    {
        if (!in_array($nouveauStatut, self::STATUTS, true)) {
            return ['ok' => false, 'message' => 'Statut de commande invalide.'];
        }
        $commentaire = trim((string) $commentaire);
        if ($nouveauStatut === 'refusee' && $commentaire === '') {
            return ['ok' => false, 'message' => 'Un motif est obligatoire pour refuser une commande.'];
        }
        if (strlen($commentaire) > 500) {
            return ['ok' => false, 'message' => 'Le commentaire ne doit pas dépasser 500 caractères.'];
        }

        $this->begin();

        try {
            $staff = $this->findActiveStaff($acteurId);

            if ($staff === null) {
                $this->rollback();

                return ['ok' => false, 'message' => "Vous n'êtes pas autorisé à modifier cette commande."];
            }

            $commande = $this->findForUpdate($commandeId);

            if ($commande === null) {
                $this->rollback();

                return ['ok' => false, 'message' => 'La commande est introuvable.'];
            }

            $ancienStatut = (string) $commande['statut'];

            if ($ancienStatut === $nouveauStatut) {
                $this->rollback();

                return ['ok' => false, 'message' => 'La commande a déjà ce statut.'];
            }

            $erreurTransition = $this->validateTransition($ancienStatut, $nouveauStatut, (string) $commande['statut_paiement']);

            if ($erreurTransition !== null) {
                $this->rollback();

                return ['ok' => false, 'message' => $erreurTransition];
            }

            $statutPaiement = (string) $commande['statut_paiement'];

            if ($nouveauStatut === 'annulee') {
                $this->releaseTickets($commandeId);

                if ($statutPaiement !== 'paye') {
                    $statutPaiement = 'annule';
                }
            }

            if ($nouveauStatut === 'refusee' && $statutPaiement !== 'paye') {
                $statutPaiement = 'annule';
            }

            $statement = $this->db->prepare(
                "UPDATE commandes
                 SET statut = ?, statut_paiement = ?, updated_at = datetime('now')
                 WHERE id = ?"
            );
            $statement->execute([$nouveauStatut, $statutPaiement, $commandeId]);

            $details = $this->buildStatusDetails($ancienStatut, $nouveauStatut, $commentaire);

            $this->logStatusChange($commandeId, $acteurId, $ancienStatut, $nouveauStatut, $commentaire);
            $this->log($acteurId, $this->actionForStatus($nouveauStatut), $commandeId, $details);

            $message = $this->notificationForStatus($commandeId, $nouveauStatut, $statutPaiement);
            $this->notifyStudent((int) $commande['etudiant_id'], $message, '/commandes/' . $commandeId);
            $this->commit();

            return ['ok' => true, 'message' => $this->messageForStatus($nouveauStatut, (string) $commande['statut_paiement'])];
        } catch (Throwable $exception) {
            $this->rollback();
            throw $exception;
        }
    }

    public function softDelete(int $commandeId, int $acteurId): array
    {
        $this->begin();

        try {
            $staff = $this->findActiveStaff($acteurId);

            if ($staff === null) {
                $this->rollback();

                return ['ok' => false, 'message' => "Vous n'êtes pas autorisé à supprimer cette commande."];
            }

            $commande = $this->findForUpdate($commandeId);

            if ($commande === null) {
                $this->rollback();

                return ['ok' => false, 'message' => 'La commande est introuvable.'];
            }

            if (!in_array((string) $commande['statut'], ['terminee', 'annulee', 'refusee'], true)) {
                $this->rollback();

                return ['ok' => false, 'message' => 'Seules les commandes terminées, annulées ou refusées peuvent être mises dans la corbeille.'];
            }

            $statement = $this->db->prepare(
                "UPDATE commandes
                 SET deleted_at = datetime('now'), updated_at = datetime('now')
                 WHERE id = ? AND deleted_at IS NULL"
            );
            $statement->execute([$commandeId]);

            $this->log($acteurId, 'commande_suppression', $commandeId, 'Commande mise en corbeille.');

            $this->commit();

            return ['ok' => true, 'message' => 'Commande supprimée.'];
        } catch (Throwable $exception) {
            $this->rollback();

            throw $exception;
        }
    }

    public function restore(int $commandeId, int $acteurId): array
    {
        $this->begin();

        try {
            $staff = $this->findActiveStaff($acteurId);

            if ($staff === null) {
                $this->rollback();

                return ['ok' => false, 'message' => "Vous n'êtes pas autorisé à restaurer cette commande."];
            }

            $statement = $this->db->prepare(
                "UPDATE commandes
                 SET deleted_at = NULL, updated_at = datetime('now')
                 WHERE id = ? AND deleted_at IS NOT NULL"
            );
            $statement->execute([$commandeId]);

            if ($statement->rowCount() < 1) {
                $this->rollback();

                return ['ok' => false, 'message' => 'La commande est introuvable ou déjà active.'];
            }

            $this->log($acteurId, 'commande_restauration', $commandeId, 'Commande restaurée.');

            $this->commit();

            return ['ok' => true, 'message' => 'Commande restaurée.'];
        } catch (Throwable $exception) {
            $this->rollback();

            throw $exception;
        }
    }

    public static function allowedTransitions(string $statut, string $statutPaiement): array
    {
        if ($statut === 'en_attente') {
            $transitions = ['en_cours', 'refusee', 'annulee'];

            return $transitions;
        }

        if ($statut === 'en_cours') {
            return ['terminee', 'refusee', 'annulee'];
        }

        return [];
    }

    private function validateTransition(string $ancienStatut, string $nouveauStatut, string $statutPaiement): ?string
    {
        $allowed = self::allowedTransitions($ancienStatut, $statutPaiement);

        if (!in_array($nouveauStatut, $allowed, true)) {
            return "Transition de statut invalide.";
        }

        if ($nouveauStatut === 'terminee' && $statutPaiement !== 'paye') {
            return "Une commande ne peut être terminée que si le paiement est confirmé.";
        }

        if ($nouveauStatut === 'en_cours' && $statutPaiement !== 'paye') {
            return 'Le paiement doit être confirmé avant la prise en charge.';
        }

        if ($nouveauStatut === 'refusee' && $statutPaiement === 'paye') {
            return "Une commande déjà payée ne peut pas être refusée. Annulez-la et traitez le remboursement manuellement.";
        }

        return null;
    }

    private function buildStatusDetails(string $ancienStatut, string $nouveauStatut, ?string $commentaire): string
    {
        $details = $ancienStatut . ' -> ' . $nouveauStatut;
        $commentaire = trim((string) $commentaire);

        if ($commentaire !== '') {
            $details .= ' | ' . $commentaire;
        }

        return $details;
    }

    private function actionForStatus(string $statut): string
    {
        $actions = [
            'en_cours' => 'commande_prise_en_charge',
            'terminee' => 'commande_terminee',
            'refusee' => 'commande_refusee',
            'annulee' => 'commande_annulee',
        ];

        return $actions[$statut] ?? 'commande_changement_statut';
    }

    private function notificationForStatus(int $commandeId, string $statut, string $statutPaiement): string
    {
        if ($statut === 'en_cours') {
            return 'Votre commande #' . $commandeId . ' est en cours de traitement.';
        }

        if ($statut === 'terminee') {
            return 'Votre commande #' . $commandeId . ' est terminée.';
        }

        if ($statut === 'refusee') {
            return 'Votre commande #' . $commandeId . ' a été refusée.';
        }

        if ($statut === 'annulee' && $statutPaiement === 'paye') {
            return 'Votre commande #' . $commandeId . ' a été annulée. Le remboursement éventuel est traité manuellement au guichet.';
        }

        return 'Votre commande #' . $commandeId . ' a été annulée.';
    }

    private function messageForStatus(string $nouveauStatut, string $ancienStatutPaiement): string
    {
        if ($nouveauStatut === 'en_cours') {
            return 'Commande prise en charge.';
        }

        if ($nouveauStatut === 'terminee') {
            return 'Commande terminée.';
        }

        if ($nouveauStatut === 'refusee') {
            return 'Commande refusée.';
        }

        if ($nouveauStatut === 'annulee' && $ancienStatutPaiement === 'paye') {
            return 'Commande annulée. Le paiement était déjà confirmé : tout remboursement doit être traité manuellement.';
        }

        return 'Commande annulée.';
    }

    private function logStatusChange(int $commandeId, int $auteurId, string $ancienStatut, string $nouveauStatut, ?string $commentaire): void
    {
        if ($ancienStatut === $nouveauStatut) {
            return;
        }

        $details = $this->buildStatusDetails($ancienStatut, $nouveauStatut, $commentaire);
        $this->log($auteurId, 'commande_changement_statut', $commandeId, $details);
    }

    private function log(int $auteurId, string $action, int $commandeId, ?string $details = null): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO journaux (user_id, action, objet_type, objet_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$auteurId, $action, 'commande', $commandeId, $details]);
    }

    private function notifyStudent(int $etudiantId, string $message, ?string $lien = null): void
    {
        $statement = $this->db->prepare(
            "INSERT INTO notifications (user_id, message, lien)
             SELECT id, ?, ?
             FROM users
             WHERE id = ?
               AND deleted_at IS NULL
               AND actif = 1
               AND notifications_actives = 1"
        );
        $statement->execute([$message, $lien, $etudiantId]);
    }

    private function begin(): void
    {
        if (!$this->db->inTransaction()) {
            $this->db->exec('BEGIN IMMEDIATE');
        }
    }

    private function commit(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->commit();
        }
    }

    private function rollback(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
    }

    private function findActiveStaff(int $userId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, role
             FROM users
             WHERE id = ?
               AND role IN ('responsable', 'admin')
               AND actif = 1
               AND statut = 'approuve'
               AND deleted_at IS NULL
             LIMIT 1"
        );
        $statement->execute([$userId]);
        $staff = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($staff) ? $staff : null;
    }

    private function findForUpdate(int $commandeId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM commandes WHERE id = ? AND deleted_at IS NULL LIMIT 1'
        );
        $statement->execute([$commandeId]);
        $commande = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($commande) ? $commande : null;
    }

    private function findOwnedForUpdate(int $commandeId, int $etudiantId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT * FROM commandes
             WHERE id = ? AND etudiant_id = ? AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute([$commandeId, $etudiantId]);
        $commande = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($commande) ? $commande : null;
    }

    private function findOwnedPendingForUpdate(int $commandeId, int $etudiantId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT * FROM commandes
             WHERE id = ? AND etudiant_id = ?
               AND statut = 'en_attente'
               AND statut_paiement = 'a_payer'
               AND deleted_at IS NULL
             LIMIT 1"
        );
        $statement->execute([$commandeId, $etudiantId]);
        $commande = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($commande) ? $commande : null;
    }

    private function linesForUpdate(int $commandeId): array
    {
        $statement = $this->db->prepare(
            'SELECT lc.id, lc.produit_id, lc.quantite, lc.prix_unitaire,
                    p.type AS produit_type, p.evenement_id
             FROM lignes_commande lc
             INNER JOIN produits p ON p.id = lc.produit_id
             WHERE lc.commande_id = ?
             ORDER BY lc.id'
        );
        $statement->execute([$commandeId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function findEventForUpdate(int $eventId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, statut, capacite, deleted_at
             FROM evenements
             WHERE id = ? AND date_fin >= datetime('now')
             LIMIT 1"
        );
        $statement->execute([$eventId]);
        $event = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($event) ? $event : null;
    }

    private function findPurchasableProductForUpdate(int $productId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT p.id, p.type, p.evenement_id, p.prix
             FROM produits p
             INNER JOIN categories_services c ON c.id = p.categorie_id
             LEFT JOIN evenements e ON e.id = p.evenement_id
             WHERE p.id = ?
               AND p.statut = 'actif' AND p.deleted_at IS NULL
               AND c.statut = 'actif' AND c.deleted_at IS NULL
               AND (
                    p.type = 'service'
                    OR (
                        e.statut = 'publie' AND e.deleted_at IS NULL
                        AND e.date_fin >= datetime('now')
                        AND e.capacite > (
                            SELECT COUNT(*) FROM inscriptions i WHERE i.evenement_id = e.id
                        )
                    )
               )
             LIMIT 1"
        );
        $statement->execute([$productId]);
        $product = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($product) ? $product : null;
    }

    private function ticketConflict(int $etudiantId, int $eventId, int $commandeId): ?string
    {
        $statement = $this->db->prepare(
            'SELECT 1
             FROM inscriptions i
             LEFT JOIN lignes_commande lc ON lc.id = i.ligne_commande_id
             WHERE i.user_id = ? AND i.evenement_id = ?
               AND (lc.commande_id IS NULL OR lc.commande_id <> ?)
             LIMIT 1'
        );
        $statement->execute([$etudiantId, $eventId, $commandeId]);
        if ($statement->fetchColumn() !== false) {
            return 'Vous êtes déjà inscrit à cet événement.';
        }

        return null;
    }

    private function releaseTickets(int $commandeId): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM inscriptions
             WHERE ligne_commande_id IN (
                 SELECT id FROM lignes_commande WHERE commande_id = ?
             )'
        );
        $statement->execute([$commandeId]);
    }

    private function generateTicketCode(): string
    {
        do {
            $code = 'CF-' . strtoupper(bin2hex(random_bytes(6)));
            $statement = $this->db->prepare('SELECT 1 FROM inscriptions WHERE code_billet = ? LIMIT 1');
            $statement->execute([$code]);
        } while ($statement->fetchColumn() !== false);

        return $code;
    }

    public function validateLignes(mixed $lignes): array
    {
        $errors = [];

        if (!is_array($lignes) || empty($lignes)) {
            return ['errors' => ['lignes' => 'La commande doit contenir au moins un article.'], 'lignes' => []];
        }

        $normalized = [];
        $seenProducts = [];

        foreach (array_values($lignes) as $index => $line) {
            if (!is_array($line)) {
                $errors['lignes'] = 'Le format des lignes est invalide.';

                continue;
            }

            $produitId = (int) ($line['produit_id'] ?? 0);
            $quantiteRaw = $line['quantite'] ?? 1;

            if ($produitId <= 0) {
                $errors['lignes_' . $index] = 'Le produit sélectionné est invalide.';

                continue;
            }

            if (isset($seenProducts[$produitId])) {
                $errors['lignes'] = 'Un même article ne peut pas apparaître deux fois dans la commande.';

                continue;
            }

            if (is_string($quantiteRaw)) {
                $quantiteRaw = trim($quantiteRaw);
            }

            if ($quantiteRaw === '' || !is_numeric($quantiteRaw) || (int) $quantiteRaw != $quantiteRaw) {
                $errors['lignes_' . $index] = 'La quantité doit être un nombre entier positif.';

                continue;
            }

            $quantite = (int) $quantiteRaw;

            if ($quantite <= 0) {
                $errors['lignes_' . $index] = 'La quantité doit être strictement positive.';

                continue;
            }

            $seenProducts[$produitId] = true;
            $normalized[] = [
                'produit_id' => $produitId,
                'quantite' => $quantite,
            ];
        }

        if (empty($normalized) && empty($errors)) {
            $errors['lignes'] = 'La commande doit contenir au moins un article.';
        }

        return ['errors' => $errors, 'lignes' => $normalized];
    }

    public function totalFromLines(array $lines): int
    {
        $total = 0;

        foreach ($lines as $line) {
            $total += ((int) ($line['quantite'] ?? 0)) * ((int) ($line['prix_unitaire'] ?? 0));
        }

        return $total;
    }

    private function paginate(
        string $where,
        array $params,
        int $requestedPage,
        int $perPage,
        string $orderBy
    ): array
    {
        $fromSql = 'FROM commandes c INNER JOIN users u ON u.id = c.etudiant_id ';
        $count = $this->db->prepare('SELECT COUNT(*) ' . $fromSql . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / max(1, $perPage)));
        $page = min(max(1, $requestedPage), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT c.id, c.etudiant_id, c.statut, c.statut_paiement, c.mode_paiement,
                    c.paiement_confirme_par, c.paye_at, c.created_at, c.deleted_at,
                    u.nom, u.prenom, u.email,
                    COALESCE((SELECT SUM(lc.quantite * lc.prix_unitaire)
                              FROM lignes_commande lc WHERE lc.commande_id = c.id), 0) AS total,
                    (SELECT COUNT(*) FROM lignes_commande lc WHERE lc.commande_id = c.id) AS lignes
             FROM commandes c
             INNER JOIN users u ON u.id = c.etudiant_id
             ' . $where . '
             ORDER BY ' . $orderBy . '
             LIMIT ? OFFSET ?'
        );

        $position = 1;
        foreach ($params as $param) {
            $statement->bindValue($position++, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue($position++, $perPage, PDO::PARAM_INT);
        $statement->bindValue($position, $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    private function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT c.id, c.etudiant_id, c.statut, c.statut_paiement, c.mode_paiement,
                    c.paiement_confirme_par, c.paye_at, c.created_at, c.updated_at, c.deleted_at,
                    u.nom AS etudiant_nom, u.prenom AS etudiant_prenom, u.email AS etudiant_email,
                    u.groupe AS etudiant_groupe,
                    cp.nom AS confirme_par_nom, cp.prenom AS confirme_par_prenom
             FROM commandes c
             INNER JOIN users u ON u.id = c.etudiant_id
             LEFT JOIN users cp ON cp.id = c.paiement_confirme_par
             WHERE c.id = ? AND c.deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute([$id]);
        $order = $statement->fetch(PDO::FETCH_ASSOC);
        if ($order === false) {
            return null;
        }

        $lines = $this->db->prepare(
            'SELECT lc.id, lc.produit_id, lc.quantite, lc.prix_unitaire,
                    (lc.quantite * lc.prix_unitaire) AS sous_total,
                    p.nom, p.description, p.type,
                    e.id AS evenement_id, e.titre AS evenement_titre,
                    e.date_debut, e.date_fin, e.lieu,
                    i.code_billet
             FROM lignes_commande lc
             INNER JOIN produits p ON p.id = lc.produit_id
             LEFT JOIN evenements e ON e.id = p.evenement_id
             LEFT JOIN inscriptions i ON i.ligne_commande_id = lc.id
             WHERE lc.commande_id = ?
             ORDER BY lc.id ASC'
        );
        $lines->execute([$id]);
        $order['lignes'] = $lines->fetchAll(PDO::FETCH_ASSOC);
        $order['total'] = 0;
        foreach ($order['lignes'] as $line) {
            $order['total'] += (int) $line['sous_total'];
        }

        return $order;
    }

}
