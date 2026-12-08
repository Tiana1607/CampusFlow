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