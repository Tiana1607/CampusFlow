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
}