<?php
namespace app\models;

use PDO;
use RuntimeException;
use Throwable;

class Commande
{
    public const STATUTS = ['en_attente', 'en_cours', 'terminee', 'annulee', 'refusee'];
    public const STATUTS_PAIEMENT = ['a_payer', 'paye', 'annule'];
    public const MODE_PAIEMENT = 'guichet_especes';

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    public static function statutLabel(string $statut): string
    {
        $labels = [
            'en_attente' => 'En attente',
            'en_cours' => 'En cours',
            'terminee' => 'Terminée',
            'annulee' => 'Annulée',
            'refusee' => 'Refusée',
        ];

        return $labels[$statut] ?? ucfirst(str_replace('_', ' ', $statut));
    }

    public static function statutPaiementLabel(string $statut): string
    {
        $labels = [
            'a_payer' => 'À payer',
            'paye' => 'Payé',
            'annule' => 'Annulé',
        ];

        return $labels[$statut] ?? ucfirst(str_replace('_', ' ', $statut));
    }

    public function paginateForStudent(int $etudiantId, array $filters, int $perPage = 10): array
    {
        $where = ['c.etudiant_id = ?', 'c.deleted_at IS NULL'];
        $params = [$etudiantId];

        $statut = trim((string) ($filters['statut'] ?? ''));

        if (in_array($statut, self::STATUTS, true)) {
            $where[] = 'c.statut = ?';
            $params[] = $statut;
        }

        $statutPaiement = trim((string) ($filters['statut_paiement'] ?? ''));

        if (in_array($statutPaiement, self::STATUTS_PAIEMENT, true)) {
            $where[] = 'c.statut_paiement = ?';
            $params[] = $statutPaiement;
        }

        return $this->paginate($where, $params, $perPage, (int) ($filters['page'] ?? 1), true);
    }

    public function paginateAll(array $filters, int $perPage = 15): array
    {
        $where = ['c.deleted_at IS NULL'];
        $params = [];

        $statut = trim((string) ($filters['statut'] ?? ''));

        if (in_array($statut, self::STATUTS, true)) {
            $where[] = 'c.statut = ?';
            $params[] = $statut;
        }

        $statutPaiement = trim((string) ($filters['statut_paiement'] ?? ''));

        if (in_array($statutPaiement, self::STATUTS_PAIEMENT, true)) {
            $where[] = 'c.statut_paiement = ?';
            $params[] = $statutPaiement;
        }

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $where[] = '(CAST(c.id AS TEXT) = ? OR u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)';
            $motif = '%' . $q . '%';
            $params[] = $q;
            $params[] = $motif;
            $params[] = $motif;
            $params[] = $motif;
        }

        $etudiantId = (int) ($filters['etudiant_id'] ?? 0);

        if ($etudiantId > 0) {
            $where[] = 'c.etudiant_id = ?';
            $params[] = $etudiantId;
        }

