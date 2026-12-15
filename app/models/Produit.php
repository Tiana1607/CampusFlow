<?php
namespace app\models;

use PDO;
use PDOException;

class Produit
{
    public const TYPES = ['service', 'billet'];
    public const STATUTS = ['actif', 'inactif'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    public function findById(int $id, bool $withDeleted = false): ?array
    {
        $sql = 'SELECT p.id, p.categorie_id, p.nom, p.description, p.type, p.evenement_id,
                       p.prix, p.statut, p.created_at, p.updated_at, p.deleted_at,
                       c.nom AS categorie_nom,
                       e.titre AS evenement_titre, e.date_debut AS evenement_date_debut,
                       e.date_fin AS evenement_date_fin, e.lieu AS evenement_lieu,
                       e.capacite AS evenement_capacite, e.statut AS evenement_statut,
                       e.deleted_at AS evenement_deleted_at
                FROM produits p
                INNER JOIN categories_services c ON c.id = p.categorie_id
                LEFT JOIN evenements e ON e.id = p.evenement_id
                WHERE p.id = ?';

        if (!$withDeleted) {
            $sql .= ' AND p.deleted_at IS NULL';
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);
        $statement->execute([$id]);

        $produit = $statement->fetch(PDO::FETCH_ASSOC);

        return $produit === false ? null : $produit;
    }

    public function listForAdmin(bool $corbeille = false): array
    {
        $condition = $corbeille ? 'IS NOT NULL' : 'IS NULL';
        $statement = $this->db->query(
            "SELECT p.id, p.categorie_id, p.nom, p.description, p.type, p.evenement_id,
                    p.prix, p.statut, p.created_at, p.updated_at, p.deleted_at,
                    c.nom AS categorie_nom, e.titre AS evenement_titre
             FROM produits p
             INNER JOIN categories_services c ON c.id = p.categorie_id
             LEFT JOIN evenements e ON e.id = p.evenement_id
             WHERE p.deleted_at {$condition}
             ORDER BY p.nom COLLATE NOCASE, p.id"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function categoriesForAdmin(): array
    {
        return $this->db->query(
            "SELECT id, nom FROM categories_services
             WHERE deleted_at IS NULL
             ORDER BY nom COLLATE NOCASE, id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function eventsForAdmin(): array
    {
        return $this->db->query(
            "SELECT id, titre, date_debut, statut
             FROM evenements
             WHERE deleted_at IS NULL
             ORDER BY date_debut DESC, id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data, int $acteurId): array
    {
        $error = $this->validateCatalogData($data);
        if ($error !== null) {
            return ['ok' => false, 'message' => $error];
        }

        try {
            $statement = $this->db->prepare(
                'INSERT INTO produits
                    (categorie_id, nom, description, type, evenement_id, prix, statut)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $data['categorie_id'],
                trim($data['nom']),
                $this->nullableText($data['description'] ?? null),
                $data['type'],
                $data['evenement_id'],
                $data['prix'],
                $data['statut'] ?? 'actif',
            ]);
        } catch (PDOException $exception) {
            $message = $exception->getMessage();
            if (str_contains($message, 'UNIQUE constraint failed: produits.categorie_id, produits.nom')) {
                return ['ok' => false, 'message' => 'Un produit de cette catégorie porte déjà ce nom.'];
            }
            if (str_contains($message, 'idx_produits_billet_evenement')
                || str_contains($message, 'UNIQUE constraint failed: produits.evenement_id')
            ) {
                return ['ok' => false, 'message' => 'Un billet est déjà associé à cet événement.'];
            }

            throw $exception;
        }

        $id = (int) $this->db->lastInsertId();
        $this->log($acteurId, 'produit_creation', $id, 'Produit créé.');

        return ['ok' => true, 'id' => $id, 'message' => 'Produit créé.'];
    }

    public function update(int $id, array $data, int $acteurId): array
    {
        $produit = $this->findById($id);
        if ($produit === null) {
            return ['ok' => false, 'message' => 'Produit introuvable.'];
        }
        $error = $this->validateCatalogData($data);
        if ($error !== null) {
            return ['ok' => false, 'message' => $error];
        }

        $references = $this->db->prepare('SELECT COUNT(*) FROM lignes_commande WHERE produit_id = ?');
        $references->execute([$id]);
        if ((int) $references->fetchColumn() > 0
            && (
                (int) $data['categorie_id'] !== (int) $produit['categorie_id']
                || trim($data['nom']) !== (string) $produit['nom']
                || trim((string) ($data['description'] ?? '')) !== (string) ($produit['description'] ?? '')
                || $data['type'] !== $produit['type']
                || $data['evenement_id'] !== ($produit['evenement_id'] === null ? null : (int) $produit['evenement_id'])
            )
        ) {
            return ['ok' => false, 'message' => 'Ce produit figure dans des commandes. Ses informations descriptives et son type ne peuvent plus être modifiés; désactivez-le si nécessaire.'];
        }

        try {
            $statement = $this->db->prepare(
                "UPDATE produits
                 SET categorie_id = ?, nom = ?, description = ?, type = ?, evenement_id = ?,
                     prix = ?, statut = ?, updated_at = datetime('now')
                 WHERE id = ? AND deleted_at IS NULL"
            );
            $statement->execute([
                $data['categorie_id'],
                trim($data['nom']),
                $this->nullableText($data['description'] ?? null),
                $data['type'],
                $data['evenement_id'],
                $data['prix'],
                $data['statut'] ?? (string) $produit['statut'],
                $id,
            ]);
        } catch (PDOException $exception) {
            $message = $exception->getMessage();
            if (str_contains($message, 'UNIQUE constraint failed: produits.categorie_id, produits.nom')) {
                return ['ok' => false, 'message' => 'Un produit de cette catégorie porte déjà ce nom.'];
            }
            if (str_contains($message, 'idx_produits_billet_evenement')
                || str_contains($message, 'UNIQUE constraint failed: produits.evenement_id')
            ) {
                return ['ok' => false, 'message' => 'Un billet est déjà associé à cet événement.'];
            }

            throw $exception;
        }

        $this->log($acteurId, 'produit_modification', $id, 'Produit modifié.');

        return ['ok' => true, 'message' => 'Produit modifié.'];
    }

    public function paginate(array $filters, int $perPage = 10, bool $onlyActive = false): array
    {
        $where = [];
        $params = [];
        $corbeille = !empty($filters['corbeille']);

        $where[] = $corbeille ? 'p.deleted_at IS NOT NULL' : 'p.deleted_at IS NULL';

        if ($onlyActive) {
            $where[] = "p.statut = 'actif'";
            $where[] = "c.statut = 'actif'";
            $where[] = 'c.deleted_at IS NULL';
            $where[] = "(p.type = 'service' OR (e.statut = 'publie' AND e.deleted_at IS NULL))";
        }

        $q = trim((string) ($filters['q'] ?? ''));
        if ($q !== '') {
            $where[] = '(p.nom LIKE ? OR p.description LIKE ? OR c.nom LIKE ? OR e.titre LIKE ?)';
            $motif = '%' . $q . '%';
            array_push($params, $motif, $motif, $motif, $motif);
        }

        $categorieId = (int) ($filters['categorie_id'] ?? 0);
        if ($categorieId > 0) {
            $where[] = 'p.categorie_id = ?';
            $params[] = $categorieId;
        }

        $type = trim((string) ($filters['type'] ?? ''));
        if (in_array($type, self::TYPES, true)) {
            $where[] = 'p.type = ?';
            $params[] = $type;
        }

        $statut = trim((string) ($filters['statut'] ?? ''));
        if (!$onlyActive && in_array($statut, self::STATUTS, true)) {
            $where[] = 'p.statut = ?';
            $params[] = $statut;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $fromSql = 'FROM produits p
                INNER JOIN categories_services c ON c.id = p.categorie_id
                LEFT JOIN evenements e ON e.id = p.evenement_id ';

        $count = $this->db->prepare('SELECT COUNT(*) ' . $fromSql . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $perPage = max(1, $perPage);
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($filters['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;

        $tri = (string) ($filters['tri'] ?? 'recent');
        $orderBy = 'p.created_at DESC, p.id DESC';
        if ($tri === 'nom') {
            $orderBy = 'p.nom COLLATE NOCASE ASC, p.id DESC';
        } elseif ($tri === 'prix_asc') {
            $orderBy = 'p.prix ASC, p.nom COLLATE NOCASE ASC';
        } elseif ($tri === 'prix_desc') {
            $orderBy = 'p.prix DESC, p.nom COLLATE NOCASE ASC';
        }

        $statement = $this->db->prepare(
            'SELECT p.id, p.categorie_id, p.nom, p.description, p.type, p.evenement_id,
                    p.prix, p.statut, p.created_at, p.updated_at, p.deleted_at,
                    c.nom AS categorie_nom,
                    e.titre AS evenement_titre, e.date_debut AS evenement_date_debut,
                    e.date_fin AS evenement_date_fin, e.lieu AS evenement_lieu,
                    e.capacite AS evenement_capacite, e.statut AS evenement_statut
             ' . $fromSql . $whereSql . '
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

    public function categoriesActives(): array
    {
        return $this->db->query(
            "SELECT id, nom FROM categories_services WHERE deleted_at IS NULL AND statut = 'actif' ORDER BY nom COLLATE NOCASE, id"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function evenementsDisponibles(): array
    {
        return $this->db->query(
            "SELECT id, titre, date_debut, date_fin, capacite, lieu
             FROM evenements
             WHERE deleted_at IS NULL
             ORDER BY date_debut DESC, id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findPurchasableById(int $id): ?array
    {
        $produit = $this->findById($id);

        if ($produit === null) {
            return null;
        }

        if (($produit['statut'] ?? '') !== 'actif') {
            return null;
        }

        if (($produit['type'] ?? '') === 'billet') {
            if ($produit['evenement_id'] === null) {
                return null;
            }

            if (($produit['evenement_statut'] ?? '') !== 'publie') {
                return null;
            }

            if (!empty($produit['evenement_deleted_at'])) {
                return null;
            }
        }

        return $produit;
    }

    public function setStatut(int $id, string $statut, int $acteurId): array
    {
        if (!in_array($statut, self::STATUTS, true)) {
            return ['ok' => false, 'message' => 'Statut invalide.'];
        }

        $produit = $this->findById($id);

        if ($produit === null) {
            return ['ok' => false, 'message' => 'Produit introuvable.'];
        }

        $statement = $this->db->prepare(
            "UPDATE produits SET statut = ?, updated_at = datetime('now') WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$statut, $id]);

        $this->log($acteurId, $statut === 'actif' ? 'produit_activation' : 'produit_desactivation', $id, 'Statut produit: ' . $statut);

        return ['ok' => true, 'message' => $statut === 'actif' ? 'Produit activé.' : 'Produit désactivé.'];
    }

    public function softDelete(int $id, int $acteurId): array
    {
        $produit = $this->findById($id);

        if ($produit === null) {
            return ['ok' => false, 'message' => 'Produit introuvable.'];
        }

        $count = $this->db->prepare('SELECT COUNT(*) FROM lignes_commande WHERE produit_id = ?');
        $count->execute([$id]);
        $references = (int) $count->fetchColumn();

        if ($references > 0) {
            return ['ok' => false, 'message' => 'Ce produit est déjà référencé par des commandes. Désactivez-le plutôt que de le supprimer.'];
        }

        $statement = $this->db->prepare(
            "UPDATE produits SET deleted_at = datetime('now'), updated_at = datetime('now') WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$id]);

        $this->log($acteurId, 'produit_suppression', $id, 'Produit mis en corbeille.');

        return ['ok' => true, 'message' => 'Produit supprimé.'];
    }

    public function restore(int $id, int $acteurId): array
    {
        $produit = $this->findById($id, true);
        if ($produit === null || $produit['deleted_at'] === null) {
            return ['ok' => false, 'message' => 'Produit introuvable ou déjà actif.'];
        }

        $category = $this->db->prepare(
            'SELECT 1 FROM categories_services WHERE id = ? AND deleted_at IS NULL LIMIT 1'
        );
        $category->execute([$produit['categorie_id']]);
        if ($category->fetchColumn() === false) {
            return ['ok' => false, 'message' => 'Restaurez d’abord la catégorie liée à ce produit.'];
        }

        $duplicateName = $this->db->prepare(
            'SELECT 1 FROM produits WHERE categorie_id = ? AND nom = ? AND id <> ? LIMIT 1'
        );
        $duplicateName->execute([$produit['categorie_id'], $produit['nom'], $id]);
        if ($duplicateName->fetchColumn() !== false) {
            return ['ok' => false, 'message' => 'Un produit de cette catégorie porte déjà ce nom; renommez-le avant de restaurer celui-ci.'];
        }

        if (($produit['type'] ?? '') === 'billet') {
            $duplicateEvent = $this->db->prepare(
                "SELECT 1 FROM produits
                 WHERE evenement_id = ? AND type = 'billet' AND id <> ?
                 LIMIT 1"
            );
            $duplicateEvent->execute([$produit['evenement_id'], $id]);
            if ($duplicateEvent->fetchColumn() !== false) {
                return ['ok' => false, 'message' => 'Un billet est déjà associé à cet événement.'];
            }
        }

        $statement = $this->db->prepare(
            "UPDATE produits SET deleted_at = NULL, updated_at = datetime('now') WHERE id = ? AND deleted_at IS NOT NULL"
        );
        $statement->execute([$id]);

        if ($statement->rowCount() < 1) {
            return ['ok' => false, 'message' => 'Produit introuvable ou déjà actif.'];
        }

        $this->log($acteurId, 'produit_restauration', $id, 'Produit restauré.');

        return ['ok' => true, 'message' => 'Produit restauré.'];
    }

    private function log(int $auteurId, string $action, int $produitId, ?string $details = null): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO journaux (user_id, action, objet_type, objet_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$auteurId, $action, 'produit', $produitId, $details]);
    }

    private function validateCatalogData(array $data): ?string
    {
        $nom = trim((string) ($data['nom'] ?? ''));
        $categoryId = (int) ($data['categorie_id'] ?? 0);
        $type = (string) ($data['type'] ?? '');
        $price = $data['prix'] ?? null;
        $status = (string) ($data['statut'] ?? 'actif');
        $eventId = $data['evenement_id'] ?? null;

        if ($nom === '' || $categoryId < 1) {
            return 'Le nom et la catégorie du produit sont obligatoires.';
        }
        if (!in_array($type, self::TYPES, true) || !in_array($status, self::STATUTS, true)) {
            return 'Le type ou le statut du produit est invalide.';
        }
        if (!is_int($price) || $price < 0) {
            return 'Le prix doit être un nombre entier positif ou nul.';
        }

        $category = $this->db->prepare(
            'SELECT 1 FROM categories_services WHERE id = ? AND deleted_at IS NULL LIMIT 1'
        );
        $category->execute([$categoryId]);
        if ($category->fetchColumn() === false) {
            return 'La catégorie sélectionnée est introuvable.';
        }

        if ($type === 'service' && $eventId !== null) {
            return 'Un service ne peut pas être lié à un événement.';
        }
        if ($type === 'billet') {
            if (!is_int($eventId) || $eventId < 1) {
                return 'Un billet doit être lié à un événement.';
            }
            $event = $this->db->prepare(
                'SELECT 1 FROM evenements WHERE id = ? AND deleted_at IS NULL LIMIT 1'
            );
            $event->execute([$eventId]);
            if ($event->fetchColumn() === false) {
                return 'L’événement sélectionné est introuvable.';
            }
        }

        return null;
    }

    private function nullableText(mixed $value): ?string
    {
        $text = trim((string) $value);

        return $text === '' ? null : $text;
    }
}
