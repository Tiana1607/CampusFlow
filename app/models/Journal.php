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

    public function paginate(array $filters, int $perPage = 20): array
    {
        $where = ['1 = 1'];
        $params = [];

        $userId = (int) ($filters['user_id'] ?? 0);

        if ($userId > 0) {
            $where[] = 'j.user_id = ?';
            $params[] = $userId;
        }

        $action = trim((string) ($filters['action'] ?? ''));

        if ($action !== '') {
            $where[] = 'j.action = ?';
            $params[] = $action;
        }

        $date = trim((string) ($filters['date'] ?? ''));

        if ($date !== '') {
            $where[] = 'date(j.created_at) = ?';
            $params[] = $date;
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $count = $this->db->prepare('SELECT COUNT(*) FROM journaux j ' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / $perPage));
        $page = min(max(1, (int) ($filters['page'] ?? 1)), $pages);
        $offset = ($page - 1) * $perPage;

        $statement = $this->db->prepare(
            'SELECT j.id, j.user_id, j.action, j.objet_type, j.objet_id, j.details, j.created_at,
                    u.prenom, u.nom, u.email
             FROM journaux j
             LEFT JOIN users u ON u.id = j.user_id '
            . $whereSql . '
             ORDER BY j.created_at DESC, j.id DESC
             LIMIT ? OFFSET ?'
        );

        $position = 1;

        foreach ($params as $param) {
            $statement->bindValue($position++, $param, is_int($param) ? PDO::PARAM_INT : PDO::PARAM_STR);
        }

        $statement->bindValue($position++, $perPage, PDO::PARAM_INT);
        $statement->bindValue($position, $offset, PDO::PARAM_INT);
        $statement->execute();

        return [
            'items' => $statement->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
        ];
    }

    public function users(): array
    {
        return $this->db->query(
            'SELECT DISTINCT u.id, u.prenom, u.nom, u.email
             FROM journaux j
             INNER JOIN users u ON u.id = j.user_id
             ORDER BY u.nom ASC, u.prenom ASC'
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public function actions(): array
    {
        return $this->db->query(
            "SELECT action, COUNT(*) AS total
             FROM journaux
             WHERE action <> ''
             GROUP BY action
             ORDER BY action ASC"
        )->fetchAll(PDO::FETCH_ASSOC);
    }

    public static function actionLabels(): array
    {
        return [
            'creation_compte' => 'Création de compte',
            'inscription_demandee' => 'Inscription à confirmer',
            'email_verifie' => 'Adresse e-mail confirmée',
            'renvoi_verification' => 'Renvoi de confirmation',
            'demande_changement_email' => 'Demande de changement d’e-mail',
            'email_modifie' => 'Adresse e-mail modifiée',
            'email_bloque' => 'Adresse e-mail bloquée',
            'email_debloque' => 'Adresse e-mail débloquée',
            'changement_role' => 'Changement de rôle',
            'approbation_compte' => 'Approbation de compte',
            'refus_compte' => 'Refus de compte',
            'activation_compte' => 'Activation de compte',
            'desactivation_compte' => 'Désactivation de compte',
            'suppression_compte' => 'Suppression de compte',
            'restauration_compte' => 'Restauration de compte',
            'demande_compte_acceptee' => 'Demande de compte acceptée',
            'demande_compte_refusee' => 'Demande de compte refusée',
            'publication' => 'Publication',
            'changement_statut' => 'Changement de statut',
            'creation_cours' => 'Création de cours',
            'modification_cours' => 'Modification de cours',
            'suppression_cours' => 'Suppression de cours',
            'restauration_cours' => 'Restauration de cours',
            'modification_parametres' => 'Modification des paramètres',
        ];
    }

    public static function actionLabel(string $action): string
    {
        $labels = self::actionLabels();

        return $labels[$action] ?? ucfirst(str_replace('_', ' ', $action));
    }
}
