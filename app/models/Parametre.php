<?php
namespace app\models;

use PDO;

class Parametre
{
    public const DEFAULTS = [
        'nom_etablissement' => 'CampusFlow University',
        'taille_page' => '10',
        'tentatives_max' => '5',
        'duree_blocage_min' => '10',
    ];

    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function all(): array
    {
        $rows = $this->db->query('SELECT cle, valeur FROM parametres')->fetchAll(PDO::FETCH_KEY_PAIR);
        $values = self::DEFAULTS;

        foreach ($rows as $cle => $valeur) {
            $values[(string) $cle] = (string) $valeur;
        }

        return $values;
    }

    public function get(string $cle, ?string $default = null): ?string
    {
        $statement = $this->db->prepare('SELECT valeur FROM parametres WHERE cle = ? LIMIT 1');
        $statement->execute([$cle]);
        $valeur = $statement->fetchColumn();

        if ($valeur === false) {
            return $default ?? (self::DEFAULTS[$cle] ?? null);
        }

        return (string) $valeur;
    }

    public function int(string $cle, int $default): int
    {
        $valeur = $this->get($cle);

        return $valeur === null || !is_numeric($valeur) ? $default : (int) $valeur;
    }

    public function taillePage(int $default = 10): int
    {
        return min(50, max(5, $this->int('taille_page', $default)));
    }

    public function save(array $values): void
    {
        $statement = $this->db->prepare(
            'INSERT INTO parametres (cle, valeur) VALUES (?, ?)
             ON CONFLICT(cle) DO UPDATE SET valeur = excluded.valeur'
        );

        $this->db->beginTransaction();

        try {
            foreach ($values as $cle => $valeur) {
                if (!array_key_exists((string) $cle, self::DEFAULTS)) {
                    continue;
                }

                $statement->execute([(string) $cle, (string) $valeur]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }
}
