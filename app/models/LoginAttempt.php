<?php
namespace app\models;

use PDO;

class LoginAttempt
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function countRecent(string $email, int $minutes): int
    {
        $since = gmdate('Y-m-d H:i:s', time() - ($minutes * 60));

        $statement = $this->db->prepare(
            'SELECT COUNT(*)
             FROM login_attempts
             WHERE email = ? AND created_at >= ?'
        );

        $statement->execute([$email, $since]);

        return (int) $statement->fetchColumn();
    }

    public function record(string $email, ?string $ip): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO login_attempts (email, ip) VALUES (?, ?)'
        );

        $statement->execute([$email, $ip]);
    }

    public function clear(string $email): void
    {
        $statement = $this->db->prepare(
            'DELETE FROM login_attempts WHERE email = ?'
        );

        $statement->execute([$email]);
    }
}