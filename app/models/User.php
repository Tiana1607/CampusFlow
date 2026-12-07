<?php
namespace app\models;

use PDO;

class User
{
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
            'SELECT id, nom, prenom, email, role
             FROM users
             WHERE id = ? AND actif = 1 AND deleted_at IS NULL
             LIMIT 1'
        );

        $statement->execute([$id]);

        $user = $statement->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }
}