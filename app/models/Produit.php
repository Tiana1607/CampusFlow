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
}
