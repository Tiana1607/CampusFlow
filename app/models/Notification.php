<?php
namespace app\models;

use PDO;

class Notification
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function notify(int $userId, string $message, ?string $lien = null, bool $requireActive = true): void
    {
        $sql = 'INSERT INTO notifications (user_id, message, lien)
                SELECT id, :message, :lien
                FROM users
                WHERE id = :user_id
                  AND deleted_at IS NULL
                  AND notifications_actives = 1';

        if ($requireActive) {
            $sql .= ' AND actif = 1';
        }

        $statement = $this->db->prepare($sql);
        $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $statement->bindValue(':message', $message, PDO::PARAM_STR);
        $statement->bindValue(':lien', $lien, $lien === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
        $statement->execute();
    }

    public function notifyAdmins(string $message, ?string $lien = null): int
    {
        $statement = $this->db->prepare(
            "SELECT id
             FROM users
             WHERE role = 'admin'
               AND statut = 'approuve'
               AND actif = 1
               AND deleted_at IS NULL
               AND notifications_actives = 1"
        );
        $statement->execute();
        $userIds = $statement->fetchAll(PDO::FETCH_COLUMN);

        foreach ($userIds as $userId) {
            $this->notify((int) $userId, $message, $lien);
        }

        return count($userIds);
    }

    public function notifyStudents(string $message, ?string $lien = null): int
    {
        $statement = $this->db->prepare(
            "SELECT id
             FROM users
             WHERE role = 'etudiant'
               AND actif = 1
               AND deleted_at IS NULL
               AND notifications_actives = 1"
        );
        $statement->execute();
        $userIds = $statement->fetchAll(PDO::FETCH_COLUMN);

        foreach ($userIds as $userId) {
            $this->notify((int) $userId, $message, $lien);
        }

        return count($userIds);
    }

    public function notifyEventParticipants(int $evenementId, string $message, ?string $lien = null): int
    {
        $statement = $this->db->prepare(
            "SELECT users.id
             FROM inscriptions
             INNER JOIN users ON users.id = inscriptions.user_id
             WHERE inscriptions.evenement_id = :evenement_id
               AND users.role = 'etudiant'
               AND users.actif = 1
               AND users.deleted_at IS NULL
               AND users.notifications_actives = 1"
        );
        $statement->bindValue(':evenement_id', $evenementId, PDO::PARAM_INT);
        $statement->execute();
        $userIds = $statement->fetchAll(PDO::FETCH_COLUMN);

        foreach ($userIds as $userId) {
            $this->notify((int) $userId, $message, $lien);
        }

        return count($userIds);
    }

    public function paginateForUser(int $userId, int $page, int $perPage): array
    {
        $count = $this->db->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ?');
        $count->execute([$userId]);
        $total = (int) $count->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);

        $statement = $this->db->prepare(
            'SELECT id, message, lien, lu, created_at
             FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT ? OFFSET ?'
        );

        $statement->bindValue(1, $userId, PDO::PARAM_INT);
        $statement->bindValue(2, $perPage, PDO::PARAM_INT);
        $statement->bindValue(3, $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
        ];
    }

    public function recentForUser(int $userId, int $limit): array
    {
        $statement = $this->db->prepare(
            'SELECT id, message, lien, lu, created_at
             FROM notifications
             WHERE user_id = ?
             ORDER BY created_at DESC, id DESC
             LIMIT ?'
        );

        $statement->bindValue(1, $userId, PDO::PARAM_INT);
        $statement->bindValue(2, max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function unreadCount(int $userId): int
    {
        $statement = $this->db->prepare(
            'SELECT COUNT(*) FROM notifications WHERE user_id = ? AND lu = 0'
        );

        $statement->execute([$userId]);

        return (int) $statement->fetchColumn();
    }

    public function findForUser(int $id, int $userId): ?array
    {
        $statement = $this->db->prepare(
            'SELECT id, message, lien, lu, created_at
             FROM notifications
             WHERE id = ? AND user_id = ?
             LIMIT 1'
        );

        $statement->execute([$id, $userId]);

        $notification = $statement->fetch(PDO::FETCH_ASSOC);

        return $notification === false ? null : $notification;
    }

    public function markRead(int $id, int $userId): void
    {
        $statement = $this->db->prepare(
            'UPDATE notifications SET lu = 1 WHERE id = ? AND user_id = ? AND lu = 0'
        );

        $statement->execute([$id, $userId]);
    }

    public function markAllRead(int $userId): int
    {
        $statement = $this->db->prepare(
            'UPDATE notifications SET lu = 1 WHERE user_id = ? AND lu = 0'
        );

        $statement->execute([$userId]);

        return $statement->rowCount();
    }
}