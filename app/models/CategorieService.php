<?php
namespace app\models;

use PDO;
use PDOException;

class CategorieService
{
    public const STATUTS = ['actif', 'inactif'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->exec('PRAGMA foreign_keys = ON');
    }

    public function findById(int $id, bool $withDeleted = false): ?array
    {
        $sql = 'SELECT id, nom, description, statut, created_at, updated_at, deleted_at
                FROM categories_services
                WHERE id = ?';

        if (!$withDeleted) {
            $sql .= ' AND deleted_at IS NULL';
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);
        $statement->execute([$id]);
        $categorie = $statement->fetch(PDO::FETCH_ASSOC);

        return $categorie === false ? null : $categorie;
    }

    public function listForAdmin(bool $corbeille = false): array
    {
        $condition = $corbeille ? 'IS NOT NULL' : 'IS NULL';
        $statement = $this->db->query(
            "SELECT c.id, c.nom, c.description, c.statut, c.created_at, c.updated_at, c.deleted_at,
                    (SELECT COUNT(*) FROM produits p
                     WHERE p.categorie_id = c.id AND p.deleted_at IS NULL) AS produits
             FROM categories_services c
             WHERE c.deleted_at {$condition}
             ORDER BY c.nom COLLATE NOCASE, c.id"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(string $nom, ?string $description, int $acteurId): array
    {
        $nom = trim($nom);
        $description = trim((string) $description);
        if ($nom === '') {
            return ['ok' => false, 'message' => 'Le nom de la catégorie est obligatoire.'];
        }

        try {
            $statement = $this->db->prepare(
                "INSERT INTO categories_services (nom, description, statut)
                 VALUES (?, ?, 'actif')"
            );
            $statement->execute([$nom, $description !== '' ? $description : null]);
        } catch (PDOException $exception) {
            if (str_contains($exception->getMessage(), 'UNIQUE constraint failed: categories_services.nom')) {
                return ['ok' => false, 'message' => 'Une catégorie porte déjà ce nom.'];
            }

            throw $exception;
        }

        $id = (int) $this->db->lastInsertId();
        $this->log($acteurId, 'categorie_creation', $id, 'Catégorie créée.');

        return ['ok' => true, 'id' => $id, 'message' => 'Catégorie créée.'];
    }

    public function update(int $id, string $nom, ?string $description, int $acteurId): array
    {
        $nom = trim($nom);
        $description = trim((string) $description);
        if ($nom === '') {
            return ['ok' => false, 'message' => 'Le nom de la catégorie est obligatoire.'];
        }
        if ($this->findById($id) === null) {
            return ['ok' => false, 'message' => 'Catégorie introuvable.'];
        }

        try {
            $statement = $this->db->prepare(
                "UPDATE categories_services
                 SET nom = ?, description = ?, updated_at = datetime('now')
                 WHERE id = ? AND deleted_at IS NULL"
            );
            $statement->execute([$nom, $description !== '' ? $description : null, $id]);
        } catch (PDOException $exception) {
            if (str_contains($exception->getMessage(), 'UNIQUE constraint failed: categories_services.nom')) {
                return ['ok' => false, 'message' => 'Une catégorie porte déjà ce nom.'];
            }

            throw $exception;
        }

        $this->log($acteurId, 'categorie_modification', $id, 'Catégorie modifiée.');

        return ['ok' => true, 'message' => 'Catégorie modifiée.'];
    }

    public function setStatut(int $id, string $statut, int $acteurId): array
    {
        if (!in_array($statut, self::STATUTS, true)) {
            return ['ok' => false, 'message' => 'Statut invalide.'];
        }

        $categorie = $this->findById($id);

        if ($categorie === null) {
            return ['ok' => false, 'message' => 'Catégorie introuvable.'];
        }

        $statement = $this->db->prepare(
            "UPDATE categories_services SET statut = ?, updated_at = datetime('now') WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$statut, $id]);

        $this->log($acteurId, $statut === 'actif' ? 'categorie_activation' : 'categorie_desactivation', $id, 'Statut catégorie: ' . $statut);

        return ['ok' => true, 'message' => $statut === 'actif' ? 'Catégorie activée.' : 'Catégorie désactivée.'];
    }

    public function softDelete(int $id, int $acteurId): array
    {
        $categorie = $this->findById($id);

        if ($categorie === null) {
            return ['ok' => false, 'message' => 'Catégorie introuvable.'];
        }

        $count = $this->db->prepare('SELECT COUNT(*) FROM produits WHERE categorie_id = ? AND deleted_at IS NULL');
        $count->execute([$id]);

        if ((int) $count->fetchColumn() > 0) {
            return ['ok' => false, 'message' => 'Cette catégorie contient encore des produits. Désactivez-la ou réaffectez les produits avant suppression.'];
        }

        $statement = $this->db->prepare(
            "UPDATE categories_services SET deleted_at = datetime('now'), updated_at = datetime('now') WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$id]);

        $this->log($acteurId, 'categorie_suppression', $id, 'Catégorie mise en corbeille.');

        return ['ok' => true, 'message' => 'Catégorie supprimée.'];
    }

    public function restore(int $id, int $acteurId): array
    {
        $categorie = $this->findById($id, true);
        if ($categorie === null || $categorie['deleted_at'] === null) {
            return ['ok' => false, 'message' => 'Catégorie introuvable ou déjà active.'];
        }

        $duplicate = $this->db->prepare(
            'SELECT 1 FROM categories_services WHERE nom = ? AND id <> ? LIMIT 1'
        );
        $duplicate->execute([$categorie['nom'], $id]);
        if ($duplicate->fetchColumn() !== false) {
            return ['ok' => false, 'message' => 'Une catégorie porte déjà ce nom; renommez-la avant de restaurer celle-ci.'];
        }

        $statement = $this->db->prepare(
            "UPDATE categories_services SET deleted_at = NULL, updated_at = datetime('now') WHERE id = ? AND deleted_at IS NOT NULL"
        );
        $statement->execute([$id]);

        if ($statement->rowCount() < 1) {
            return ['ok' => false, 'message' => 'Catégorie introuvable ou déjà active.'];
        }

        $this->log($acteurId, 'categorie_restauration', $id, 'Catégorie restaurée.');

        return ['ok' => true, 'message' => 'Catégorie restaurée.'];
    }

    private function log(int $auteurId, string $action, int $categorieId, ?string $details = null): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO journaux (user_id, action, objet_type, objet_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );
        $statement->execute([$auteurId, $action, 'categorie_service', $categorieId, $details]);
    }
}
