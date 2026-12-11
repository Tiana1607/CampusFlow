<?php
namespace app\models;

use PDO;
use Throwable;

class ReinitialisationMotDePasse
{
    public const VALIDITE_MINUTES = 30;

    public const MAX_DEMANDES = 3;

    public const FENETRE_MINUTES = 15;

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function recentForEmail(string $email): int
    {
        $statement = $this->db->prepare(
            "SELECT COUNT(*)
             FROM reinitialisations_mdp
             WHERE email = ?
               AND created_at >= datetime('now', ?)"
        );

        $statement->execute([$email, '-' . self::FENETRE_MINUTES . ' minutes']);

        return (int) $statement->fetchColumn();
    }

    public function recentForIp(?string $ip): int
    {
        if ($ip === null || $ip === '') {
            return 0;
        }

        $statement = $this->db->prepare(
            "SELECT COUNT(*)
             FROM reinitialisations_mdp
             WHERE ip = ?
               AND created_at >= datetime('now', ?)"
        );

        $statement->execute([$ip, '-' . self::FENETRE_MINUTES . ' minutes']);

        return (int) $statement->fetchColumn();
    }

    public function create(?int $userId, string $email, string $jetonHash, ?string $ip): void
    {
        $this->invalidate($userId, $email);

        $statement = $this->db->prepare(
            "INSERT INTO reinitialisations_mdp (user_id, email, jeton_hash, expire_at, ip)
             VALUES (?, ?, ?, datetime('now', ?), ?)"
        );

        $statement->execute([
            $userId,
            $email,
            $jetonHash,
            '+' . self::VALIDITE_MINUTES . ' minutes',
            $ip,
        ]);
    }

    public function findValid(string $jetonHash): ?array
    {
        $statement = $this->db->prepare(
            "SELECT r.id, r.user_id, r.email
             FROM reinitialisations_mdp r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.jeton_hash = ?
               AND r.utilise_at IS NULL
               AND r.expire_at > datetime('now')
               AND u.statut = 'approuve'
               AND u.actif = 1
               AND u.deleted_at IS NULL
             LIMIT 1"
        );

        $statement->execute([$jetonHash]);

        $reinitialisation = $statement->fetch(PDO::FETCH_ASSOC);

        return $reinitialisation === false ? null : $reinitialisation;
    }

    public function consume(string $jetonHash, string $motDePasseHash): bool
    {
        $this->db->beginTransaction();

        try {
            $statement = $this->db->prepare(
                "SELECT r.id, r.user_id
                 FROM reinitialisations_mdp r
                 INNER JOIN users u ON u.id = r.user_id
                 WHERE r.jeton_hash = ?
                   AND r.utilise_at IS NULL
                   AND r.expire_at > datetime('now')
                   AND u.statut = 'approuve'
                   AND u.actif = 1
                   AND u.deleted_at IS NULL
                 LIMIT 1"
            );

            $statement->execute([$jetonHash]);
            $reinitialisation = $statement->fetch(PDO::FETCH_ASSOC);

            if ($reinitialisation === false) {
                $this->db->rollBack();

                return false;
            }

            $id = (int) $reinitialisation['id'];
            $userId = (int) $reinitialisation['user_id'];

            $update = $this->db->prepare(
                "UPDATE reinitialisations_mdp
                 SET utilise_at = datetime('now')
                 WHERE id = ? AND utilise_at IS NULL"
            );
            $update->execute([$id]);

            if ($update->rowCount() !== 1) {
                $this->db->rollBack();

                return false;
            }

            $update = $this->db->prepare(
                "UPDATE reinitialisations_mdp
                 SET utilise_at = datetime('now')
                 WHERE user_id = ? AND utilise_at IS NULL"
            );
            $update->execute([$userId]);

            $update = $this->db->prepare(
                "UPDATE users
                 SET mot_de_passe_hash = ?, updated_at = datetime('now')
                 WHERE id = ? AND deleted_at IS NULL"
            );
            $update->execute([$motDePasseHash, $userId]);

            $this->db->commit();

            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            throw $exception;
        }
    }

    private function invalidate(?int $userId, string $email): void
    {
        $statement = $this->db->prepare(
            "UPDATE reinitialisations_mdp
             SET utilise_at = datetime('now')
             WHERE email = ? AND utilise_at IS NULL"
        );
        $statement->execute([$email]);

        if ($userId === null) {
            return;
        }

        $statement = $this->db->prepare(
            "UPDATE reinitialisations_mdp
             SET utilise_at = datetime('now')
             WHERE user_id = ? AND utilise_at IS NULL"
        );
        $statement->execute([$userId]);
    }
}
