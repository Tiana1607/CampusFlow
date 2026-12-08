<?php
namespace app\models;

use PDO;

class Journal
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function log(?int $userId, string $action, ?string $objetType = null, ?int $objetId = null, ?string $details = null): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO journaux (user_id, action, objet_type, objet_id, details)
             VALUES (?, ?, ?, ?, ?)'
        );

        $statement->execute([$userId, $action, $objetType, $objetId, $details]);
    }

    public function forObject(string $objetType, int $objetId, int $limit = 10): array
    {
        $statement = $this->db->prepare(
            'SELECT j.id, j.action, j.details, j.created_at,
                    u.prenom, u.nom
             FROM journaux j
             LEFT JOIN users u ON u.id = j.user_id
             WHERE j.objet_type = ? AND j.objet_id = ?
             ORDER BY j.created_at DESC, j.id DESC
             LIMIT ?'
        );

        $statement->bindValue(1, $objetType, PDO::PARAM_STR);
        $statement->bindValue(2, $objetId, PDO::PARAM_INT);
        $statement->bindValue(3, max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
