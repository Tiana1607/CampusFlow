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
        return $this->transaction(function () use ($etudiantId, $type, $objet, $description): int {
            $statement = $this->db->prepare(
                "INSERT INTO demandes (type, objet, description, etudiant_id, statut)
                 VALUES (:type, :objet, :description, :etudiant_id, 'en_attente')"
            );
            $statement->bindValue(':type', $type, PDO::PARAM_STR);
            $statement->bindValue(':objet', $objet, PDO::PARAM_STR);
            $statement->bindValue(':description', $description, PDO::PARAM_STR);
            $statement->bindValue(':etudiant_id', $etudiantId, PDO::PARAM_INT);
            $statement->execute();

            $id = (int) $this->db->lastInsertId();
            $this->recordHistory($id, null, 'en_attente', $etudiantId, 'Demande soumise.');

            return $id;
        });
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
     * @param array{recherche: string, statut: string, type: string, responsable_id: string, tri: string, page: int, mode?: string} $filters
     *
     * @return array{items: array<int, array<string, mixed>>, total: int, page: int, pages: int}
     */
    public function paginateForResponsable(array $filters, int $perPage, bool $corbeille = false): array
    {
        $conditions = [$corbeille ? 'd.deleted_at IS NOT NULL' : 'd.deleted_at IS NULL'];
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

    public function findById(int $id, bool $includeDeleted = false): ?array
    {
        $deletedCondition = $includeDeleted ? '' : 'AND d.deleted_at IS NULL';
        $statement = $this->db->prepare(
            'SELECT d.id, d.type, d.objet, d.description, d.etudiant_id, d.responsable_id,
                    d.statut, d.motif, d.created_at, d.updated_at, d.deleted_at,
                    etudiant.prenom AS etudiant_prenom, etudiant.nom AS etudiant_nom,
                    etudiant.email AS etudiant_email,
                    responsable.prenom AS responsable_prenom, responsable.nom AS responsable_nom
             FROM demandes d
             INNER JOIN users etudiant ON etudiant.id = d.etudiant_id
             LEFT JOIN users responsable ON responsable.id = d.responsable_id
             WHERE d.id = :id ' . $deletedCondition . '
             LIMIT 1'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $demande = $statement->fetch(PDO::FETCH_ASSOC);

        return $demande === false ? null : $demande;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function historyForDemande(int $id): array
    {
        $statement = $this->db->prepare(
            'SELECT h.id, h.ancien_statut, h.nouveau_statut, h.commentaire, h.created_at,
                    auteur.prenom AS auteur_prenom, auteur.nom AS auteur_nom
             FROM historique h
             INNER JOIN users auteur ON auteur.id = h.auteur_id
             WHERE h.objet_type = \'demande\' AND h.objet_id = :id
             ORDER BY h.created_at ASC, h.id ASC'
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $history = $statement->fetchAll(PDO::FETCH_ASSOC);

        $hasCreation = false;

        foreach ($history as $entry) {
            if ($entry['ancien_statut'] === null) {
                $hasCreation = true;
                break;
            }
        }

        if (!$hasCreation) {
            $demande = $this->findById($id, true);

            if ($demande !== null) {
                $createdAt = (string) $demande['created_at'];

                if ($history !== [] && strcmp($createdAt, (string) $history[0]['created_at']) > 0) {
                    $createdAt = (string) $history[0]['created_at'];
                }

                $history[] = [
                    'id' => 0,
                    'ancien_statut' => null,
                    'nouveau_statut' => 'en_attente',
                    'commentaire' => 'Demande soumise. Historique initial reconstitué.',
                    'created_at' => $createdAt,
                    'auteur_prenom' => $demande['etudiant_prenom'],
                    'auteur_nom' => $demande['etudiant_nom'],
                ];

                usort($history, static function (array $first, array $second): int {
                    $dateOrder = strcmp((string) $first['created_at'], (string) $second['created_at']);

                    return $dateOrder !== 0 ? $dateOrder : ((int) $first['id'] <=> (int) $second['id']);
                });
            }
        }

        return $history;
    }

    public function assignToResponsable(int $id, int $responsableId, int $auteurId): ?bool
    {
        return $this->transaction(function () use ($id, $responsableId, $auteurId): ?bool {
            $demande = $this->findById($id);
            $responsable = $this->activeResponsable($responsableId);

            if ($demande === null || $responsable === null) {
                return null;
            }

            if ((int) ($demande['responsable_id'] ?? 0) === $responsableId) {
                return false;
            }

            $statement = $this->db->prepare(
                "UPDATE demandes
                 SET responsable_id = :responsable_id, updated_at = datetime('now')
                 WHERE id = :id AND deleted_at IS NULL"
            );
            $statement->bindValue(':responsable_id', $responsableId, PDO::PARAM_INT);
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->execute();

            if ($statement->rowCount() !== 1) {
                return null;
            }

            $this->recordHistory(
                $id,
                (string) $demande['statut'],
                (string) $demande['statut'],
                $auteurId,
                'Demande affectée à ' . $responsable['prenom'] . ' ' . $responsable['nom'] . '.'
            );

            return true;
        });
    }

    /**
     * @return array{changed: bool, etudiant_id: int, objet: string}|null
     */
    public function changeStatus(int $id, string $statut, int $auteurId, ?string $motif = null): ?array
    {
        if (!in_array($statut, self::STATUTS, true)) {
            return null;
        }

        $demande = $this->findById($id);

        if ($demande === null) {
            return null;
        }

        $ancienStatut = (string) $demande['statut'];

        if ($ancienStatut === $statut) {
            return [
                'changed' => false,
                'etudiant_id' => (int) $demande['etudiant_id'],
                'objet' => (string) $demande['objet'],
            ];
        }

        $statement = $this->db->prepare(
            "UPDATE demandes
             SET statut = :statut, motif = :motif, updated_at = datetime('now')
             WHERE id = :id AND deleted_at IS NULL AND statut = :ancien_statut"
        );
        $statement->bindValue(':statut', $statut, PDO::PARAM_STR);
        $statement->bindValue(':motif', $statut === 'refusee' ? $motif : null, $statut === 'refusee' ? PDO::PARAM_STR : PDO::PARAM_NULL);
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->bindValue(':ancien_statut', $ancienStatut, PDO::PARAM_STR);
        $statement->execute();

        if ($statement->rowCount() !== 1) {
            return null;
        }

        $this->recordHistory($id, $ancienStatut, $statut, $auteurId, $motif);

        return [
            'changed' => true,
            'etudiant_id' => (int) $demande['etudiant_id'],
            'objet' => (string) $demande['objet'],
        ];
    }

    public function softDelete(int $id, int $auteurId): bool
    {
        return $this->transaction(function () use ($id, $auteurId): bool {
            $demande = $this->findById($id);

            if ($demande === null) {
                return false;
            }

            $statement = $this->db->prepare(
                "UPDATE demandes
                 SET deleted_at = datetime('now'), updated_at = datetime('now')
                 WHERE id = :id AND deleted_at IS NULL"
            );
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->execute();

            if ($statement->rowCount() !== 1) {
                return false;
            }

            $statut = (string) $demande['statut'];
            $this->recordHistory($id, $statut, $statut, $auteurId, 'Demande déplacée dans la corbeille.');

            return true;
        });
    }

    public function restore(int $id, int $auteurId): bool
    {
        return $this->transaction(function () use ($id, $auteurId): bool {
            $demande = $this->findById($id, true);

            if ($demande === null || $demande['deleted_at'] === null) {
                return false;
            }

            $statement = $this->db->prepare(
                "UPDATE demandes
                 SET deleted_at = NULL, updated_at = datetime('now')
                 WHERE id = :id AND deleted_at IS NOT NULL"
            );
            $statement->bindValue(':id', $id, PDO::PARAM_INT);
            $statement->execute();

            if ($statement->rowCount() !== 1) {
                return false;
            }

            $statut = (string) $demande['statut'];
            $this->recordHistory($id, $statut, $statut, $auteurId, 'Demande restaurée depuis la corbeille.');

            return true;
        });
    }

    private function activeResponsable(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, prenom, nom
             FROM users
             WHERE id = :id AND role = 'responsable'
               AND actif = 1 AND deleted_at IS NULL
             LIMIT 1"
        );
        $statement->bindValue(':id', $id, PDO::PARAM_INT);
        $statement->execute();
        $responsable = $statement->fetch(PDO::FETCH_ASSOC);

        return $responsable === false ? null : $responsable;
    }

    private function recordHistory(
        int $id,
        ?string $ancienStatut,
        ?string $nouveauStatut,
        int $auteurId,
        ?string $commentaire
    ): void {
        $statement = $this->db->prepare(
            'INSERT INTO historique
                (objet_type, objet_id, ancien_statut, nouveau_statut, auteur_id, commentaire)
             VALUES (\'demande\', :objet_id, :ancien_statut, :nouveau_statut, :auteur_id, :commentaire)'
        );
        $statement->bindValue(':objet_id', $id, PDO::PARAM_INT);
        $statement->bindValue(':ancien_statut', $ancienStatut, $ancienStatut === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':nouveau_statut', $nouveauStatut, $nouveauStatut === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->bindValue(':auteur_id', $auteurId, PDO::PARAM_INT);
        $statement->bindValue(':commentaire', $commentaire, $commentaire === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();
    }

    private function transaction(callable $operation)
    {
        $this->db->beginTransaction();

        try {
            $result = $operation();
            $this->db->commit();

            return $result;
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $error;
        }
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
