<?php

declare(strict_types=1);

namespace app\models;

use PDO;
use Throwable;

class Commande
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function availableProducts(int $userId): array
    {
        $statement = $this->db->prepare(
            "SELECT p.id, p.nom, p.description, p.type, p.prix,
                    c.nom AS categorie,
                    e.id AS evenement_id, e.titre AS evenement_titre,
                    e.date_debut, e.date_fin, e.lieu, e.capacite,
                    e.date_fin >= datetime('now') AS evenement_a_venir,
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
                        AND e.capacite > (SELECT COUNT(*) FROM inscriptions i WHERE i.evenement_id = e.id)
                        AND NOT EXISTS (
                            SELECT 1 FROM inscriptions i
                            WHERE i.evenement_id = e.id AND i.user_id = :user_id
                        )
                    )
               )
             ORDER BY c.nom ASC, p.nom ASC"
        );
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->execute();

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
        $conditions = ['c.deleted_at IS NULL'];
        $params = [];

        if (($filters['statut'] ?? '') !== '') {
            $conditions[] = 'c.statut = :statut';
            $params[':statut'] = (string) $filters['statut'];
        }

        if (($filters['paiement'] ?? '') !== '') {
            $conditions[] = 'c.statut_paiement = :paiement';
            $params[':paiement'] = (string) $filters['paiement'];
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
            $orderBy,
            true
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

        $this->db->beginTransaction();

        try {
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
                    $this->db->rollBack();
                    return ['ok' => false, 'reason' => 'catalogue_changed'];
                }

                if ($quantity < 1 || $quantity > 99
                    || ($product['type'] === 'billet' && $quantity !== 1)
                ) {
                    $this->db->rollBack();
                    return ['ok' => false, 'reason' => 'invalid_quantity'];
                }

                $lines[] = [
                    'product_id' => $productId,
                    'quantity' => $quantity,
                    'price' => (int) $product['prix'],
                ];
            }

            $insert = $this->db->prepare(
                "INSERT INTO commandes
                    (etudiant_id, statut, statut_paiement, mode_paiement)
                 VALUES (?, 'en_attente', 'a_payer', 'guichet_especes')"
            );
            $insert->execute([$userId]);
            $commandeId = (int) $this->db->lastInsertId();

            $insertLine = $this->db->prepare(
                'INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
                 VALUES (?, ?, ?, ?)'
            );
            foreach ($lines as $line) {
                $insertLine->execute([
                    $commandeId,
                    $line['product_id'],
                    $line['quantity'],
                    $line['price'],
                ]);
            }

            $this->log($userId, 'creation_commande', $commandeId, 'Commande créée, paiement en espèces au guichet à régler.');
            $this->db->commit();

            return ['ok' => true, 'id' => $commandeId];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function confirmPayment(int $id, int $responsableId): array
    {
        $this->db->beginTransaction();

        try {
            $update = $this->db->prepare(
                "UPDATE commandes
                 SET statut_paiement = 'paye',
                     statut = 'en_cours',
                     paiement_confirme_par = ?,
                     paye_at = datetime('now'),
                     updated_at = datetime('now')
                 WHERE id = ?
                   AND statut_paiement = 'a_payer'
                   AND deleted_at IS NULL"
            );
            $update->execute([$responsableId, $id]);

            if ($update->rowCount() !== 1) {
                $exists = $this->db->prepare(
                    'SELECT statut_paiement FROM commandes WHERE id = ? AND deleted_at IS NULL'
                );
                $exists->execute([$id]);
                $paymentStatus = $exists->fetchColumn();
                $this->db->rollBack();

                return [
                    'ok' => false,
                    'reason' => $paymentStatus === false ? 'not_found' : 'already_processed',
                ];
            }

            $order = $this->db->prepare('SELECT etudiant_id FROM commandes WHERE id = ?');
            $order->execute([$id]);
            $userId = (int) $order->fetchColumn();

            $lines = $this->db->prepare(
                "SELECT lc.id AS ligne_id, lc.quantite, p.type, p.nom,
                        e.id AS evenement_id, e.titre AS evenement_titre,
                        e.capacite, e.statut AS evenement_statut, e.deleted_at AS evenement_deleted_at,
                        e.date_fin >= datetime('now') AS evenement_a_venir
                 FROM lignes_commande lc
                 INNER JOIN produits p ON p.id = lc.produit_id
                 LEFT JOIN evenements e ON e.id = p.evenement_id
                 WHERE lc.commande_id = ?
                 ORDER BY lc.id ASC"
            );
            $lines->execute([$id]);

            $tickets = array_filter(
                $lines->fetchAll(PDO::FETCH_ASSOC),
                static fn(array $line): bool => $line['type'] === 'billet'
            );

            foreach ($tickets as $ticket) {
                if ((int) $ticket['quantite'] !== 1
                    || $ticket['evenement_id'] === null
                    || $ticket['evenement_statut'] !== 'publie'
                    || $ticket['evenement_deleted_at'] !== null
                    || (int) $ticket['evenement_a_venir'] !== 1
                ) {
                    $this->db->rollBack();
                    return ['ok' => false, 'reason' => 'event_unavailable'];
                }

                $registered = $this->db->prepare(
                    'SELECT COUNT(*) FROM inscriptions WHERE evenement_id = ?'
                );
                $registered->execute([(int) $ticket['evenement_id']]);

                if ((int) $registered->fetchColumn() >= (int) $ticket['capacite']) {
                    $this->db->rollBack();
                    return ['ok' => false, 'reason' => 'event_full'];
                }

                $alreadyRegistered = $this->db->prepare(
                    'SELECT 1 FROM inscriptions WHERE evenement_id = ? AND user_id = ? LIMIT 1'
                );
                $alreadyRegistered->execute([(int) $ticket['evenement_id'], $userId]);

                if ($alreadyRegistered->fetchColumn() !== false) {
                    $this->db->rollBack();
                    return ['ok' => false, 'reason' => 'already_registered'];
                }

                $code = 'CF-' . strtoupper(bin2hex(random_bytes(6)));
                $insertRegistration = $this->db->prepare(
                    'INSERT INTO inscriptions (evenement_id, user_id, ligne_commande_id, code_billet)
                     VALUES (?, ?, ?, ?)'
                );
                $insertRegistration->execute([
                    (int) $ticket['evenement_id'],
                    $userId,
                    (int) $ticket['ligne_id'],
                    $code,
                ]);
            }

            $this->log(
                $responsableId,
                'paiement_commande_confirme',
                $id,
                'Paiement en espèces confirmé par un responsable.'
            );
            $this->db->commit();

            return ['ok' => true, 'user_id' => $userId];
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    private function paginate(
        string $where,
        array $params,
        int $page,
        int $perPage,
        string $orderBy,
        bool $includeCustomer = false
    ): array {
        $join = $includeCustomer ? 'INNER JOIN users u ON u.id = c.etudiant_id' : '';
        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM commandes c ' . $join . ' ' . $where
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / max(1, $perPage)));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT c.id, c.etudiant_id, c.statut, c.statut_paiement, c.mode_paiement,
                    c.paiement_confirme_par, c.paye_at, c.created_at,
                    u.nom, u.prenom, u.email,
                    COALESCE((SELECT SUM(lc.quantite * lc.prix_unitaire)
                              FROM lignes_commande lc WHERE lc.commande_id = c.id), 0) AS total,
                    (SELECT COUNT(*) FROM lignes_commande lc WHERE lc.commande_id = c.id) AS lignes
             FROM commandes c
             INNER JOIN users u ON u.id = c.etudiant_id
             ' . $where . '
             ORDER BY ' . $orderBy . '
             LIMIT :limit OFFSET :offset'
        );

        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }
        $statement->bindValue(':limit', max(1, $perPage), PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    private function find(int $id, ?int $userId): ?array
    {
        $conditions = ['c.id = :id', 'c.deleted_at IS NULL'];
        $params = [':id' => $id];

        if ($userId !== null) {
            $conditions[] = 'c.etudiant_id = :user_id';
            $params[':user_id'] = $userId;
        }

        $statement = $this->db->prepare(
            'SELECT c.*, u.nom, u.prenom, u.email,
                    confirmateur.nom AS confirmateur_nom, confirmateur.prenom AS confirmateur_prenom,
                    COALESCE((SELECT SUM(lc.quantite * lc.prix_unitaire)
                              FROM lignes_commande lc WHERE lc.commande_id = c.id), 0) AS total
             FROM commandes c
             INNER JOIN users u ON u.id = c.etudiant_id
             LEFT JOIN users confirmateur ON confirmateur.id = c.paiement_confirme_par
             WHERE ' . implode(' AND ', $conditions) . '
             LIMIT 1'
        );
        $statement->execute($params);
        $order = $statement->fetch(PDO::FETCH_ASSOC);

        if (!is_array($order)) {
            return null;
        }

        $lines = $this->db->prepare(
            'SELECT lc.id, lc.produit_id, lc.quantite, lc.prix_unitaire,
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

        return $order;
    }

    private function log(int $userId, string $action, int $orderId, string $details): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO journaux (user_id, action, objet_type, objet_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$userId, $action, 'commande', $orderId, $details]);
    }
}
