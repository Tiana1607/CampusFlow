<?php
namespace app\models;

use PDO;

class User
{

    public const ROLES = ['etudiant', 'responsable', 'admin'];

    private const ADMIN_SORTS = [
        'nom' => 'nom',
        'prenom' => 'prenom',
        'email' => 'email',
        'role' => 'role',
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
            'SELECT id, nom, prenom, email, mot_de_passe_hash, role
             FROM users
             WHERE email = ? AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([$email]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }

    public function findById(int $id): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, nom, prenom, email, role, langue, notifications_actives, email_verifie, peut_gerer_planning
             FROM users
             WHERE id = ? AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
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

    public function create(string $nom, string $prenom, string $email, string $motDePasseHash): int
    {
        $statement = $this->db->prepare(
            'INSERT INTO users (nom, prenom, email, mot_de_passe_hash)
             VALUES (?, ?, ?, ?)'
        );

        $statement->execute([$nom, $prenom, $email, $motDePasseHash]);

        return (int) $this->db->lastInsertId();
    }

    public function updateProfile(int $id, string $nom, string $prenom, string $email, string $langue, int $notifications): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET nom = ?, prenom = ?, email = ?, langue = ?, notifications_actives = ?, updated_at = datetime(\'now\')
             WHERE id = ?'
        );

        $statement->execute([$nom, $prenom, $email, $langue, $notifications, $id]);
    }

    public function passwordHashById(int $id): ?string
    {
        $statement = $this->db->prepare(
            'SELECT mot_de_passe_hash
             FROM users
             WHERE id = ? AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([$id]);

        $hash = $statement->fetchColumn();

        return $hash === false ? null : (string) $hash;
    }

    public function updatePassword(int $id, string $motDePasseHash): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET mot_de_passe_hash = ?, updated_at = datetime(\'now\')
             WHERE id = ?'
        );

        $statement->execute([$motDePasseHash, $id]);
    }

    public function markEmailVerified(int $id): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET email_verifie = 1, updated_at = datetime(\'now\')
             WHERE id = ?'
        );

        $statement->execute([$id]);
    }

    public function markEmailUnverified(int $id): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET email_verifie = 0, updated_at = datetime(\'now\')
             WHERE id = ?'
        );

        $statement->execute([$id]);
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
            'SELECT id, nom, prenom, email, role, groupe, actif, email_verifie, peut_gerer_planning, created_at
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

    public function findForAdmin(int $id, bool $withDeleted = false): ?array
    {
        $sql = 'SELECT id, nom, prenom, email, role, groupe, actif, email_verifie,
                       peut_gerer_planning, langue, notifications_actives,
                       created_at, updated_at, deleted_at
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

    public function createAccount(
        string $nom,
        string $prenom,
        string $email,
        string $motDePasseHash,
        string $role,
        ?string $groupe,
        int $actif,
        int $planning
    ): int {
        $statement = $this->db->prepare(
            'INSERT INTO users
                (nom, prenom, email, mot_de_passe_hash, role, groupe, actif, email_verifie, peut_gerer_planning)
             VALUES (?, ?, ?, ?, ?, ?, ?, 1, ?)'
        );

        $statement->execute([$nom, $prenom, $email, $motDePasseHash, $role, $groupe, $actif, $planning]);

        return (int) $this->db->lastInsertId();
    }

    public function updateAccount(
        int $id,
        string $nom,
        string $prenom,
        string $email,
        string $role,
        ?string $groupe,
        int $actif,
        int $planning,
        int $emailVerifie
    ): void {
        $statement = $this->db->prepare(
            'UPDATE users
             SET nom = ?, prenom = ?, email = ?, role = ?, groupe = ?, actif = ?,
                 peut_gerer_planning = ?, email_verifie = ?, updated_at = datetime(\'now\')
             WHERE id = ? AND deleted_at IS NULL'
        );

        $statement->execute([$nom, $prenom, $email, $role, $groupe, $actif, $planning, $emailVerifie, $id]);
    }

    public function setActive(int $id, int $actif): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET actif = ?, updated_at = datetime(\'now\')
             WHERE id = ? AND deleted_at IS NULL'
        );

        $statement->execute([$actif, $id]);
    }

    public function softDelete(int $id): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET actif = 0, deleted_at = datetime(\'now\'), updated_at = datetime(\'now\')
             WHERE id = ? AND deleted_at IS NULL'
        );

        $statement->execute([$id]);
    }

    public function restore(int $id): void
    {
        $statement = $this->db->prepare(
            'UPDATE users
             SET actif = 1, deleted_at = NULL, updated_at = datetime(\'now\')
             WHERE id = ? AND deleted_at IS NOT NULL'
        );

        $statement->execute([$id]);
    }

    public function trashed(): array
    {
        $statement = $this->db->query(
            'SELECT id, nom, prenom, email, role, groupe, deleted_at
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
             WHERE role = 'admin' AND actif = 1 AND deleted_at IS NULL AND id <> ?"
        );

        $statement->execute([$exceptId]);

        return (int) $statement->fetchColumn();
    }
}