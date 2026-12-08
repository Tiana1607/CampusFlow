<?php
namespace app\models;

use PDO;

class Token
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function create(int $userId, string $type, int $minutes): string
    {
        $token = bin2hex(random_bytes(32));
        $expiresAt = gmdate('Y-m-d H:i:s', time() + ($minutes * 60));

        $statement = $this->db->prepare(
            'INSERT INTO tokens (user_id, type, token, expires_at)
             VALUES (?, ?, ?, ?)'
        );

        $statement->execute([$userId, $type, $token, $expiresAt]);

        return $token;
    }

    public function findValid(string $token, string $type): ?array
    {
        if ($token === '') {
            return null;
        }

        $now = gmdate('Y-m-d H:i:s');

        $statement = $this->db->prepare(
            'SELECT id, user_id, type, token, expires_at, used_at
             FROM tokens
             WHERE token = ? AND type = ? AND used_at IS NULL AND expires_at > ?
             LIMIT 1'
        );

        $statement->execute([$token, $type, $now]);

        $row = $statement->fetch(PDO::FETCH_ASSOC);

        return $row === false ? null : $row;
    }

    public function markUsed(int $id): void
    {
        $statement = $this->db->prepare(
            'UPDATE tokens SET used_at = ? WHERE id = ?'
        );

        $statement->execute([gmdate('Y-m-d H:i:s'), $id]);
    }

    public function deleteUnused(int $userId, string $type): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM tokens WHERE user_id = ? AND type = ? AND used_at IS NULL'
        );

        $statement->execute([$userId, $type]);
    }
}