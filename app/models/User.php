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

    public function emailExists(string $email): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM users WHERE email = ? LIMIT 1'
        );

        $statement->execute([$email]);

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
}