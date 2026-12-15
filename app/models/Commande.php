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

            $this->log($userId, 'commande_creation', $orderId, 'Commande créée (' . count($lines) . ' ligne(s)).');
            $this->commit();

            return ['ok' => true, 'id' => $orderId];
        } catch (Throwable $exception) {
            $this->rollback();
            throw $exception;
        }
    }

    public function paginateForStudent(int $userId, int $page, int $perPage): array
    {
        return $this->paginate(['c.etudiant_id = ?', 'c.deleted_at IS NULL'], [$userId], $page, $perPage, false);
    }

    public function paginateAll(array $filters, int $perPage): array
    {
        $where = ['c.deleted_at IS NULL'];
        $params = [];
        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(CAST(c.id AS TEXT) = ? OR u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)';
            $motif = '%' . $q . '%';
            array_push($params, $q, $motif, $motif, $motif);
        }
        $statut = (string) ($filters['statut'] ?? '');
        if (in_array($statut, ['en_attente', 'en_cours', 'terminee', 'annulee', 'refusee'], true)) {
            $where[] = 'c.statut = ?';
            $params[] = $statut;
        }
        $paiement = (string) ($filters['paiement'] ?? '');
        if (in_array($paiement, ['a_payer', 'paye', 'annule'], true)) {
            $where[] = 'c.statut_paiement = ?';
            $params[] = $paiement;
        }
        $type = (string) ($filters['type'] ?? '');
        if (in_array($type, ['service', 'billet'], true)) {
            $where[] = "EXISTS (SELECT 1 FROM lignes_commande lc2 INNER JOIN produits p2 ON p2.id = lc2.produit_id WHERE lc2.commande_id = c.id AND p2.type = ?)";
            $params[] = $type;
        }

        $orderBy = 'c.created_at DESC, c.id DESC';
        $tri = (string) ($filters['tri'] ?? 'date');
        $ordre = strtolower((string) ($filters['ordre'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
        if ($tri === 'total') {
            $orderBy = 'total ' . $ordre . ', c.id DESC';
        } elseif ($tri === 'etudiant') {
            $orderBy = 'u.nom ' . $ordre . ', u.prenom ' . $ordre . ', c.id DESC';
        } elseif ($tri === 'statut') {
            $orderBy = 'c.statut ' . $ordre . ', c.created_at DESC';
        } elseif ($tri === 'date') {
            $orderBy = 'c.created_at ' . $ordre . ', c.id ' . $ordre;
        }

        return $this->paginate($where, $params, (int) ($filters['page'] ?? 1), $perPage, true, $orderBy);
    }

    public function findForStudent(int $id, int $userId): ?array
    {
        $order = $this->findById($id);
        if ($order === null || (int) $order['etudiant_id'] !== $userId) {
            return null;
        }
        return $order;
    }

    public function findForManager(int $id): ?array
    {
        return $this->findById($id);
    }

    public function confirmPayment(int $id, int $responsableId): array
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

            $lines = $this->linesForUpdate($id);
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

                $count = $this->db->prepare('SELECT COUNT(*) FROM inscriptions WHERE evenement_id = ?');
                $count->execute([$eventId]);
                $inscrits = (int) $count->fetchColumn();
                if ($inscrits >= (int) $event['capacite']) {
                    $this->rollback();
                    return ['ok' => false, 'reason' => 'event_full'];
                }

                $code = sprintf('CF-C%d-E%d-U%d-%s', $id, $eventId, $studentId, strtoupper(bin2hex(random_bytes(3))));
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
                 WHERE id = ?"
            );
            $update->execute([$responsableId, $id]);

            $this->log($responsableId, 'commande_paiement_confirme', $id, 'Paiement confirmé au guichet.');

            $this->commit();

            return ['ok' => true, 'user_id' => (int) $order['etudiant_id']];
        } catch (Throwable $exception) {
            $this->rollback();
            throw $exception;
        }
    }

    private function paginate(array $where, array $params, int $page, int $perPage, bool $manager, string $orderBy = 'c.created_at DESC, c.id DESC'): array
    {
        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $fromSql = 'FROM commandes c
                INNER JOIN users u ON u.id = c.etudiant_id
                LEFT JOIN users cp ON cp.id = c.paiement_confirme_par ';

        $count = $this->db->prepare('SELECT COUNT(*) ' . $fromSql . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $perPage = max(1, $perPage);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT c.id, c.etudiant_id, c.statut, c.statut_paiement, c.mode_paiement,
                    c.paiement_confirme_par, c.paye_at, c.created_at, c.updated_at,
                    u.nom AS etudiant_nom, u.prenom AS etudiant_prenom, u.email AS etudiant_email,
                    u.groupe AS etudiant_groupe,
                    cp.nom AS confirme_par_nom, cp.prenom AS confirme_par_prenom,
                    COALESCE(SUM(lc.quantite * lc.prix_unitaire), 0) AS total,
                    COUNT(lc.id) AS nombre_lignes
             ' . $fromSql . '
             LEFT JOIN lignes_commande lc ON lc.commande_id = c.id '
            . $whereSql . '
             GROUP BY c.id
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

    private function findRawForUpdate(int $id): ?array
    {
        $statement = $this->db->prepare('SELECT id, etudiant_id, statut, statut_paiement FROM commandes WHERE id = ? AND deleted_at IS NULL LIMIT 1');
        $statement->execute([$id]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    private function linesForUpdate(int $commandeId): array
    {
        $statement = $this->db->prepare(
            'SELECT lc.id, lc.commande_id, lc.produit_id, lc.quantite, lc.prix_unitaire,
                    p.type AS produit_type, p.evenement_id
             FROM lignes_commande lc
             INNER JOIN produits p ON p.id = lc.produit_id
             WHERE lc.commande_id = ?
             ORDER BY lc.id ASC'
        );
        $statement->execute([$commandeId]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function findEventForUpdate(int $eventId): ?array
    {
        $statement = $this->db->prepare('SELECT id, capacite, statut, deleted_at FROM evenements WHERE id = ? LIMIT 1');
        $statement->execute([$eventId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    private function findActiveStudent(int $userId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id FROM users WHERE id = ? AND role = 'etudiant' AND statut = 'approuve' AND actif = 1 AND deleted_at IS NULL LIMIT 1"
        );
        $statement->execute([$userId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    private function findActiveStaff(int $userId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, role FROM users WHERE id = ? AND role IN ('responsable','admin') AND statut = 'approuve' AND actif = 1 AND deleted_at IS NULL LIMIT 1"
        );
        $statement->execute([$userId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);
        return $row === false ? null : $row;
    }

    private function log(int $userId, string $action, int $orderId, string $details): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO journaux (user_id, action, objet_type, objet_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$userId, $action, 'commande', $orderId, $details]);
    }

    private function begin(): void
    {
        $this->db->exec('BEGIN IMMEDIATE');
    }

    private function commit(): void
    {
        $this->db->exec('COMMIT');
    }

    private function rollback(): void
    {
        try {
            $this->db->exec('ROLLBACK');
        } catch (Throwable $exception) {
        }
    }
}
