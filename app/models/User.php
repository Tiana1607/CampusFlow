<?php
namespace app\models;

use PDO;

class User
{
    public const ROLES = ['etudiant', 'responsable', 'admin'];

    public const STATUTS = ['en_attente', 'approuve', 'refuse'];

    private const ADMIN_SORTS = [
        'nom' => 'nom',
        'prenom' => 'prenom',
        'email' => 'email',
        'role' => 'role',
        'statut' => 'statut',
        'created_at' => 'created_at',
    ];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    
    public function findByEmail(string $email): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, prenom, email, mot_de_passe_hash, role, actif, statut, email_verified_at
             FROM users
             WHERE email = ? AND deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([$email]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    
    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT id, nom, prenom, email, role, groupe, langue, notifications_actives,
                    statut, peut_gerer_planning, email_verified_at
             FROM users
             WHERE id = ?
               AND actif = 1
               AND statut = 'approuve'
               AND deleted_at IS NULL
             LIMIT 1"
        );

        $statement->execute([$id]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    public function emailExists(string $email): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM users WHERE email = ? LIMIT 1'
        );

        $statement->execute([$email]);

        return $statement->fetchColumn() !== false;
    }

    public function emailExistsForOther(string $email, int $id): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM users WHERE email = ? AND id <> ? LIMIT 1'
        );

        $statement->execute([$email, $id]);

        return $statement->fetchColumn() !== false;
    }

    
    public function createPending(string $nom, string $prenom, string $email, string $motDePasseHash): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO users (nom, prenom, email, mot_de_passe_hash, role, actif, statut)
             VALUES (?, ?, ?, ?, 'etudiant', 0, 'en_attente')"
        );

        $statement->execute([$nom, $prenom, $email, $motDePasseHash]);

        return (int) $this->db->lastInsertId();
    }

    public function approve(int $id, string $role, ?string $groupe, int $planning): void
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET role = ?, groupe = ?, actif = 1, statut = 'approuve',
                 peut_gerer_planning = ?, updated_at = datetime('now')
             WHERE id = ? AND statut = 'en_attente' AND deleted_at IS NULL"
        );

        $statement->execute([$role, $groupe, $planning, $id]);
    }

    /**
     * Confirme l'adresse e-mail et active directement le compte.
     * Le rôle par défaut reste « etudiant » ; un administrateur peut le modifier ensuite.
     */
    public function verifyEmail(int $id): bool
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET email_verified_at = datetime('now'),
                 statut = CASE WHEN statut = 'en_attente' THEN 'approuve' ELSE statut END,
                 actif = CASE WHEN statut = 'en_attente' THEN 1 ELSE actif END,
                 updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );

        $statement->execute([$id]);

        return $statement->rowCount() === 1;
    }

    /**
     * Applique une nouvelle adresse e-mail déjà confirmée par jeton.
     */
    public function confirmEmailChange(int $id, string $email): bool
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET email = ?, email_verified_at = datetime('now'), updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );

        $statement->execute([$email, $id]);

        return $statement->rowCount() === 1;
    }

    public function setRole(int $id, string $role): void
    {
        if (!in_array($role, self::ROLES, true)) {
            throw new \InvalidArgumentException('Rôle invalide.');
        }

        $statement = $this->db->prepare(
            "UPDATE users
             SET role = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );

        $statement->execute([$role, $id]);
    }

    public function reject(int $id): void
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET actif = 0, statut = 'refuse', updated_at = datetime('now')
             WHERE id = ? AND statut = 'en_attente' AND deleted_at IS NULL"
        );

        $statement->execute([$id]);
    }

    public function updateProfile(int $id, string $nom, string $prenom, string $langue, int $notifications): void
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET nom = ?, prenom = ?, langue = ?, notifications_actives = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );

        $statement->execute([$nom, $prenom, $langue, $notifications, $id]);
    }

    public function updateEmail(int $id, string $email): void
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET email = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );

        $statement->execute([$email, $id]);
    }

    public function updatePasswordHash(int $id, string $motDePasseHash): void
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET mot_de_passe_hash = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );

        $statement->execute([$motDePasseHash, $id]);
    }

    public function passwordHashById(int $id): ?string
    {
        $statement = $this->db->prepare(
            'SELECT mot_de_passe_hash
             FROM users
             WHERE id = ? AND deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([$id]);

        $hash = $statement->fetchColumn();

        return $hash === false ? null : (string) $hash;
    }

    public function paginateAdmin(array $filters, int $perPage = 12): array
    {
        $where = ['deleted_at IS NULL'];
        $params = [];

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $where[] = '(nom LIKE ? OR prenom LIKE ? OR email LIKE ?)';
            $motif = '%' . $q . '%';
            $params[] = $motif;
            $params[] = $motif;
            $params[] = $motif;
        }

        $role = (string) ($filters['role'] ?? '');

        if (in_array($role, self::ROLES, true)) {
            $where[] = 'role = ?';
            $params[] = $role;
        }

        $statut = (string) ($filters['statut'] ?? '');

        if (in_array($statut, self::STATUTS, true)) {
            $where[] = 'statut = ?';
            $params[] = $statut;
        }

        $etat = (string) ($filters['etat'] ?? '');

        if ($etat === 'actif') {
            $where[] = 'actif = 1';
        } elseif ($etat === 'inactif') {
            $where[] = 'actif = 0';
        }

        $tri = (string) ($filters['tri'] ?? 'nom');

        if (!isset(self::ADMIN_SORTS[$tri])) {
            $tri = 'nom';
        }

        $colonne = self::ADMIN_SORTS[$tri];
        $ordre = strtolower((string) ($filters['ordre'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $count = $this->db->prepare('SELECT COUNT(*) FROM users ' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($filters['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT id, nom, prenom, email, role, groupe, actif, statut,
                    peut_gerer_planning, email_verified_at, created_at
             FROM users ' . $whereSql . '
             ORDER BY ' . $colonne . ' ' . $ordre . ', id ASC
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

    public function pending(): array
    {
        $statement = $this->db->query(
            "SELECT id, nom, prenom, email, groupe, email_verified_at, created_at
             FROM users
             WHERE statut = 'en_attente' AND deleted_at IS NULL
             ORDER BY created_at ASC, id ASC"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function pendingCount(): int
    {
        $statement = $this->db->query(
            "SELECT COUNT(*) FROM users WHERE statut = 'en_attente' AND deleted_at IS NULL"
        );

        return (int) $statement->fetchColumn();
    }

    public function findForAdmin(int $id, bool $withDeleted = false): ?array
    {
        $sql = 'SELECT id, nom, prenom, email, role, groupe, actif, statut,
                       peut_gerer_planning, langue, notifications_actives,
                       email_verified_at, created_at, updated_at, deleted_at
                FROM users
                WHERE id = ?';

        if (!$withDeleted) {
            $sql .= ' AND deleted_at IS NULL';
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);
        $statement->execute([$id]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    public function setActive(int $id, int $actif): void
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET actif = ?, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );

        $statement->execute([$actif, $id]);
    }

    public function softDelete(int $id): void
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET actif = 0, deleted_at = datetime('now'), updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NULL"
        );

        $statement->execute([$id]);
    }

    public function restore(int $id): void
    {
        $statement = $this->db->prepare(
            "UPDATE users
             SET actif = 1, deleted_at = NULL, updated_at = datetime('now')
             WHERE id = ? AND deleted_at IS NOT NULL"
        );

        $statement->execute([$id]);
    }

    public function trashed(): array
    {
        $statement = $this->db->query(
            'SELECT id, nom, prenom, email, role, groupe, statut, deleted_at
             FROM users
             WHERE deleted_at IS NOT NULL
             ORDER BY deleted_at DESC, id DESC'
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function activeAdminsCount(int $exceptId = 0): int
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*)
             FROM users
             WHERE role = 'admin' AND actif = 1 AND statut = 'approuve'
               AND deleted_at IS NULL AND id <> ?"
        );

        $statement->execute([$exceptId]);

        return (int) $statement->fetchColumn();
    }
}
