<?php
namespace app\models;

use PDO;
use Throwable;

class DemandeCompte
{
    public const TYPES = ['email', 'mot_de_passe', 'reinitialisation'];

    private const TYPE_LABELS = [
        'email' => "Changement d'e-mail",
        'mot_de_passe' => 'Changement de mot de passe',
        'reinitialisation' => 'Réinitialisation du mot de passe',
    ];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public static function typeLabel(string $type): string
    {
        return self::TYPE_LABELS[$type] ?? ucfirst($type);
    }

    public function hasPending(int $userId, string $type): bool
    {
        if (!in_array($type, self::TYPES, true)) {
            return false;
        }

        $statement = $this->db->prepare(
            "SELECT 1
             FROM demandes_compte
             WHERE user_id = ? AND type = ? AND statut = 'en_attente'
             LIMIT 1"
        );

        $statement->execute([$userId, $type]);

        return $statement->fetchColumn() !== false;
    }

    public function createEmail(int $userId, string $emailActuel, string $emailDemande): int
    {
        $statement = $this->db->prepare(
            "INSERT INTO demandes_compte (user_id, type, email_actuel, email_demande, statut)
             VALUES (?, 'email', ?, ?, 'en_attente')"
        );

        $statement->execute([$userId, $emailActuel, $emailDemande]);

        return (int) $this->db->lastInsertId();
    }

    public function createPassword(int $userId, string $motDePasseHash, string $type = 'mot_de_passe'): int
    {
        if (!in_array($type, ['mot_de_passe', 'reinitialisation'], true)) {
            $type = 'mot_de_passe';
        }

        $statement = $this->db->prepare(
            "INSERT INTO demandes_compte (user_id, type, mot_de_passe_hash, statut)
             VALUES (?, ?, ?, 'en_attente')"
        );

        $statement->execute([$userId, $type, $motDePasseHash]);

        return (int) $this->db->lastInsertId();
    }

    public function pendingForUser(int $userId, int $limit = 10): array
    {
        $statement = $this->db->prepare(
            'SELECT id, type, email_actuel, email_demande, statut, motif, traite_at, created_at
             FROM demandes_compte
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT ?'
        );

        $statement->bindValue(1, $userId, PDO::PARAM_INT);
        $statement->bindValue(2, max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function paginatePending(array $filters, int $perPage = 15): array
    {
        $where = ["d.statut = 'en_attente'", 'u.deleted_at IS NULL'];
        $params = [];

        $type = (string) ($filters['type'] ?? '');

        if (in_array($type, self::TYPES, true)) {
            $where[] = 'd.type = ?';
            $params[] = $type;
        }

        $q = trim((string) ($filters['q'] ?? ''));

        if ($q !== '') {
            $where[] = '(u.nom LIKE ? OR u.prenom LIKE ? OR u.email LIKE ?)';
            $motif = '%' . $q . '%';
            $params[] = $motif;
            $params[] = $motif;
            $params[] = $motif;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $count = $this->db->prepare(
            'SELECT COUNT(*)
             FROM demandes_compte d
             INNER JOIN users u ON u.id = d.user_id
             ' . $whereSql
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($filters['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT d.id, d.user_id, d.type, d.email_actuel, d.email_demande,
                    d.statut, d.motif, d.created_at,
                    u.nom, u.prenom, u.email AS user_email, u.role
             FROM demandes_compte d
             INNER JOIN users u ON u.id = d.user_id
             ' . $whereSql . '
             ORDER BY d.created_at ASC, d.id ASC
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

    public function pendingCount(): int
    {
        $statement = $this->db->query(
            "SELECT COUNT(*) FROM demandes_compte WHERE statut = 'en_attente'"
        );

        return (int) $statement->fetchColumn();
    }

    public function findPending(int $id): ?array
    {
        $statement = $this->db->prepare(
            "SELECT d.id, d.user_id, d.type, d.email_actuel, d.email_demande,
                    d.mot_de_passe_hash, d.statut, d.created_at,
                    u.nom, u.prenom, u.email AS user_email, u.role
             FROM demandes_compte d
             INNER JOIN users u ON u.id = d.user_id
             WHERE d.id = ? AND d.statut = 'en_attente'
             LIMIT 1"
        );

        $statement->execute([$id]);

        $demande = $statement->fetch(PDO::FETCH_ASSOC);

        return $demande === false ? null : $demande;
    }

    /**
     * Applique la demande et la marque comme acceptée dans une transaction.
     * Retourne false si la demande n'est plus en attente.
     */
    public function accept(int $id, int $adminId): bool
    {
        $this->db->beginTransaction();

        try {
            $statement = $this->db->prepare(
                "SELECT id, user_id, type, email_demande, mot_de_passe_hash
                 FROM demandes_compte
                 WHERE id = ? AND statut = 'en_attente'
                 LIMIT 1"
            );
            $statement->execute([$id]);
            $demande = $statement->fetch(PDO::FETCH_ASSOC);

            if ($demande === false) {
                $this->db->rollBack();

                return false;
            }

            $userId = (int) $demande['user_id'];

            if ($demande['type'] === 'email') {
                $update = $this->db->prepare(
                    "UPDATE users
                     SET email = ?, updated_at = datetime('now')
                     WHERE id = ? AND deleted_at IS NULL"
                );
                $update->execute([(string) $demande['email_demande'], $userId]);
            } else {
                $update = $this->db->prepare(
                    "UPDATE users
                     SET mot_de_passe_hash = ?, updated_at = datetime('now')
                     WHERE id = ? AND deleted_at IS NULL"
                );
                $update->execute([(string) $demande['mot_de_passe_hash'], $userId]);
            }

            $update = $this->db->prepare(
                "UPDATE demandes_compte
                 SET statut = 'acceptee', traite_par = ?, traite_at = datetime('now')
                 WHERE id = ? AND statut = 'en_attente'"
            );
            $update->execute([$adminId, $id]);

            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    public function refuse(int $id, int $adminId, string $motif): bool
    {
        $statement = $this->db->prepare(
            "UPDATE demandes_compte
             SET statut = 'refusee', motif = ?, traite_par = ?, traite_at = datetime('now')
             WHERE id = ? AND statut = 'en_attente'"
        );

        $statement->execute([$motif, $adminId, $id]);

        return $statement->rowCount() > 0;
    }
}
