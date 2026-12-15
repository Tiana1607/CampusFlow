<?php

namespace app\api\v2;

class CommandePresenterV2
{
    public static function presenter(array $commande): array
    {
        return [
            'id' => (int) $commande['id'],
            'client' => (string) ($commande['etudiant_nom'] ?? $commande['nom'] ?? ''),
            'montant' => [
                'valeur' => (int) ($commande['total'] ?? 0),
                'devise' => 'MGA',
            ],
            'statut' => ($commande['statut_paiement'] ?? '') === 'paye'
                ? 'payee'
                : (string) $commande['statut'],
            'date_commande' => substr((string) $commande['created_at'], 0, 10),
        ];
    }
}