        return $this->paginate($where, $params, $perPage, (int) ($filters['page'] ?? 1), true);
    }

    public function findById(int $id, bool $withDeleted = false): ?array
    {
        $sql = 'SELECT c.id, c.etudiant_id, c.statut, c.statut_paiement, c.mode_paiement,
                       c.paiement_confirme_par, c.paye_at, c.created_at, c.updated_at, c.deleted_at,
                       u.nom AS etudiant_nom, u.prenom AS etudiant_prenom, u.email AS etudiant_email,
                       u.groupe AS etudiant_groupe,
                       cp.nom AS confirme_par_nom, cp.prenom AS confirme_par_prenom
                FROM commandes c
                INNER JOIN users u ON u.id = c.etudiant_id
                LEFT JOIN users cp ON cp.id = c.paiement_confirme_par
                WHERE c.id = ?';

        if (!$withDeleted) {
            $sql .= ' AND c.deleted_at IS NULL';
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);
        $statement->execute([$id]);

        $commande = $statement->fetch(PDO::FETCH_ASSOC);

        return $commande === false ? null : $commande;
    }

    public function findByIdForStudent(int $id, int $etudiantId, bool $withDeleted = false): ?array
    {
        $commande = $this->findById($id, $withDeleted);

        if ($commande === null || (int) $commande['etudiant_id'] !== $etudiantId) {
            return null;
        }

        return $commande;
    }

    public function findDetailById(int $id, bool $withDeleted = false): ?array
    {
        $commande = $this->findById($id, $withDeleted);

        if ($commande === null) {
            return null;
        }

        $commande['lignes'] = $this->lines($id);
        $commande['total'] = $this->totalFromLines($commande['lignes']);

        return $commande;
    }

    public function findDetailForStudent(int $id, int $etudiantId, bool $withDeleted = false): ?array
    {
        $commande = $this->findDetailById($id, $withDeleted);

        if ($commande === null || (int) $commande['etudiant_id'] !== $etudiantId) {
            return null;
        }

        return $commande;
    }

    public function lines(int $commandeId): array
    {
        $statement = $this->db->prepare(
            'SELECT lc.id, lc.commande_id, lc.produit_id, lc.quantite, lc.prix_unitaire,
                    (lc.quantite * lc.prix_unitaire) AS sous_total,
                    p.nom AS produit_nom, p.type AS produit_type, p.description AS produit_description,
                    p.evenement_id,
                    e.titre AS evenement_titre, e.date_debut AS evenement_date_debut,
                    e.date_fin AS evenement_date_fin, e.lieu AS evenement_lieu,
                    e.capacite AS evenement_capacite,
                    i.id AS inscription_id, i.code_billet
             FROM lignes_commande lc
             INNER JOIN produits p ON p.id = lc.produit_id
             LEFT JOIN evenements e ON e.id = p.evenement_id
             LEFT JOIN inscriptions i ON i.ligne_commande_id = lc.id
             WHERE lc.commande_id = ?
             ORDER BY lc.id ASC'
        );

        $statement->execute([$commandeId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function ticketsForStudent(int $etudiantId): array
    {
        $statement = $this->db->prepare(
            "SELECT c.id AS commande_id, c.created_at AS commande_date, c.statut AS commande_statut,
                    c.statut_paiement,
                    lc.id AS ligne_id, lc.quantite, lc.prix_unitaire,
                    p.nom AS produit_nom,
                    e.id AS evenement_id, e.titre AS evenement_titre,
                    e.date_debut AS evenement_date_debut, e.date_fin AS evenement_date_fin,
                    e.lieu AS evenement_lieu,
                    i.code_billet, i.created_at AS inscription_date
             FROM commandes c
             INNER JOIN lignes_commande lc ON lc.commande_id = c.id
             INNER JOIN produits p ON p.id = lc.produit_id
             INNER JOIN evenements e ON e.id = p.evenement_id
             INNER JOIN inscriptions i ON i.ligne_commande_id = lc.id
             WHERE c.etudiant_id = ?
               AND c.deleted_at IS NULL
               AND c.statut_paiement = 'paye'
               AND p.type = 'billet'
             ORDER BY e.date_debut DESC, c.id DESC"
        );

        $statement->execute([$etudiantId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(int $etudiantId, array $lignes): array
    {
        $validation = $this->validateLignes($lignes);

        if (!empty($validation['errors'])) {
            return ['ok' => false, 'errors' => $validation['errors'], 'commande_id' => null];
        }

        $normalized = $validation['lignes'];

        $this->begin();

        try {
            $student = $this->findActiveStudent($etudiantId);

            if ($student === null) {
                $this->rollback();

                return ['ok' => false, 'errors' => ['global' => "Le compte étudiant est introuvable ou inactif."], 'commande_id' => null];
            }

            $preparedLines = [];

            foreach ($normalized as $line) {
                $product = $this->findPurchasableProductForUpdate((int) $line['produit_id']);

                if ($product === null) {
                    $this->rollback();

                    return ['ok' => false, 'errors' => ['global' => "Un des articles sélectionnés n'est plus disponible."], 'commande_id' => null];
                }

                $quantity = (int) $line['quantite'];

                if (($product['type'] ?? '') === 'billet') {
                    if ($quantity !== 1) {
                        $this->rollback();

                        return ['ok' => false, 'errors' => ['global' => "Un billet ne peut être commandé qu'en quantité 1."], 'commande_id' => null];
                    }

                    $conflict = $this->ticketConflict($etudiantId, (int) $product['id'], (int) $product['evenement_id']);

                    if ($conflict !== null) {
                        $this->rollback();

                        return ['ok' => false, 'errors' => ['global' => $conflict], 'commande_id' => null];
                    }
                }

                $preparedLines[] = [
                    'produit_id' => (int) $product['id'],
                    'quantite' => $quantity,
                    'prix_unitaire' => (int) $product['prix'],
                ];
            }

            $statement = $this->db->prepare(
                "INSERT INTO commandes (etudiant_id, statut, statut_paiement, mode_paiement)
                 VALUES (?, 'en_attente', 'a_payer', 'guichet_especes')"
            );
            $statement->execute([$etudiantId]);
            $commandeId = (int) $this->db->lastInsertId();

            $lineStatement = $this->db->prepare(
                'INSERT INTO lignes_commande (commande_id, produit_id, quantite, prix_unitaire)
                 VALUES (?, ?, ?, ?)'
            );

            foreach ($preparedLines as $line) {
                $lineStatement->execute([
                    $commandeId,
                    $line['produit_id'],
                    $line['quantite'],
                    $line['prix_unitaire'],
                ]);
            }

            $this->commit();

            return ['ok' => true, 'errors' => [], 'commande_id' => $commandeId];
        } catch (Throwable $exception) {
            $this->rollback();

            throw $exception;
        }
    }

    public function updatePendingByStudent(int $commandeId, int $etudiantId, array $lignes): array
    {
        $validation = $this->validateLignes($lignes);

        if (!empty($validation['errors'])) {
            return ['ok' => false, 'errors' => $validation['errors']];
        }

        $normalized = $validation['lignes'];

        $this->begin();

        try {
            $commande = $this->findOwnedPendingForUpdate($commandeId, $etudiantId);

            if ($commande === null) {
                $this->rollback();

                return ['ok' => false, 'errors' => ['global' => "La commande est introuvable ou ne peut plus être modifiée."]];
            }

            $preparedLines = [];

            foreach ($normalized as $line) {
                $product = $this->findPurchasableProductForUpdate((int) $line['produit_id']);

                if ($product === null) {
                    $this->rollback();

                    return ['ok' => false, 'errors' => ['global' => "Un des articles sélectionnés n'est plus disponible."]];
                }

                $quantity = (int) $line['quantite'];

                if (($product['type'] ?? '') === 'billet') {
                    if ($quantity !== 1) {
                        $this->rollback();

                        return ['ok' => false, 'errors' => ['global' => "Un billet ne peut être commandé qu'en quantité 1."]];
                    }

                    $conflict = $this->ticketConflict($etudiantId, (int) $product['id'], (int) $product['evenement_id'], $commandeId);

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
            $commande = $this->findOwnedForUpdate($commandeId, $etudiantId);

            if ($commande === null) {
                $this->rollback();

                return ['ok' => false, 'message' => "La commande est introuvable."];
            }

            if (($commande['statut_paiement'] ?? '') === 'paye') {
                $this->rollback();

                return ['ok' => false, 'message' => "Une commande déjà payée ne peut pas être annulée par l'étudiant."];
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

                return ['ok' => false, 'message' => "Vous n'êtes pas autorisé à confirmer ce paiement."];
            }

            $commande = $this->findForUpdate($commandeId);

            if ($commande === null) {
                $this->rollback();

                return ['ok' => false, 'message' => "La commande est introuvable."];
            }

            if (($commande['statut_paiement'] ?? '') === 'paye') {
                $this->rollback();

                return ['ok' => false, 'message' => "Le paiement de cette commande est déjà confirmé."];
            }

            if (in_array(($commande['statut'] ?? ''), ['annulee', 'refusee'], true)) {
                $this->rollback();

                return ['ok' => false, 'message' => "Une commande annulée ou refusée ne peut pas être confirmée."];
            }

            $lines = $this->linesForUpdate($commandeId);

            if (empty($lines)) {
                $this->rollback();

                return ['ok' => false, 'message' => "La commande ne contient aucune ligne."];
            }

            foreach ($lines as $line) {
                if (($line['produit_type'] ?? '') !== 'billet') {
                    continue;
                }

                $eventId = (int) $line['evenement_id'];
                $studentId = (int) $commande['etudiant_id'];

                $event = $this->findEventForUpdate($eventId);

                if ($event === null || ($event['statut'] ?? '') !== 'publie' || !empty($event['deleted_at'])) {
                    $this->rollback();

                    return ['ok' => false, 'message' => "L'événement lié au billet n'est plus disponible."];
                }

                $existing = $this->db->prepare(
                    'SELECT id FROM inscriptions WHERE evenement_id = ? AND user_id = ? LIMIT 1'
                );
                $existing->execute([$eventId, $studentId]);

                if ($existing->fetchColumn() !== false) {
                    $this->rollback();

                    return ['ok' => false, 'message' => "L'étudiant est déjà inscrit à cet événement."];
                }

                $count = $this->db->prepare('SELECT COUNT(*) FROM inscriptions WHERE evenement_id = ?');
                $count->execute([$eventId]);
                $inscrits = (int) $count->fetchColumn();
                $capacite = (int) $event['capacite'];

                if ($inscrits >= $capacite) {
                    $this->rollback();

                    return ['ok' => false, 'message' => "La capacité de l'événement est atteinte."];
                }

                $code = $this->generateTicketCode($commandeId, $studentId, $eventId);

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
            $update->execute([$confirmePar, $commandeId]);

            $this->commit();

            return ['ok' => true, 'message' => 'Paiement confirmé.'];
        } catch (Throwable $exception) {
            $this->rollback();

            throw $exception;
        }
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

    private function paginate(array $where, array $params, int $perPage, int $requestedPage, bool $withTotal): array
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
        $page = min(max(1, $requestedPage), $pages);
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
             GROUP BY c.id, c.etudiant_id, c.statut, c.statut_paiement, c.mode_paiement,
                      c.paiement_confirme_par, c.paye_at, c.created_at, c.updated_at,
                      u.nom, u.prenom, u.email, u.groupe, cp.nom, cp.prenom
             ORDER BY c.created_at DESC, c.id DESC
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

    private function findActiveStudent(int $userId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, nom, prenom, email
             FROM users
             WHERE id = ? AND role = 'etudiant' AND statut = 'approuve' AND actif = 1 AND deleted_at IS NULL
             LIMIT 1"
        );
        $statement->execute([$userId]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    private function findActiveStaff(int $userId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, role
             FROM users
             WHERE id = ?
               AND role IN ('responsable', 'admin')
               AND statut = 'approuve'
               AND actif = 1
               AND deleted_at IS NULL
             LIMIT 1"
        );
        $statement->execute([$userId]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    private function findPurchasableProductForUpdate(int $produitId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT p.id, p.nom, p.type, p.evenement_id, p.prix, p.statut, p.deleted_at,
                    e.titre AS evenement_titre, e.statut AS evenement_statut,
                    e.deleted_at AS evenement_deleted_at, e.capacite AS evenement_capacite
             FROM produits p
             LEFT JOIN evenements e ON e.id = p.evenement_id
             WHERE p.id = ?
             LIMIT 1"
        );
        $statement->execute([$produitId]);
        $produit = $statement->fetch(PDO::FETCH_ASSOC);

        if ($produit === false) {
            return null;
        }

        if (($produit['statut'] ?? '') !== 'actif' || !empty($produit['deleted_at'])) {
            return null;
        }

        if (($produit['type'] ?? '') === 'billet') {
            if ($produit['evenement_id'] === null) {
                return null;
            }

            if (($produit['evenement_statut'] ?? '') !== 'publie' || !empty($produit['evenement_deleted_at'])) {
                return null;
            }
        }

        return $produit;
    }

    private function ticketConflict(int $etudiantId, int $produitId, int $evenementId, ?int $excludeCommandeId = null): ?string
    {
        $statement = $this->db->prepare(
            'SELECT id FROM inscriptions WHERE evenement_id = ? AND user_id = ? LIMIT 1'
        );
        $statement->execute([$evenementId, $etudiantId]);

        if ($statement->fetchColumn() !== false) {
            return "Vous êtes déjà inscrit à cet événement.";
        }

        $sql = "SELECT c.id
                FROM commandes c
                INNER JOIN lignes_commande lc ON lc.commande_id = c.id
                WHERE c.etudiant_id = ?
                  AND lc.produit_id = ?
                  AND c.deleted_at IS NULL
                  AND c.statut NOT IN ('annulee', 'refusee')";
        $params = [$etudiantId, $produitId];

        if ($excludeCommandeId !== null) {
            $sql .= ' AND c.id <> ?';
            $params[] = $excludeCommandeId;
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        if ($statement->fetchColumn() !== false) {
            return "Vous avez déjà une commande en cours pour ce billet.";
        }

        return null;
    }

    private function findOwnedPendingForUpdate(int $commandeId, int $etudiantId): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, etudiant_id, statut, statut_paiement
             FROM commandes
             WHERE id = ?
               AND etudiant_id = ?
               AND deleted_at IS NULL
               AND statut = 'en_attente'
               AND statut_paiement = 'a_payer'
             LIMIT 1"
        );
        $statement->execute([$commandeId, $etudiantId]);

        $commande = $statement->fetch(PDO::FETCH_ASSOC);

        return $commande === false ? null : $commande;
    }

    private function findOwnedForUpdate(int $commandeId, int $etudiantId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, etudiant_id, statut, statut_paiement
             FROM commandes
             WHERE id = ? AND etudiant_id = ? AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute([$commandeId, $etudiantId]);

        $commande = $statement->fetch(PDO::FETCH_ASSOC);

        return $commande === false ? null : $commande;
    }

    private function findForUpdate(int $commandeId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, etudiant_id, statut, statut_paiement
             FROM commandes
             WHERE id = ? AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->execute([$commandeId]);

        $commande = $statement->fetch(PDO::FETCH_ASSOC);

        return $commande === false ? null : $commande;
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
        $statement = $this->db->prepare(
            'SELECT id, capacite, statut, deleted_at
             FROM evenements
             WHERE id = ?
             LIMIT 1'
        );
        $statement->execute([$eventId]);

        $event = $statement->fetch(PDO::FETCH_ASSOC);

        return $event === false ? null : $event;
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

    private function generateTicketCode(int $commandeId, int $etudiantId, int $eventId): string
    {
        return sprintf('CF-C%d-E%d-U%d-%s', $commandeId, $eventId, $etudiantId, strtoupper(bin2hex(random_bytes(3))));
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
