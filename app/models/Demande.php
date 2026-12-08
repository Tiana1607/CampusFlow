<?php

declare(strict_types=1);

namespace app\models;

use PDO;

class Demande
{
    public const TYPES = ['attestation', 'certificat', 'changement_groupe', 'autre'];

    public const STATUTS = ['en_attente', 'en_cours', 'acceptee', 'refusee'];

    public const TRIS = ['recent', 'ancien', 'objet', 'type', 'statut'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create(int $etudiantId, string $type, string $objet, string $description): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO demandes (type, objet, description, etudiant_id, statut)
             VALUES (:type, :objet, :description, :etudiant_id, 'en_attente')"
        );
        $statement->bindValue(':type', $type, PDO::PARAM_STR);
        $statement->bindValue(':objet', $objet, PDO::PARAM_STR);
        $statement->bindValue(':description', $description, PDO::PARAM_STR);
        $statement->bindValue(':etudiant_id', $etudiantId, PDO::PARAM_INT);
        $statement->execute();

        return (int) $this->db->lastInsertId();
    }

    /**
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function paginateForStudent(int $etudiantId, int $page, int $perPage): array
    {
        $count = $this->db->prepare(
            'SELECT COUNT(*)
             FROM demandes
             WHERE etudiant_id = :etudiant_id
               AND deleted_at IS NULL'
        );
        $count->bindValue(':etudiant_id', $etudiantId, PDO::PARAM_INT);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT d.id, d.type, d.objet, d.description, d.statut, d.created_at,
                    responsable.prenom AS responsable_prenom,
                    responsable.nom AS responsable_nom
             FROM demandes d
             LEFT JOIN users responsable ON responsable.id = d.responsable_id
             WHERE d.etudiant_id = :etudiant_id
               AND d.deleted_at IS NULL
             ORDER BY d.created_at DESC, d.id DESC
             LIMIT :limit OFFSET :offset'
        );
        $statement->bindValue(':etudiant_id', $etudiantId, PDO::PARAM_INT);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * @param array{recherche: string, statut: string, type: string, responsable_id: string, tri: string, page: int} $filters
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function paginateForResponsable(array $filters, int $perPage): array
    {
        $conditions = ['d.deleted_at IS NULL'];
        $params = [];

        if ($filters['recherche'] !== '') {
            $conditions[] = '(d.objet LIKE :objet OR d.description LIKE :description
                OR etudiant.nom LIKE :nom OR etudiant.prenom LIKE :prenom OR etudiant.email LIKE :email)';
            $query = '%' . $filters['recherche'] . '%';
            $params[':objet'] = $query;
            $params[':description'] = $query;
            $params[':nom'] = $query;
            $params[':prenom'] = $query;
            $params[':email'] = $query;
        }

        if (in_array($filters['statut'], self::STATUTS, true)) {
            $conditions[] = 'd.statut = :statut';
            $params[':statut'] = $filters['statut'];
        }

        if (in_array($filters['type'], self::TYPES, true)) {
            $conditions[] = 'd.type = :type';
            $params[':type'] = $filters['type'];
        }

        if ($filters['responsable_id'] === 'none') {
            $conditions[] = 'd.responsable_id IS NULL';
        } elseif (ctype_digit($filters['responsable_id']) && (int) $filters['responsable_id'] > 0) {
            $conditions[] = 'd.responsable_id = :responsable_id';
            $params[':responsable_id'] = (int) $filters['responsable_id'];
        }

        $where = implode(' AND ', $conditions);
        $sorts = [
            'recent' => 'd.created_at DESC, d.id DESC',
            'ancien' => 'd.created_at ASC, d.id ASC',
            'objet' => 'd.objet COLLATE NOCASE ASC, d.id ASC',
            'type' => 'd.type ASC, d.created_at DESC, d.id DESC',
            'statut' => 'd.statut ASC, d.created_at DESC, d.id DESC',
        ];
        $order = $sorts[$filters['tri']] ?? $sorts['recent'];

        $count = $this->db->prepare(
            'SELECT COUNT(*)
             FROM demandes d
             INNER JOIN users etudiant ON etudiant.id = d.etudiant_id
             WHERE ' . $where
        );
        $this->bindFilters($count, $params);
        $count->execute();
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, $filters['page']), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT d.id, d.type, d.objet, d.description, d.statut, d.motif,
                    d.responsable_id, d.created_at,
                    etudiant.prenom AS etudiant_prenom, etudiant.nom AS etudiant_nom,
                    responsable.prenom AS responsable_prenom, responsable.nom AS responsable_nom
             FROM demandes d
             INNER JOIN users etudiant ON etudiant.id = d.etudiant_id
             LEFT JOIN users responsable ON responsable.id = d.responsable_id
             WHERE ' . $where . '
             ORDER BY ' . $order . '
             LIMIT :limit OFFSET :offset'
        );
        $this->bindFilters($statement, $params);
        $statement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    /**
     * @return array<int, array{id: int, prenom: string, nom: string}>
     */
    public function responsables(): array
    {
        $statement = $this->db->query(
            "SELECT id, prenom, nom
             FROM users
             WHERE role = 'responsable'
               AND actif = 1
               AND deleted_at IS NULL
             ORDER BY nom COLLATE NOCASE ASC, prenom COLLATE NOCASE ASC"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function bindFilters(\PDOStatement $statement, array $params): void
    {
        foreach ($params as $name => $value) {
            $statement->bindValue(
                $name,
                $value,
                is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR
            );
        }
    }
}
