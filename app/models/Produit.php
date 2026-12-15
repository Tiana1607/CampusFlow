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
