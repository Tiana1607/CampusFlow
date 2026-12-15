<?php
namespace app\utils;

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Envoi SMTP unique pour toute l'application.
 *
 * Deux styles d'appel sont supportés pour rester compatible avec le code
 * existant : Mailer::send(...) et (new Mailer($config))->send(...).
 * Les constantes définies dans config.php sont prioritaires ; le tableau
 * de configuration sert de repli.
 */
class Mailer
{
    /** @var array<string, mixed> */
    private static array $fallbackConfig = [];

    /** @param array<string, mixed> $config */
    public function __construct(array $config = [])
    {
        self::$fallbackConfig = $config;
    }

    /**
     * Envoie un e-mail HTML. Retourne false en cas d'échec (erreur journalisée).
     */
    public static function send(string $to, string $subject, string $html, string $text = ''): bool
    {
        $host = self::setting('MAIL_HOST', 'host', '127.0.0.1');
        $port = (int) self::setting('MAIL_PORT', 'port', 1025);
        $username = self::setting('MAIL_USERNAME', 'username', '');
        $password = self::setting('MAIL_PASSWORD', 'password', '');
        $encryption = self::setting('MAIL_ENCRYPTION', 'encryption', '');
        $from = self::setting('MAIL_FROM', 'from', 'no-reply@campusflow.test');
        $fromName = self::setting('MAIL_FROM_NAME', 'from_name', 'CampusFlow');

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = $port;
            $mail->SMTPAuth = $username !== '';
            $mail->SMTPAutoTLS = false;
            $mail->Timeout = 10;

            if ($mail->SMTPAuth) {
                $mail->Username = $username;
                $mail->Password = $password;
            }

            if ($encryption !== '') {
                $mail->SMTPSecure = $encryption; // 'tls' ou 'ssl'
            }

            $mail->CharSet = 'UTF-8';
            $mail->setFrom($from, $fromName);
            $mail->addAddress($to);
            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $html;
            $mail->AltBody = $text !== '' ? $text : trim(strip_tags($html));

            $mail->send();

            return true;
        } catch (\Throwable $e) {
            $error = $e->getMessage();

            if ($mail->ErrorInfo !== '') {
                $error .= ' | ' . $mail->ErrorInfo;
            }

            self::log($to, $subject, $error);

            return false;
        }
    }

    private static function setting(string $constant, string $key, string $default): string
    {
        if (defined($constant)) {
            return (string) constant($constant);
        }

        return (string) (self::$fallbackConfig[$key] ?? $default);
    }

    private static function log(string $to, string $subject, string $error): void
    {
        $directory = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'log';

        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }

        $line = sprintf(
            "[%s] to=%s subject=%s error=%s\n",
            gmdate('c'),
            $to,
            $subject,
            $error
        );

        @file_put_contents(
            $directory . DIRECTORY_SEPARATOR . 'mail.log',
            $line,
            FILE_APPEND | LOCK_EX
        );
    }
}
