<?php
namespace app\utils;

class MailTemplates
{
    /**
     * @return array{subject: string, html: string, text: string}
     */
    public static function verification(string $prenom, string $link): array
    {
        $prenom = trim($prenom);
        $bonjour = $prenom !== '' ? 'Bonjour ' . $prenom . ',' : 'Bonjour,';
        $subject = 'Confirmez votre adresse e-mail — CampusFlow';
        $safeLink = htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $html = self::layout(
            'Confirmez votre adresse e-mail',
            '<p>' . htmlspecialchars($bonjour, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'
            . '<p>Merci de votre inscription sur CampusFlow. Pour activer votre compte, '
            . 'cliquez sur le bouton ci-dessous.</p>'
            . self::button('Confirmer mon adresse', $link)
            . '<p class="muted">Ce lien est valable 24 heures et ne peut être utilisé qu’une seule fois.</p>'
            . '<p class="muted">Si vous n’êtes pas à l’origine de cette inscription, ignorez cet e-mail.</p>'
            . '<p class="muted">Lien direct : <a href="' . $safeLink . '">' . $safeLink . '</a></p>'
        );

        $text = $bonjour . "\n\n"
            . "Merci de votre inscription sur CampusFlow.\n"
            . "Pour activer votre compte, ouvrez ce lien :\n" . $link . "\n\n"
            . "Ce lien est valable 24 heures et ne peut être utilisé qu'une seule fois.\n"
            . "Si vous n'êtes pas à l'origine de cette inscription, ignorez cet e-mail.\n";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    /**
     * @return array{subject: string, html: string, text: string}
     */
    public static function emailChange(string $prenom, string $nouvelleAdresse, string $link): array
    {
        $prenom = trim($prenom);
        $bonjour = $prenom !== '' ? 'Bonjour ' . $prenom . ',' : 'Bonjour,';
        $subject = 'Confirmez votre nouvelle adresse e-mail — CampusFlow';
        $safeLink = htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeEmail = htmlspecialchars($nouvelleAdresse, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $html = self::layout(
            'Confirmez votre nouvelle adresse',
            '<p>' . htmlspecialchars($bonjour, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</p>'
            . '<p>Vous avez demandé à utiliser <strong>' . $safeEmail . '</strong> comme nouvelle '
            . 'adresse e-mail sur CampusFlow.</p>'
            . self::button('Confirmer cette adresse', $link)
            . '<p class="muted">Ce lien est valable 24 heures et ne peut être utilisé qu’une seule fois.</p>'
            . '<p class="muted">Votre adresse actuelle reste active tant que vous n’avez pas confirmé.</p>'
            . '<p class="muted">Si vous n’êtes pas à l’origine de cette demande, ignorez cet e-mail.</p>'
            . '<p class="muted">Lien direct : <a href="' . $safeLink . '">' . $safeLink . '</a></p>'
        );

        $text = $bonjour . "\n\n"
            . "Vous avez demandé à utiliser " . $nouvelleAdresse . " comme nouvelle adresse e-mail sur CampusFlow.\n"
            . "Pour confirmer, ouvrez ce lien :\n" . $link . "\n\n"
            . "Ce lien est valable 24 heures et ne peut être utilisé qu'une seule fois.\n"
            . "Votre adresse actuelle reste active tant que vous n'avez pas confirmé.\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez cet e-mail.\n";

        return ['subject' => $subject, 'html' => $html, 'text' => $text];
    }

    private static function button(string $label, string $link): string
    {
        $safeLink = htmlspecialchars($link, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeLabel = htmlspecialchars($label, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<p style="margin:28px 0;">'
            . '<a href="' . $safeLink . '" style="display:inline-block;padding:12px 22px;'
            . 'background:#2563eb;color:#ffffff;text-decoration:none;border-radius:8px;'
            . 'font-weight:600;">' . $safeLabel . '</a></p>';
    }

    private static function layout(string $title, string $content): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        return '<!doctype html><html lang="fr"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . $safeTitle . '</title></head>'
            . '<body style="margin:0;padding:0;background:#f4f6fb;font-family:Arial,Helvetica,sans-serif;color:#1f2937;">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f6fb;padding:32px 16px;">'
            . '<tr><td align="center">'
            . '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" '
            . 'style="max-width:560px;background:#ffffff;border-radius:12px;padding:32px;">'
            . '<tr><td>'
            . '<p style="margin:0 0 8px;font-size:13px;letter-spacing:.08em;text-transform:uppercase;color:#2563eb;font-weight:700;">CampusFlow</p>'
            . '<h1 style="margin:0 0 20px;font-size:22px;line-height:1.3;">' . $safeTitle . '</h1>'
            . $content
            . '<hr style="border:none;border-top:1px solid #e5e7eb;margin:28px 0 16px;">'
            . '<p style="margin:0;font-size:12px;color:#6b7280;">CampusFlow — plateforme de vie étudiante.</p>'
            . '</td></tr></table>'
            . '</td></tr></table>'
            . '<style>.muted{color:#6b7280;font-size:14px;line-height:1.5;}</style>'
            . '</body></html>';
    }
}
