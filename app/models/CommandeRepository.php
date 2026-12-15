<?php

declare(strict_types=1);

namespace app\models;

use PDO;

/**
 * Accès SQL des commandes. Aucune règle métier ici : uniquement des requêtes.
 */
final class CommandeRepository
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    public function begin(): void
    {
        if (!$this->db->inTransaction()) {
            $this->db->exec('BEGIN IMMEDIATE');
        }
    }

    public function commit(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->commit();
        }
    }

    public function rollback(): void
    {
        if ($this->db->inTransaction()) {
            $this->db->rollBack();
        }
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
            $paiement = (string) $filters['paiement'];
            $conditions[] = 'c.statut_paiement = :paiement';
            $params[':paiement'] = $paiement;
            if ($paiement !== 'annule') {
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
            foreach (['q_id', 'q_nom', 'q_prenom', 'q_email', 'q_produit'] as $key) {
                $params[':' . $key] = $like;
            }
        }

        $sorts = [
            'date' => 'c.created_at',
            'total' => 'total',
            'etudiant' => 'u.nom',
            'statut' => 'c.statut',
        ];
        $sort = $sorts[(string) ($filters['tri'] ?? 'date')] ?? $sorts['date'];
        $direction = ($filters['ordre'] ?? 'desc') === 'asc' ? 'ASC' : 'DESC';

        return $this->paginate(
            'WHERE ' . implode(' AND ', $conditions),
            $params,
            (int) ($filters['page'] ?? 1),
            $perPage,
            $sort . ' ' . $direction . ', c.id DESC'
        );
    }

    public function findOrder(
        int $commandeId,
        ?int $etudiantId = null,
        ?string $statut = null,
        ?string $statutPaiement = null
    ): ?array {
        $conditions = ['c.id = ?', 'c.deleted_at IS NULL'];
        $params = [$commandeId];

        if ($etudiantId !== null) {
            $conditions[] = 'c.etudiant_id = ?';
            $params[] = $etudiantId;
        }
        if ($statut !== null) {
            $conditions[] = 'c.statut = ?';
            $params[] = $statut;
        }
        if ($statutPaiement !== null) {
            $conditions[] = 'c.statut_paiement = ?';
            $params[] = $statutPaiement;
        }

        $statement = $this->db->prepare(
            'SELECT c.* FROM commandes c WHERE ' . implode(' AND ', $conditions) . ' LIMIT 1'
        );
        $statement->execute($params);
        $order = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($order) ? $order : null;
    }

    public function findDetail(int $commandeId, ?int $etudiantId = null): ?array
    {
        $conditions = ['c.id = ?', 'c.deleted_at IS NULL'];
        $params = [$commandeId];
        if ($etudiantId !== null) {
            $conditions[] = 'c.etudiant_id = ?';
            $params[] = $etudiantId;
        }

        $statement = $this->db->prepare(
            'SELECT c.id, c.etudiant_id, c.statut, c.statut_paiement, c.mode_paiement,
                    c.paiement_confirme_par, c.paye_at, c.created_at, c.updated_at, c.deleted_at,
                    u.nom AS etudiant_nom, u.prenom AS etudiant_prenom, u.email AS etudiant_email,
                    u.groupe AS etudiant_groupe,
                    cp.nom AS confirme_par_nom, cp.prenom AS confirme_par_prenom
             FROM commandes c
             INNER JOIN users u ON u.id = c.etudiant_id
             LEFT JOIN users cp ON cp.id = c.paiement_confirme_par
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
        $lines->execute([$commandeId]);
        $order['lignes'] = $lines->fetchAll(PDO::FETCH_ASSOC);
        $order['total'] = array_sum(array_map(
            static fn(array $line): int => (int) $line['sous_total'],
            $order['lignes']
        ));

        return $order;
    }

    public function findActiveStudentByName(string $name): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, nom, prenom, email
             FROM users
             WHERE role = 'etudiant'
               AND actif = 1
               AND deleted_at IS NULL
               AND (nom = ? OR prenom = ? OR email = ?)
             LIMIT 1"
        );
        $statement->execute([$name, $name, $name]);
        $student = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($student) ? $student : null;
    }

    public function updateOrderApi(int $commandeId, string $statut, string $statutPaiement): bool
    {
        $statement = $this->db->prepare(
            "UPDATE commandes
             SET statut = ?, statut_paiement = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$statut, $statutPaiement, $commandeId]);

        return $statement->rowCount() === 1;
    }

    public function findActiveStudent(int $userId): ?array
    {
        return $this->findActiveUser($userId, 'etudiant');
    }

    public function findActiveStaff(int $userId): ?array
    {
        return $this->findActiveUser($userId, ['responsable', 'admin']);
    }

    public function findPurchasableProductForUpdate(int $productId): ?array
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

    public function findEventForUpdate(int $eventId): ?array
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

    public function linesForUpdate(int $commandeId): array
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

    /**
     * Une seule requête pour le doublon étudiant et le nombre de places prises.
     */
    public function inscriptionStatus(int $eventId, int $etudiantId): array
    {
        $statement = $this->db->prepare(
            'SELECT EXISTS(
                 SELECT 1 FROM inscriptions WHERE evenement_id = ? AND user_id = ?
             ) AS deja_inscrit,
             (SELECT COUNT(*) FROM inscriptions WHERE evenement_id = ?) AS inscrits'
        );
        $statement->execute([$eventId, $etudiantId, $eventId]);
        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return [
            'deja_inscrit' => (bool) ($row['deja_inscrit'] ?? false),
            'inscrits' => (int) ($row['inscrits'] ?? 0),
        ];
    }

    public function ticketConflict(int $etudiantId, int $eventId, int $commandeId): ?string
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

        return $statement->fetchColumn() !== false
            ? 'Vous êtes déjà inscrit à cet événement.'
            : null;
    }

    public function insertInscription(int $eventId, int $etudiantId, int $ligneId): string
    {
        $statement = $this->db->prepare(
            'INSERT INTO inscriptions (evenement_id, user_id, ligne_commande_id, code_billet)
             VALUES (?, ?, ?, ?)'
        );
        $code = $this->generateTicketCode();
        $statement->execute([$eventId, $etudiantId, $ligneId, $code]);

        return $code;
    }

    public function releaseTickets(int $commandeId): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM inscriptions
             WHERE ligne_commande_id IN (
                 SELECT id FROM lignes_commande WHERE commande_id = ?
             )'
        );
        $statement->execute([$commandeId]);
    }

    public function insertOrder(int $etudiantId): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO commandes (etudiant_id, statut, statut_paiement, mode_paiement)
             VALUES (?, 'en_attente', 'a_payer', 'guichet_especes')"
        );
        $statement->execute([$etudiantId]);

        return (int) $this->db->lastInsertId();
    }

    public function replaceLines(int $commandeId, array $lines): void
    {
        $this->db->prepare('DELETE FROM lignes_commande WHERE commande_id = ?')->execute([$commandeId]);
        $statement = $this->db->prepare(
            'INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
             VALUES (?, ?, ?, ?)'
        );
        foreach ($lines as $line) {
            $statement->execute([
                $commandeId,
                (int) ($line['produit_id'] ?? $line['product_id'] ?? 0),
                (int) ($line['quantite'] ?? $line['quantity'] ?? 0),
                (int) ($line['prix_unitaire'] ?? $line['price'] ?? 0),
            ]);
        }
    }

    public function setPaymentConfirmed(int $commandeId, int $confirmePar): bool
    {
        $statement = $this->db->prepare(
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
        $statement->execute([$confirmePar, $commandeId]);

        return $statement->rowCount() === 1;
    }

    public function setStatus(int $commandeId, string $statut, string $statutPaiement): void
    {
        $statement = $this->db->prepare(
            "UPDATE commandes
             SET statut = ?, statut_paiement = ?, updated_at = datetime('now')
             WHERE id = ?"
        );
        $statement->execute([$statut, $statutPaiement, $commandeId]);
    }

    public function markDeleted(int $commandeId): bool
    {
        $statement = $this->db->prepare(
            "UPDATE commandes
             SET deleted_at = datetime('now'), updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$commandeId]);

        return $statement->rowCount() === 1;
    }

    public function restore(int $commandeId): bool
    {
        $statement = $this->db->prepare(
            "UPDATE commandes
             SET deleted_at = NULL, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NOT NULL"
        );
        $statement->execute([$commandeId]);

        return $statement->rowCount() >= 1;
    }

    public function log(int $auteurId, string $action, int $commandeId, ?string $details = null): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO journaux (user_id, action, objet_type, objet_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$auteurId, $action, 'commande', $commandeId, $details]);
    }

    public function notifyStudent(int $etudiantId, string $message, ?string $lien = null): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO notifications (user_id, message, lien)
             SELECT id, ?, ?
             FROM users
             WHERE id = ?
               AND deleted_at IS NULL
               AND actif = 1
               AND notifications_actives = 1'
        );
        $statement->execute([$message, $lien, $etudiantId]);
    }

    private function findActiveUser(int $userId, string|array $role): ?array
    {
        $roles = is_array($role) ? $role : [$role];
        $placeholders = implode(', ', array_fill(0, count($roles), '?'));
        $statement = $this->db->prepare(
            "SELECT id, role FROM users
             WHERE id = ?
               AND role IN ($placeholders)
               AND actif = 1
               AND statut = 'approuve'
               AND deleted_at IS NULL
             LIMIT 1"
        );
        $statement->execute([$userId, ...$roles]);
        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($user) ? $user : null;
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

    public function lister(?string $statut = null, ?int $limite = null, int $decalage = 0): array
    {
        $conditions = ['c.deleted_at IS NULL'];
        $params = [];

        if ($statut !== null) {
            if ($statut === 'payee') {
                $conditions[] = "c.statut_paiement = 'paye'";
            } else {
                $conditions[] = 'c.statut = :statut';
                $params[':statut'] = $statut;
            }
        }

        $sql = 'SELECT c.id, c.etudiant_id, c.statut, c.statut_paiement, c.mode_paiement,
                       c.paiement_confirme_par, c.paye_at, c.created_at, c.deleted_at,
                       u.nom, u.prenom, u.email,
                       COALESCE((SELECT SUM(lc.quantite * lc.prix_unitaire)
                                 FROM lignes_commande lc WHERE lc.commande_id = c.id), 0) AS total,
                       (SELECT COUNT(*) FROM lignes_commande lc WHERE lc.commande_id = c.id) AS lignes
                FROM commandes c
                INNER JOIN users u ON u.id = c.etudiant_id
                WHERE ' . implode(' AND ', $conditions) . '
                ORDER BY c.created_at DESC, c.id DESC';

        if ($limite !== null) {
            $sql .= ' LIMIT :limite OFFSET :decalage';
        }

        $statement = $this->db->prepare($sql);
        foreach ($params as $key => $value) {
            $statement->bindValue($key, $value, PDO::PARAM_STR);
        }
        if ($limite !== null) {
            $statement->bindValue(':limite', $limite, PDO::PARAM_INT);
            $statement->bindValue(':decalage', $decalage, PDO::PARAM_INT);
        }
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function compter(?string $statut = null): int
    {
        $sql = 'SELECT COUNT(*)
                FROM commandes c
                INNER JOIN users u ON u.id = c.etudiant_id
                WHERE c.deleted_at IS NULL';
        $params = [];

        if ($statut === 'payee') {
            $sql .= " AND c.statut_paiement = 'paye'";
        } elseif ($statut !== null) {
            $sql .= ' AND c.statut = :statut';
            $params[':statut'] = $statut;
        }

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return (int) $statement->fetchColumn();
    }

    private function paginate(
        string $where,
        array $params,
        int $requestedPage,
        int $perPage,
        string $orderBy
    ): array {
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
}
