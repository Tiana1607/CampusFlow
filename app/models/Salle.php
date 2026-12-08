<?php
namespace app\models;

use PDO;

class Salle
{
    public const STATUTS = ['disponible', 'indisponible', 'maintenance'];
    public const SORTS = ['nom', 'batiment', 'capacite', 'statut', 'created_at'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function paginate(array $filters, int $perPage = 10): array
    {
        $where = ['deleted_at IS NULL'];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $where[] = 'nom LIKE ?';
            $params[] = '%' . $q . '%';
        }

        $batiment = trim((string) ($filters['batiment'] ?? ''));

        if ($batiment !== '') {
            $where[] = 'batiment = ?';
            $params[] = $batiment;
        }

        $statut = (string) ($filters['statut'] ?? '');

        if (in_array($statut, self::STATUTS, true)) {
            $where[] = 'statut = ?';
            $params[] = $statut;
        }

        $sort = (string) ($filters['tri'] ?? 'nom');

        if (!in_array($sort, self::SORTS, true)) {
            $sort = 'nom';
        }

        $order = strtolower((string) ($filters['ordre'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $count = $this->db->prepare('SELECT COUNT(*) FROM salles ' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($filters['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT id, nom, batiment, capacite, statut, created_at
             FROM salles ' . $whereSql . '
             ORDER BY ' . $sort . ' ' . $order . ', id ASC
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

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, batiment, capacite, statut, created_at, updated_at
             FROM salles
             WHERE id = ? AND deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([$id]);

        $salle = $statement->fetch(PDO::FETCH_ASSOC);

        return $salle === false ? null : $salle;
    }

    public function create(string $nom, string $batiment, int $capacite, string $statut): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO salles (nom, batiment, capacite, statut)
             VALUES (?, ?, ?, ?)'
        );

        $statement->execute([$nom, $batiment, $capacite, $statut]);

        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, string $nom, string $batiment, int $capacite, string $statut): void
    {
        $statement = $this->db->prepare(
            'UPDATE salles
             SET nom = ?, batiment = ?, capacite = ?, statut = ?, updated_at = datetime(\'now\')
             WHERE id = ? AND deleted_at IS NULL'
        );

        $statement->execute([$nom, $batiment, $capacite, $statut, $id]);
    }

    public function softDelete(int $id): void
    {
        $statement = $this->db->prepare(
            'UPDATE salles
             SET deleted_at = datetime(\'now\'), updated_at = datetime(\'now\')
             WHERE id = ? AND deleted_at IS NULL'
        );

        $statement->execute([$id]);
    }

    public function buildings(): array
    {
        $statement = $this->db->query(
            'SELECT DISTINCT batiment
             FROM salles
             WHERE deleted_at IS NULL
             ORDER BY batiment ASC'
        );

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    public function coursesForSalle(int $id): array
    {
        $statement = $this->db->prepare(
            'SELECT id, intitule, date, heure_debut, heure_fin, groupe
             FROM cours
             WHERE salle_id = ? AND deleted_at IS NULL AND date >= date(\'now\')
             ORDER BY date ASC, heure_debut ASC
             LIMIT 20'
        );

        $statement->execute([$id]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function signalementsForSalle(int $id): array
    {
        $statement = $this->db->prepare(
            'SELECT s.id, s.titre, s.priorite, s.statut, s.created_at,
                    u.prenom, u.nom
             FROM signalements s
             JOIN users u ON u.id = s.auteur_id
             WHERE s.salle_id = ? AND s.deleted_at IS NULL
             ORDER BY s.created_at DESC
             LIMIT 20'
        );

        $statement->execute([$id]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}