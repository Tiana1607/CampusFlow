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
}