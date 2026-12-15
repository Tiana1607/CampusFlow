<?php
namespace app\models;

use DateTimeImmutable;
use PDO;

class TableauDeBord
{
    private PDO $db;

    public function __construct(PDO $db)
    {
        $this->db = $db;
    }

    public function counts(): array
    {
        return [
            'utilisateurs' => $this->scalar(
                "SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND statut = 'approuve'"
            ),
            'annonces_publiees' => $this->scalar(
                "SELECT COUNT(*) FROM annonces WHERE deleted_at IS NULL AND statut = 'publie'"
            ),
            'evenements_a_venir' => $this->scalar(
                "SELECT COUNT(*) FROM evenements
                 WHERE deleted_at IS NULL AND statut = 'publie' AND date_debut >= datetime('now')"
            ),
            'cours_a_venir' => $this->scalar(
                "SELECT COUNT(*) FROM cours WHERE deleted_at IS NULL AND date >= date('now')"
            ),
            'signalements_en_cours' => $this->scalar(
                "SELECT COUNT(*) FROM signalements WHERE deleted_at IS NULL AND statut = 'en_cours'"
            ),
            'demandes_en_attente' => $this->scalar(
                "SELECT COUNT(*) FROM demandes WHERE deleted_at IS NULL AND statut = 'en_attente'"
            ),
            'comptes_en_attente' => $this->scalar(
                "SELECT COUNT(*) FROM users WHERE deleted_at IS NULL AND statut = 'en_attente'"
            ),
            'demandes_compte_en_attente' => $this->scalar(
                "SELECT COUNT(*) FROM demandes_compte WHERE statut = 'en_attente'"
            ),
        ];
    }

