<?php

declare(strict_types=1);

namespace app\models;

/**
 * Règles métier pures : aucun accès base, aucune dépendance Flight.
 */
final class CommandeRules
{
    public const STATUTS = ['en_attente', 'en_cours', 'terminee', 'annulee', 'refusee'];
    public const STATUTS_PAIEMENT = ['a_payer', 'paye', 'annule'];
    public const MAX_QUANTITE = 99;
    public const MAX_COMMENTAIRE = 500;

    public static function allowedTransitions(string $statut, string $statutPaiement): array
    {
        if ($statut === 'en_attente') {
            return ['en_cours', 'refusee', 'annulee'];
        }

        if ($statut === 'en_cours') {
            return ['terminee', 'refusee', 'annulee'];
        }

        return [];
    }

    public static function validateTransition(
        string $ancienStatut,
        string $nouveauStatut,
        string $statutPaiement
    ): ?string {
        if (!in_array($nouveauStatut, self::allowedTransitions($ancienStatut, $statutPaiement), true)) {
            return 'Transition de statut invalide.';
        }

        if ($nouveauStatut === 'terminee' && $statutPaiement !== 'paye') {
            return 'Une commande ne peut être terminée que si le paiement est confirmé.';
        }

        if ($nouveauStatut === 'en_cours' && $statutPaiement !== 'paye') {
            return 'Le paiement doit être confirmé avant la prise en charge.';
        }

        if ($nouveauStatut === 'refusee' && $statutPaiement === 'paye') {
            return 'Une commande déjà payée ne peut pas être refusée. '
                . 'Annulez-la et traitez le remboursement manuellement.';
        }

        return null;
    }

    public static function normalizeCommentaire(?string $commentaire): string
    {
        return trim((string) $commentaire);
    }

    public static function validateLignes(mixed $lignes): array
    {
        $errors = [];
        if (!is_array($lignes) || $lignes === []) {
            return ['errors' => ['lignes' => 'La commande doit contenir au moins un article.'], 'lignes' => []];
        }

        $normalized = [];
        $seen = [];

        foreach (array_values($lignes) as $index => $line) {
            if (!is_array($line)) {
                $errors['lignes'] = 'Le format des lignes est invalide.';
                continue;
            }

            $produitId = (int) ($line['produit_id'] ?? 0);
            $quantiteRaw = $line['quantite'] ?? 1;

            if ($produitId <= 0) {
                $errors['lignes_' . $index] = 'Le produit sélectionné est invalide.';
                continue;
            }

            if (isset($seen[$produitId])) {
                $errors['lignes'] = 'Un même article ne peut pas apparaître deux fois dans la commande.';
                continue;
            }

            if (is_string($quantiteRaw)) {
                $quantiteRaw = trim($quantiteRaw);
            }

            if ($quantiteRaw === '' || !is_numeric($quantiteRaw) || (int) $quantiteRaw != $quantiteRaw) {
                $errors['lignes_' . $index] = 'La quantité doit être un nombre entier positif.';
                continue;
            }

            $quantite = (int) $quantiteRaw;
            if ($quantite <= 0) {
                $errors['lignes_' . $index] = 'La quantité doit être strictement positive.';
                continue;
            }

            $seen[$produitId] = true;
            $normalized[] = ['produit_id' => $produitId, 'quantite' => $quantite];
        }

        if ($normalized === [] && $errors === []) {
            $errors['lignes'] = 'La commande doit contenir au moins un article.';
        }

        return ['errors' => $errors, 'lignes' => $normalized];
    }

    public static function totalFromLines(array $lines): int
    {
        $total = 0;
        foreach ($lines as $line) {
            $total += ((int) ($line['quantite'] ?? 0)) * ((int) ($line['prix_unitaire'] ?? 0));
        }

        return $total;
    }

    public static function buildStatusDetails(
        string $ancienStatut,
        string $nouveauStatut,
        ?string $commentaire
    ): string {
        $details = $ancienStatut . ' -> ' . $nouveauStatut;
        $commentaire = trim((string) $commentaire);

        return $commentaire === '' ? $details : $details . ' | ' . $commentaire;
    }

    public static function actionForStatus(string $statut): string
    {
        return [
            'en_cours' => 'commande_prise_en_charge',
            'terminee' => 'commande_terminee',
            'refusee' => 'commande_refusee',
            'annulee' => 'commande_annulee',
        ][$statut] ?? 'commande_changement_statut';
    }

    public static function notificationForStatus(
        int $commandeId,
        string $statut,
        string $statutPaiement
    ): string {
        return match ($statut) {
            'en_cours' => 'Votre commande #' . $commandeId . ' est en cours de traitement.',
            'terminee' => 'Votre commande #' . $commandeId . ' est terminée.',
            'refusee' => 'Votre commande #' . $commandeId . ' a été refusée.',
            'annulee' => $statutPaiement === 'paye'
                ? 'Votre commande #' . $commandeId . ' a été annulée. '
                    . 'Le remboursement éventuel est traité manuellement au guichet.'
                : 'Votre commande #' . $commandeId . ' a été annulée.',
            default => 'Votre commande #' . $commandeId . ' a changé de statut.',
        };
    }

    public static function messageForStatus(string $nouveauStatut, string $ancienStatutPaiement): string
    {
        return match ($nouveauStatut) {
            'en_cours' => 'Commande prise en charge.',
            'terminee' => 'Commande terminée.',
            'refusee' => 'Commande refusée.',
            'annulee' => $ancienStatutPaiement === 'paye'
                ? 'Commande annulée. Le paiement était déjà confirmé : '
                    . 'tout remboursement doit être traité manuellement.'
                : 'Commande annulée.',
            default => 'Statut de la commande mis à jour.',
        };
    }
}
