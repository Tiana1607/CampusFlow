<?php
namespace app\utils;

/**
 * Délai d'attente entre deux demandes de renvoi de l'e-mail de confirmation.
 *
 * Le délai est mémorisé en session et non en base : il s'applique donc à toute
 * demande, que l'adresse corresponde à un compte existant ou non. Cela évite
 * de transformer le cooldown en oracle d'énumération de comptes.
 *
 * Il s'agit d'une limitation d'usage (anti-spam, anti-clic frénétique) ;
 * la limitation réelle par compte reste assurée côté base (table `tokens`).
 */
class EmailCooldown
{
    private const SESSION_KEY = '_resend_email_at';

    /**
     * Durée du cooldown en secondes (30 s par défaut).
     */
    public static function seconds(): int
    {
        return defined('EMAIL_RESEND_COOLDOWN_SECONDS')
            ? max(0, (int) EMAIL_RESEND_COOLDOWN_SECONDS)
            : 30;
    }

    /**
     * Secondes restantes avant de pouvoir renvoyer un e-mail (0 si disponible).
     */
    public static function remaining(): int
    {
        $startedAt = Session::get(self::SESSION_KEY);

        if (!is_int($startedAt)) {
            return 0;
        }

        return max(0, self::seconds() - (time() - $startedAt));
    }

    /**
     * Démarre (ou relance) le cooldown après une demande de renvoi.
     */
    public static function start(): void
    {
        Session::set(self::SESSION_KEY, time());
    }
}
