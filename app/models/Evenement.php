<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class Evenement
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Événements visibles par un étudiant, filtrés et paginés.
     *
     * Les brouillons et les événements supprimés sont toujours exclus.
     *
     * @param string $recherche Texte cherché dans le titre, la description et le lieu
     * @param string $statut    tous|publie|annule|termine
     * @param string $periode   toutes|avenir|passes
     * @param string $tri       prochain|recent
     *
     * @return array{items: array<int, array<string, mixed>>, total: int}
     */
    public function paginateVisible(
        string $recherche,
        string $statut,
        string $periode,
        string $tri,
        int $page,
        int $parPage
    ): array {
        $conditions = [
            "e.statut <> 'brouillon'",
            'e.deleted_at IS NULL',
        ];
        $params = [];

        if ($recherche !== '') {
            $conditions[] = '(e.titre LIKE :recherche_titre OR e.description LIKE :recherche_description OR e.lieu LIKE :recherche_lieu)';
            $motif = '%' . $recherche . '%';
            $params[':recherche_titre'] = $motif;
            $params[':recherche_description'] = $motif;
            $params[':recherche_lieu'] = $motif;
        }

        if ($statut !== 'tous') {
            $conditions[] = 'e.statut = :statut';
            $params[':statut'] = $statut;
        }

        if ($periode === 'avenir') {
            $conditions[] = "e.date_fin >= datetime('now')";
        } elseif ($periode === 'passes') {
            $conditions[] = "e.date_fin < datetime('now')";
        }

        $where = implode(' AND ', $conditions);

        if ($tri === 'recent') {
            $ordre = 'e.date_debut DESC, e.id DESC';
        } else {
            // « Prochain » : les événements à venir d'abord (du plus proche au plus
            // lointain), puis les événements passés du plus récent au plus ancien.
            $ordre = "(e.date_fin < datetime('now')) ASC,
                      CASE WHEN e.date_fin >= datetime('now') THEN e.date_debut END ASC,
                      CASE WHEN e.date_fin < datetime('now') THEN e.date_debut END DESC,
                      e.id ASC";
        }

        $count = $this->db->prepare('SELECT COUNT(*) FROM evenements e WHERE ' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $offset = max(0, ($page - 1) * $parPage);

        $statement = $this->db->prepare(
            'SELECT e.id, e.titre, e.description, e.date_debut, e.date_fin, e.lieu,
                    e.capacite, e.statut,
                    (SELECT COUNT(*) FROM inscriptions i WHERE i.evenement_id = e.id) AS inscrits
             FROM evenements e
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
     * Retourne un événement visible et son nombre d'inscriptions.
     *
     * @return array<string, mixed>|null
     */
    public function findVisibleById(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT e.id, e.titre, e.description, e.date_debut, e.date_fin, e.lieu,
                    e.createur_id,
                    e.capacite, e.statut,
                    (SELECT COUNT(*) FROM inscriptions i WHERE i.evenement_id = e.id) AS inscrits
             FROM evenements e
             WHERE e.id = :id
               AND e.statut <> 'brouillon'
               AND e.deleted_at IS NULL
             LIMIT 1"
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();

        $evenement = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($evenement) ? $evenement : null;
    }

    /**
     * Événements non supprimés créés par un responsable.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findByCreator(int $createurId): array
    {
        $statement = $this->db->prepare(
            'SELECT e.id, e.titre, e.description, e.date_debut, e.date_fin, e.lieu,
                    e.capacite, e.statut,
                    (SELECT COUNT(*) FROM inscriptions i WHERE i.evenement_id = e.id) AS inscrits
             FROM evenements e
             WHERE e.createur_id = :createur_id
               AND e.deleted_at IS NULL
             ORDER BY e.date_debut DESC, e.id DESC'
        );
        $statement->bindValue(':createur_id', $createurId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Événements supprimés créés par un responsable.
     *
     * @return array<int, array<string, mixed>>
     */
    public function findDeletedByCreator(int $createurId): array
    {
        $statement = $this->db->prepare(
            'SELECT e.id, e.titre, e.description, e.date_debut, e.date_fin, e.lieu,
                    e.capacite, e.statut, e.deleted_at,
                    (SELECT COUNT(*) FROM inscriptions i WHERE i.evenement_id = e.id) AS inscrits
             FROM evenements e
             WHERE e.createur_id = :createur_id
               AND e.deleted_at IS NOT NULL
             ORDER BY e.deleted_at DESC, e.id DESC'
        );
        $statement->bindValue(':createur_id', $createurId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retourne un événement actif appartenant à son créateur.
     *
     * @return array<string, mixed>|null
     */
    public function findManageableByCreator(int $id, int $createurId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, titre, description, date_debut, date_fin, lieu, capacite, statut
             FROM evenements
             WHERE id = :id
               AND createur_id = :createur_id
               AND deleted_at IS NULL
             LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':createur_id', $createurId, PDO::PARAM_INT);
        $statement->execute();

        $evenement = $statement->fetch(PDO::FETCH_ASSOC);

        return is_array($evenement) ? $evenement : null;
    }

    public function createByCreator(
        int $createurId,
        string $titre,
        string $description,
        string $dateDebut,
        string $dateFin,
        string $lieu,
        int $capacite,
        string $statut
    ): int {
        $statement = $this->db->prepare(
            "INSERT INTO evenements (
                 titre, description, date_debut, date_fin, lieu, capacite, statut, createur_id
             ) VALUES (
                 :titre, :description, :date_debut, :date_fin, :lieu, :capacite, :statut, :createur_id
             )"
        );
        $statement->bindValue(':titre', $titre, PDO::PARAM_STR);
        $statement->bindValue(':description', $description, PDO::PARAM_STR);
        $statement->bindValue(':date_debut', $dateDebut, PDO::PARAM_STR);
        $statement->bindValue(':date_fin', $dateFin, PDO::PARAM_STR);
        $statement->bindValue(':lieu', $lieu, PDO::PARAM_STR);
        $statement->bindValue(':capacite', $capacite, PDO::PARAM_INT);
        $statement->bindValue(':statut', $statut, PDO::PARAM_STR);
        $statement->bindValue(':createur_id', $createurId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $this->db->lastInsertId();
    }

    public function softDeleteByCreator(int $id, int $createurId): bool
    {
        $statement = $this->db->prepare(
            "UPDATE evenements
             SET deleted_at = datetime('now'),
                 updated_at = datetime('now')
             WHERE id = :id
               AND createur_id = :createur_id
               AND deleted_at IS NULL"
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':createur_id', $createurId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function restoreByCreator(int $id, int $createurId): bool
    {
        $statement = $this->db->prepare(
            "UPDATE evenements
             SET deleted_at = NULL,
                 updated_at = datetime('now')
             WHERE id = :id
               AND createur_id = :createur_id
               AND deleted_at IS NOT NULL"
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':createur_id', $createurId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    public function updateByCreator(
        int $id,
        int $createurId,
        string $titre,
        string $description,
        string $dateDebut,
        string $dateFin,
        string $lieu,
        int $capacite,
        string $statut
    ): bool {
        $statement = $this->db->prepare(
            "UPDATE evenements
             SET titre = :titre,
                 description = :description,
                 date_debut = :date_debut,
                 date_fin = :date_fin,
                 lieu = :lieu,
                 capacite = :capacite,
                 statut = :statut,
                 updated_at = datetime('now')
             WHERE id = :id
               AND createur_id = :createur_id
               AND deleted_at IS NULL"
        );
        $statement->bindValue(':titre', $titre, PDO::PARAM_STR);
        $statement->bindValue(':description', $description, PDO::PARAM_STR);
        $statement->bindValue(':date_debut', $dateDebut, PDO::PARAM_STR);
        $statement->bindValue(':date_fin', $dateFin, PDO::PARAM_STR);
        $statement->bindValue(':lieu', $lieu, PDO::PARAM_STR);
        $statement->bindValue(':capacite', $capacite, PDO::PARAM_INT);
        $statement->bindValue(':statut', $statut, PDO::PARAM_STR);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':createur_id', $createurId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->rowCount() > 0;
    }

    /**
     * Participants inscrits à un événement.
     *
     * @return array<int, array<string, mixed>>
     */
    public function participants(int $evenementId): array
    {
        $statement = $this->db->prepare(
            'SELECT users.prenom, users.nom, users.groupe, inscriptions.created_at
             FROM inscriptions
             INNER JOIN users ON users.id = inscriptions.user_id
             WHERE inscriptions.evenement_id = :evenement_id
             ORDER BY users.nom ASC, users.prenom ASC'
        );
        $statement->bindValue(':evenement_id', $evenementId, PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
