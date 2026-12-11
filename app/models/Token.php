<?php
namespace app\models;

use PDO;
use Throwable;

class Token
{
    public const TYPES = ['inscription', 'changement_email'];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    /**
     * Crée un jeton et retourne sa valeur en clair (jamais stockée telle quelle).
     * Les anciens jetons non utilisés du même type sont invalidés.
     */
    public function create(
        int $userId,
        string $type,
        ?string $emailCible = null,
        int $ttlMinutes = 1440
    ): string {
        if (!in_array($type, self::TYPES, true)) {
            throw new \InvalidArgumentException('Type de jeton invalide.');
        }

        $token = bin2hex(random_bytes(32));
        $ownsTransaction = !$this->db->inTransaction();

        if ($ownsTransaction) {
            $this->db->beginTransaction();
        }

        try {
            $statement = $this->db->prepare(
                "UPDATE tokens
                 SET used_at = datetime('now')
                 WHERE user_id = ? AND type = ? AND used_at IS NULL"
            );
            $statement->execute([$userId, $type]);

            $statement = $this->db->prepare(
                'INSERT INTO tokens (user_id, type, token_hash, email_cible, expires_at)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $userId,
                $type,
                hash('sha256', $token),
                $emailCible,
                gmdate('Y-m-d H:i:s', time() + ($ttlMinutes * 60)),
            ]);

            if ($ownsTransaction) {
                $this->db->commit();
            }
        } catch (Throwable $e) {
            if ($ownsTransaction && $this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $e;
        }

        return $token;
    }

    /**
     * Retourne un jeton valide (non utilisé, non expiré) et les infos du compte.
     */
    public function findValid(string $token, ?string $type = null): ?array
    {
        if ($token === '' || ($type !== null && !in_array($type, self::TYPES, true))) {
            return null;
        }

        $sql = "SELECT t.id, t.user_id, t.type, t.email_cible, t.expires_at, t.created_at,
                       u.nom, u.prenom, u.email, u.statut, u.actif,
                       u.email_verified_at, u.deleted_at
                FROM tokens t
                JOIN users u ON u.id = t.user_id
                WHERE t.token_hash = ?
                  AND t.used_at IS NULL
                  AND t.expires_at > datetime('now')
                  AND u.deleted_at IS NULL";
        $params = [hash('sha256', $token)];

        if ($type !== null) {
            $sql .= ' AND t.type = ?';
            $params[] = $type;
        }

        $sql .= ' LIMIT 1';

        $statement = $this->db->prepare($sql);
        $statement->execute($params);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    /**
     * Marque le jeton comme consommé. Retourne false s'il l'était déjà.
     */
    public function consume(int $id): bool
    {
        $statement = $this->db->prepare(
            "UPDATE tokens
             SET used_at = datetime('now')
             WHERE id = ? AND used_at IS NULL"
        );
        $statement->execute([$id]);

        return $statement->rowCount() === 1;
    }

    /**
     * Nombre de jetons créés récemment (limitation des renvois).
     */
    public function countRecent(int $userId, string $type, int $minutes): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*)
             FROM tokens
             WHERE user_id = ? AND type = ? AND created_at >= ?'
        );
        $statement->execute([
            $userId,
            $type,
            gmdate('Y-m-d H:i:s', time() - ($minutes * 60)),
        ]);

        return (int) $statement->fetchColumn();
    }

    public function lastCreatedAt(int $userId, string $type): ?string
    {
        $statement = $this->db->prepare(
            'SELECT created_at
             FROM tokens
             WHERE user_id = ? AND type = ?
             ORDER BY id DESC
             LIMIT 1'
        );
        $statement->execute([$userId, $type]);

        $value = $statement->fetchColumn();

        return $value === false ? null : (string) $value;
    }

    /**
     * Nettoyage optionnel des vieux jetons.
     */
    public function purgeOlderThan(int $days = 7): int
    {
        $statement = $this->db->prepare('DELETE FROM tokens WHERE created_at < ?');
        $statement->execute([gmdate('Y-m-d H:i:s', time() - ($days * 86400))]);

        return $statement->rowCount();
    }
}