    public function usersByRole(): array
    {
        $rows = $this->db->query(
            "SELECT role, COUNT(*) AS total
             FROM users
             WHERE deleted_at IS NULL AND statut = 'approuve'
             GROUP BY role"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $result = ['etudiant' => 0, 'responsable' => 0, 'admin' => 0];

        foreach ($rows as $role => $total) {
            $result[(string) $role] = (int) $total;
        }

        return $result;
    }

    public function signalementsParStatut(): array
    {
        $rows = $this->db->query(
            'SELECT statut, COUNT(*) AS total
             FROM signalements
             WHERE deleted_at IS NULL
             GROUP BY statut'
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        $result = ['nouveau' => 0, 'en_cours' => 0, 'resolu' => 0, 'rejete' => 0];

        foreach ($rows as $statut => $total) {
            $result[(string) $statut] = (int) $total;
        }

        return $result;
    }

    public function commandesStats(): array
    {
        return [
            'a_payer' => $this->scalar(
                "SELECT COUNT(*) FROM commandes
                 WHERE statut_paiement = 'a_payer'
                   AND statut NOT IN ('annulee', 'refusee')"
            ),
            'paye' => $this->scalar(
                "SELECT COUNT(*) FROM commandes
                 WHERE statut_paiement = 'paye'
                   AND statut NOT IN ('annulee', 'refusee')"
            ),
            'en_cours' => $this->scalar(
                "SELECT COUNT(*) FROM commandes WHERE statut = 'en_cours'"
            ),
            'terminee' => $this->scalar(
                "SELECT COUNT(*) FROM commandes WHERE statut = 'terminee'"
            ),
        ];
    }

    public function recettesParMois(int $months = 6): array
    {
        $months = min(24, max(1, $months));
        $start = (new DateTimeImmutable('first day of this month'))
            ->modify('-' . ($months - 1) . ' months');
        $end = (new DateTimeImmutable('first day of next month'))->format('Y-m-d');
        $statement = $this->db->prepare(
            "SELECT strftime('%Y-%m', c.paye_at) AS mois,
                    COALESCE(SUM(lc.quantite * lc.prix_unitaire), 0) AS total
             FROM commandes c
             INNER JOIN lignes_commande lc ON lc.commande_id = c.id
             WHERE c.statut_paiement = 'paye'
               AND c.statut NOT IN ('annulee', 'refusee')
               AND date(c.paye_at) >= ?
               AND date(c.paye_at) < ?
             GROUP BY mois"
        );
        $statement->execute([$start->format('Y-m-d'), $end]);
        $rows = $statement->fetchAll(PDO::FETCH_KEY_PAIR);
        $moisCourts = [
            1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin',
            7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.',
        ];

        $result = [];
        $cursor = $start;
        for ($i = 0; $i < $months; $i++) {
            $key = $cursor->format('Y-m');
            $result[] = [
                'mois' => $key,
                'label' => $moisCourts[(int) $cursor->format('n')] . ' ' . $cursor->format('y'),
                'total' => (int) ($rows[$key] ?? 0),
                'date_debut' => $cursor->format('Y-m-01'),
                'date_fin' => $cursor->modify('last day of this month')->format('Y-m-d'),
            ];
            $cursor = $cursor->modify('first day of next month');
        }

        return $result;
    }

    public function produitsPlusDemandes(int $limit = 5): array
    {
        $statement = $this->db->prepare(
            "SELECT p.id, p.nom, p.type, COALESCE(SUM(lc.quantite), 0) AS quantite
             FROM produits p
             INNER JOIN lignes_commande lc ON lc.produit_id = p.id
             INNER JOIN commandes c ON c.id = lc.commande_id
             WHERE c.statut NOT IN ('annulee', 'refusee')
             GROUP BY p.id, p.nom, p.type
             ORDER BY quantite DESC, p.nom COLLATE NOCASE
             LIMIT ?"
        );
        $statement->bindValue(1, min(20, max(1, $limit)), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function inscriptionsParMois(int $months = 6): array
    {
        $statement = $this->db->prepare(
            "SELECT strftime('%Y-%m', created_at) AS mois, COUNT(*) AS total
             FROM inscriptions
             WHERE created_at >= date('now', 'start of month', ?)
             GROUP BY mois"
        );
        $statement->execute(['-' . max(1, $months - 1) . ' months']);
        $rows = $statement->fetchAll(PDO::FETCH_KEY_PAIR);

        $moisCourts = [
            1 => 'janv.', 2 => 'févr.', 3 => 'mars', 4 => 'avr.', 5 => 'mai', 6 => 'juin',
            7 => 'juil.', 8 => 'août', 9 => 'sept.', 10 => 'oct.', 11 => 'nov.', 12 => 'déc.',
        ];

        $result = [];
        $cursor = (new DateTimeImmutable('first day of this month'))->modify('-' . ($months - 1) . ' months');

        for ($i = 0; $i < $months; $i++) {
            $key = $cursor->format('Y-m');
            $result[] = [
                'mois' => $key,
                'label' => $moisCourts[(int) $cursor->format('n')] . ' ' . $cursor->format('y'),
                'total' => (int) ($rows[$key] ?? 0),
            ];
            $cursor = $cursor->modify('+1 month');
        }

        return $result;
    }

    public function recentAnnonces(int $limit = 4): array
    {
        $statement = $this->db->prepare(
            "SELECT a.id, a.titre, a.contenu, a.published_at, u.prenom, u.nom
             FROM annonces a
             LEFT JOIN users u ON u.id = a.auteur_id
             WHERE a.statut = 'publie' AND a.deleted_at IS NULL
             ORDER BY a.published_at DESC, a.id DESC
             LIMIT ?"
        );
        $statement->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function upcomingEvenements(int $limit = 4): array
    {
        $statement = $this->db->prepare(
            "SELECT id, titre, date_debut, date_fin, lieu, capacite
             FROM evenements
             WHERE statut = 'publie' AND deleted_at IS NULL AND date_debut >= datetime('now')
             ORDER BY date_debut ASC
             LIMIT ?"
        );
        $statement->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function pendingAccounts(int $limit = 5): array
    {
        $statement = $this->db->prepare(
            "SELECT id, nom, prenom, email, created_at
             FROM users
             WHERE statut = 'en_attente' AND deleted_at IS NULL
             ORDER BY created_at ASC, id ASC
             LIMIT ?"
        );
        $statement->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function pendingDemandes(int $limit = 5): array
    {
        $statement = $this->db->prepare(
            "SELECT d.id, d.type, d.created_at, u.nom, u.prenom, u.email
             FROM demandes_compte d
             INNER JOIN users u ON u.id = d.user_id
             WHERE d.statut = 'en_attente'
             ORDER BY d.created_at ASC, d.id ASC
             LIMIT ?"
        );
        $statement->bindValue(1, max(1, $limit), PDO::PARAM_INT);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    private function scalar(string $sql): int
    {
        return (int) $this->db->query($sql)->fetchColumn();
    }
}
