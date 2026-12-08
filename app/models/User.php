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
}