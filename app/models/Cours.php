<?php
namespace app\models;

use PDO;

class Cours
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function paginate(array $filters, int $perPage = 12): array
    {
        $where = [];
        $params = [];
        $corbeille = !empty($filters['corbeille']);

        $where[] = $corbeille ? 'c.deleted_at IS NOT NULL' : 'c.deleted_at IS NULL';

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $where[] = '(c.intitule LIKE ? OR c.groupe LIKE ? OR s.nom LIKE ? OR c.infos LIKE ?)';
            $motif = '%' . $q . '%';
            $params[] = $motif;
            $params[] = $motif;
            $params[] = $motif;
            $params[] = $motif;
        }

        $groupe = trim((string) ($filters['groupe'] ?? ''));

        if ($groupe !== '') {
            $where[] = 'c.groupe = ?';
            $params[] = $groupe;
        }

        $salleId = (int) ($filters['salle_id'] ?? 0);

        if ($salleId > 0) {
            $where[] = 'c.salle_id = ?';
            $params[] = $salleId;
        }

        $date = trim((string) ($filters['date'] ?? ''));

        if ($date !== '') {
            $where[] = 'c.date = ?';
            $params[] = $date;
        }

        $from = trim((string) ($filters['from'] ?? ''));
        $to = trim((string) ($filters['to'] ?? ''));

        if ($from !== '' && $to !== '') {
            $where[] = 'c.date BETWEEN ? AND ?';
            $params[] = $from;
            $params[] = $to;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $fromSql = 'FROM cours c LEFT JOIN salles s ON s.id = c.salle_id ';

        $count = $this->db->prepare('SELECT COUNT(*) ' . $fromSql . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($filters['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT c.id, c.intitule, c.date, c.heure_debut, c.heure_fin, c.salle_id,
                    c.groupe, c.infos, c.deleted_at,
                    s.nom AS salle_nom, s.batiment AS salle_batiment '
            . $fromSql . $whereSql . '
             ORDER BY c.date ASC, c.heure_debut ASC, c.id ASC
             LIMIT ? OFFSET ?'
        );

        $position = 1;

        foreach ($params as $param) {
            $statement->bindValue($position++, (string) $param, PDO::PARAM_STR);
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

    public function forGroup(string $groupe, ?string $from = null, ?string $to = null): array
    {
        $sql = 'SELECT c.id, c.intitule, c.date, c.heure_debut, c.heure_fin, c.salle_id,
                       c.groupe, c.infos, s.nom AS salle_nom, s.batiment AS salle_batiment
                FROM cours c
                LEFT JOIN salles s ON s.id = c.salle_id
                WHERE c.groupe = ? AND c.deleted_at IS NULL';
        $params = [$groupe];

        if ($from !== null && $to !== null) {
            $sql .= ' AND c.date BETWEEN ? AND ?';
            $params[] = $from;
            $params[] = $to;
        }

        $sql .= ' ORDER BY c.date ASC, c.heure_debut ASC, c.id ASC';

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function upcomingForGroup(string $groupe, int $limit = 5): array
    {
        $statement = $this->db->prepare(
            "SELECT c.id, c.intitule, c.date, c.heure_debut, c.heure_fin, c.salle_id,
                    c.groupe, c.infos, s.nom AS salle_nom, s.batiment AS salle_batiment
             FROM cours c
             LEFT JOIN salles s ON s.id = c.salle_id
             WHERE c.groupe = ?
               AND c.deleted_at IS NULL
               AND c.date >= date('now')
             ORDER BY c.date ASC, c.heure_debut ASC, c.id ASC
             LIMIT ?"
        );
        $statement->bindValue(1, $groupe, PDO::PARAM_STR);
        $statement->bindValue(2, max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function upcoming(int $limit = 5): array
    {
        $statement = $this->db->prepare(
            "SELECT c.id, c.intitule, c.date, c.heure_debut, c.heure_fin, c.salle_id,
                    c.groupe, c.infos, s.nom AS salle_nom, s.batiment AS salle_batiment
             FROM cours c
             LEFT JOIN salles s ON s.id = c.salle_id
             WHERE c.deleted_at IS NULL
               AND c.date >= date('now')
             ORDER BY c.date ASC, c.heure_debut ASC, c.id ASC
             LIMIT ?"
        );
        $statement->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function findById(int $id, bool $withDeleted = false): ?array
    {
        $sql = 'SELECT c.id, c.intitule, c.date, c.heure_debut, c.heure_fin, c.salle_id,
                       c.groupe, c.infos, c.created_at, c.updated_at, c.deleted_at,
                       s.nom AS salle_nom, s.batiment AS salle_batiment
                FROM cours c
                LEFT JOIN salles s ON s.id = c.salle_id
                WHERE c.id = ?';

        if (!$withDeleted) {
            $sql .= ' AND c.deleted_at IS NULL';
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);
        $statement->execute([$id]);

        $cours = $statement->fetch(PDO::FETCH_ASSOC);

        return $cours === false ? null : $cours;
    }

    public function create(
        string $intitule,
        string $date,
        string $heureDebut,
        string $heureFin,
        ?int $salleId,
        string $groupe,
        ?string $infos
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO cours (intitule, date, heure_debut, heure_fin, salle_id, groupe, infos)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $statement->execute([$intitule, $date, $heureDebut, $heureFin, $salleId, $groupe, $infos]);

        return (int) $this->db->lastInsertId();
    }

    public function update(
        int $id,
        string $intitule,
        string $date,
        string $heureDebut,
        string $heureFin,
        ?int $salleId,
        string $groupe,
        ?string $infos
    ): void {
        $statement = $this->db->prepare(
            "UPDATE cours
             SET intitule = ?, date = ?, heure_debut = ?, heure_fin = ?, salle_id = ?,
                 groupe = ?, infos = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$intitule, $date, $heureDebut, $heureFin, $salleId, $groupe, $infos, $id]);
    }

    public function softDelete(int $id): bool
    {
        $statement = $this->db->prepare(
            "UPDATE cours
             SET deleted_at = datetime('now'), updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );
        $statement->execute([$id]);

        return $statement->rowCount() > 0;
    }

    public function restore(int $id): bool
    {
        $statement = $this->db->prepare(
            "UPDATE cours
             SET deleted_at = NULL, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NOT NULL"
        );
        $statement->execute([$id]);

        return $statement->rowCount() > 0;
    }

    public function groups(): array
    {
        $statement = $this->db->query(
            'SELECT DISTINCT groupe
             FROM cours
             WHERE deleted_at IS NULL AND groupe <> \'\'
             ORDER BY groupe ASC'
        );

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    public function countUpcomingForGroup(string $groupe): int
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*)
             FROM cours
             WHERE groupe = ? AND deleted_at IS NULL AND date >= date('now')"
        );
        $statement->execute([$groupe]);

        return (int) $statement->fetchColumn();
    }

    public function countUpcoming(): int
    {
        $statement = $this->db->query(
            "SELECT COUNT(*)
             FROM cours
             WHERE deleted_at IS NULL AND date >= date('now')"
        );

        return (int) $statement->fetchColumn();
    }
}
