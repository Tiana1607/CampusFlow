<?php
namespace app\models;

use PDO;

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
            $orderBy = 'p.nom ASC, p.id DESC';
        } elseif ($tri === 'prix_asc') {
            $orderBy = 'p.prix ASC, p.nom ASC';
        } elseif ($tri === 'prix_desc') {
            $orderBy = 'p.prix DESC, p.nom ASC';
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
            "SELECT id, nom FROM categories_services WHERE deleted_at IS NULL AND statut = 'actif' ORDER BY nom ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function evenementsDisponibles(): array
    {
        return $this->db->query(
            "SELECT e.id, e.titre, e.date_debut, e.date_fin, e.capacite, e.lieu
             FROM evenements e
             WHERE e.deleted_at IS NULL
               AND e.statut = 'publie'
             ORDER BY e.date_debut DESC, e.id DESC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(array $data): array
    {
        $errors = $this->validate($data);
        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors, 'id' => null];
        }

        $statement = $this->db->prepare(
            'INSERT INTO produits (categorie_id, nom, description, type, evenement_id, prix, statut)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([
            (int) $data['categorie_id'],
            trim((string) $data['nom']),
            $this->nullableString($data['description'] ?? null),
            (string) $data['type'],
            ((string) $data['type'] === 'billet') ? (int) $data['evenement_id'] : null,
            (int) $data['prix'],
            (string) ($data['statut'] ?? 'actif'),
        ]);

        $id = (int) $this->db->lastInsertId();
        $this->log((int) ($data['acteur_id'] ?? 0), 'produit_creation', $id, 'Produit créé.');

        return ['ok' => true, 'errors' => [], 'id' => $id];
    }

    public function update(int $id, array $data): array
    {
        $existing = $this->findById($id);
        if ($existing === null) {
            return ['ok' => false, 'errors' => ['global' => 'Produit introuvable.']];
        }

        $errors = $this->validate($data, $id);
        if (!empty($errors)) {
            return ['ok' => false, 'errors' => $errors];
        }

        $statement = $this->db->prepare(
            "UPDATE produits
             SET categorie_id = ?, nom = ?, description = ?, type = ?, evenement_id = ?, prix = ?, statut = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([
            (int) $data['categorie_id'],
            trim((string) $data['nom']),
            $this->nullableString($data['description'] ?? null),
            (string) $data['type'],
            ((string) $data['type'] === 'billet') ? (int) $data['evenement_id'] : null,
            (int) $data['prix'],
            (string) ($data['statut'] ?? 'actif'),
            $id,
        ]);

        $this->log((int) ($data['acteur_id'] ?? 0), 'produit_modification', $id, 'Produit modifié.');

        return ['ok' => true, 'errors' => []];
    }

    public function validate(array $data, ?int $ignoreId = null): array
    {
        $errors = [];
        $nom = trim((string) ($data['nom'] ?? ''));
        $type = (string) ($data['type'] ?? '');
        $statut = (string) ($data['statut'] ?? 'actif');
        $categorieId = (int) ($data['categorie_id'] ?? 0);
        $prixRaw = $data['prix'] ?? '';
        $evenementId = (int) ($data['evenement_id'] ?? 0);

        if ($nom === '' || mb_strlen($nom) > 120) {
            $errors['nom'] = 'Le nom est requis (120 caractères maximum).';
        }
        if (!in_array($type, self::TYPES, true)) {
            $errors['type'] = 'Le type de produit est invalide.';
        }
        if (!in_array($statut, self::STATUTS, true)) {
            $errors['statut'] = 'Le statut est invalide.';
        }
        if ($categorieId <= 0 || !$this->categoryExists($categorieId)) {
            $errors['categorie_id'] = 'La catégorie est invalide.';
        }
        if ($prixRaw === '' || !is_numeric((string) $prixRaw) || (int) $prixRaw != $prixRaw || (int) $prixRaw < 0) {
            $errors['prix'] = 'Le prix doit être un entier positif ou nul (MGA).';
        }
        if ($type === 'billet') {
            if ($evenementId <= 0 || !$this->eventExists($evenementId)) {
                $errors['evenement_id'] = 'Un billet doit être lié à un événement existant.';
            } elseif ($this->eventHasOtherBillet($evenementId, $ignoreId)) {
                $errors['evenement_id'] = 'Cet événement a déjà un billet associé.';
            }
        }

        return $errors;
    }

    private function categoryExists(int $id): bool
    {
        $statement = $this->db->prepare("SELECT 1 FROM categories_services WHERE id = ? AND deleted_at IS NULL LIMIT 1");
        $statement->execute([$id]);
        return $statement->fetchColumn() !== false;
    }

    private function eventExists(int $id): bool
    {
        $statement = $this->db->prepare("SELECT 1 FROM evenements WHERE id = ? AND deleted_at IS NULL LIMIT 1");
        $statement->execute([$id]);
        return $statement->fetchColumn() !== false;
    }

    private function eventHasOtherBillet(int $eventId, ?int $ignoreId): bool
    {
        $sql = "SELECT 1 FROM produits WHERE evenement_id = ? AND type = 'billet' AND deleted_at IS NULL";
        $params = [$eventId];
        if ($ignoreId !== null) {
            $sql .= ' AND id <> ?';
            $params[] = $ignoreId;
        }
        $sql .= ' LIMIT 1';
        $statement = $this->db->prepare($sql);
        $statement->execute($params);
        return $statement->fetchColumn() !== false;
    }

    private function nullableString(mixed $value): ?string
    {
        $value = trim((string) ($value ?? ''));
        return $value === '' ? null : $value;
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
}
