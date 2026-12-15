<?php
namespace app\models;

use PDO;

class EmailBloque
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function isBlocked(string $email): bool
    {
        $statement = $this->db->prepare(
            'SELECT 1 FROM emails_bloques WHERE email = ? LIMIT 1'
        );
        $statement->execute([$this->normalize($email)]);

        return $statement->fetchColumn() !== false;
    }

    public function block(string $email, ?int $adminId, ?string $motif = null): void
    {
        $statement = $this->db->prepare(
            "INSERT INTO emails_bloques (email, motif, bloque_par)
             VALUES (?, ?, ?)
             ON CONFLICT(email) DO UPDATE SET
                 motif = excluded.motif,
                 bloque_par = excluded.bloque_par,
                 created_at = datetime('now')"
        );
        $statement->execute([
            $this->normalize($email),
            $motif !== null && trim($motif) !== '' ? trim($motif) : null,
            $adminId,
        ]);
    }

    public function unblock(string $email): bool
    {
        $statement = $this->db->prepare('DELETE FROM emails_bloques WHERE email = ?');
        $statement->execute([$this->normalize($email)]);

        return $statement->rowCount() === 1;
    }

    public function all(): array
    {
        $statement = $this->db->query(
            "SELECT e.id, e.email, e.motif, e.created_at,
                    u.prenom AS auteur_prenom, u.nom AS auteur_nom
             FROM emails_bloques e
             LEFT JOIN users u ON u.id = e.bloque_par
             ORDER BY e.created_at DESC, e.id DESC"
        );

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function normalize(string $email): string
    {
        return strtolower(trim($email));
    }
}
