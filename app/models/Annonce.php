<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class Annonce
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Annonces publiées, filtrées et paginées.
     *
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function paginatePublished(string $recherche, string $tri, int $page, int $parPage): array
    {
        $conditions = [
            "statut = 'publie'",
            'published_at IS NOT NULL',
            'deleted_at IS NULL',
        ];
        $params = [];

        if ($recherche !== '') {
            $conditions[] = '(titre LIKE :recherche_titre OR contenu LIKE :recherche_contenu)';
            $motif = '%' . $recherche . '%';
            $params[':recherche_titre'] = $motif;
            $params[':recherche_contenu'] = $motif;
        }

        $where = implode(' AND ', $conditions);
        $ordre = $tri === 'ancien'
            ? 'published_at ASC, id ASC'
            : 'published_at DESC, id DESC';

        $count = $this->db->prepare('SELECT COUNT(*) FROM annonces WHERE ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = max(0, ($page - 1) * $parPage);

        $statement = $this->db->prepare(
            'SELECT id, titre, contenu, published_at
             FROM annonces
             WHERE ' . $where . '
             ORDER BY ' . $ordre . '
             LIMIT :limite OFFSET :decalage'
        );

        foreach ($params as $nom => $valeur) {
            $statement->bindValue($nom, $valeur, PDO::PARAM_STR);
        }

        $statement->bindValue(':limite', $parPage, PDO::PARAM_INT);
        $statement->bindValue(':decalage', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    /**
     * Retourne le détail d'une annonce publiée et son auteur.
     *
     * @return array<string, mixed>|null
     */
    public function findPublishedById(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT annonces.id, annonces.titre, annonces.contenu, annonces.published_at,
                    users.prenom AS auteur_prenom, users.nom AS auteur_nom
             FROM annonces
             INNER JOIN users ON users.id = annonces.auteur_id
             WHERE annonces.id = :id
               AND annonces.statut = 'publie'
               AND annonces.published_at IS NOT NULL
               AND annonces.deleted_at IS NULL
             LIMIT 1"
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $annonce = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($annonce) ? $annonce : null;
    }

    /**
     * Annonces non supprimées d'un auteur, pour l'espace de gestion.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findByAuthor(int $auteurId): array
    {
        $statement = $this->db->prepare(
            'SELECT id, titre, statut, published_at, created_at, updated_at
             FROM annonces
             WHERE auteur_id = :auteur_id
               AND deleted_at IS NULL
             ORDER BY created_at DESC, id DESC'
        );
        $statement->bindValue(':auteur_id', $auteurId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne une annonce non supprimée appartenant à son auteur.
     *
     * @return array<string, mixed>|null
     */
    public function findByAuthorAndId(int $auteurId, int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, titre, contenu, statut, published_at
             FROM annonces
             WHERE auteur_id = :auteur_id
               AND id = :id
               AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->bindValue(':auteur_id', $auteurId, PDO::PARAM_INT);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $annonce = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($annonce) ? $annonce : null;
    }

    /**
     * Annonces supprimées d'un auteur, pour sa corbeille.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findDeletedByAuthor(int $auteurId): array
    {
        $statement = $this->db->prepare(
            'SELECT id, titre, statut, published_at, deleted_at
             FROM annonces
             WHERE auteur_id = :auteur_id
               AND deleted_at IS NOT NULL
             ORDER BY deleted_at DESC, id DESC'
        );
        $statement->bindValue(':auteur_id', $auteurId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne une annonce supprimée appartenant à son auteur.
     *
     * @return array<string, mixed>|null
     */
    public function findDeletedByAuthorAndId(int $auteurId, int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id
             FROM annonces
             WHERE auteur_id = :auteur_id
               AND id = :id
               AND deleted_at IS NOT NULL
             LIMIT 1'
        );
        $statement->bindValue(':auteur_id', $auteurId, PDO::PARAM_INT);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $annonce = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($annonce) ? $annonce : null;
    }

    public function create(int $auteurId, string $titre, string $contenu, string $statut): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO annonces (titre, contenu, auteur_id, statut, published_at)
             VALUES (:titre, :contenu, :auteur_id, :statut,
                     CASE WHEN :est_publie = 1 THEN datetime('now') ELSE NULL END)"
        );
        $statement->bindValue(':titre', $titre, PDO::PARAM_STR);
        $statement->bindValue(':contenu', $contenu, PDO::PARAM_STR);
        $statement->bindValue(':auteur_id', $auteurId, PDO::PARAM_INT);
        $statement->bindValue(':statut', $statut, PDO::PARAM_STR);
        $statement->bindValue(':est_publie', $statut === 'publie' ? 1 : 0, PDO::PARAM_INT);
        $statement->execute();

        return (int) $this->db->lastInsertId();
    }

    public function updateByAuthor(
        int $auteurId,
        int $id,
        string $titre,
        string $contenu,
        string $statut
    ): bool {
        $statement = $this->db->prepare(
            "UPDATE annonces
             SET titre = :titre,
                 contenu = :contenu,
                 statut = :statut,
                 published_at = CASE
                     WHEN :est_publie = 1 THEN COALESCE(published_at, datetime('now'))
                     ELSE NULL
                 END,
                 updated_at = datetime('now')
             WHERE auteur_id = :auteur_id
               AND id = :id
               AND deleted_at IS NULL"
        );
        $statement->bindValue(':titre', $titre, PDO::PARAM_STR);
        $statement->bindValue(':contenu', $contenu, PDO::PARAM_STR);
        $statement->bindValue(':statut', $statut, PDO::PARAM_STR);
        $statement->bindValue(':est_publie', $statut === 'publie' ? 1 : 0, PDO::PARAM_INT);
        $statement->bindValue(':auteur_id', $auteurId, PDO::PARAM_INT);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function softDeleteByAuthor(int $auteurId, int $id): bool
    {
        $statement = $this->db->prepare(
            "UPDATE annonces
             SET deleted_at = datetime('now'),
                 updated_at = datetime('now')
             WHERE auteur_id = :auteur_id
               AND id = :id
               AND deleted_at IS NULL"
        );
        $statement->bindValue(':auteur_id', $auteurId, PDO::PARAM_INT);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function restoreByAuthor(int $auteurId, int $id): bool
    {
        $statement = $this->db->prepare(
            "UPDATE annonces
             SET deleted_at = NULL,
                 updated_at = datetime('now')
             WHERE auteur_id = :auteur_id
               AND id = :id
               AND deleted_at IS NOT NULL"
        );
        $statement->bindValue(':auteur_id', $auteurId, PDO::PARAM_INT);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }
}