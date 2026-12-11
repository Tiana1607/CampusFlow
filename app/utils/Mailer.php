<?php
namespace app\utils;

use PHPMailer\PHPMailer\PHPMailer;

class Mailer
{
    /**
     * Envoie un e-mail HTML. Retourne false en cas d'échec (erreur journalisée).
     */
    public static function send(string $to, string $subject, string $html, string $text = ''): bool
    {
        $host = defined('MAIL_HOST') ? (string) MAIL_HOST : '127.0.0.1';
        $port = defined('MAIL_PORT') ? (int) MAIL_PORT : 1025;
        $username = defined('MAIL_USERNAME') ? (string) MAIL_USERNAME : '';
        $password = defined('MAIL_PASSWORD') ? (string) MAIL_PASSWORD : '';
        $encryption = defined('MAIL_ENCRYPTION') ? (string) MAIL_ENCRYPTION : '';
        $from = defined('MAIL_FROM') ? (string) MAIL_FROM : 'no-reply@campusflow.test';
        $fromName = defined('MAIL_FROM_NAME') ? (string) MAIL_FROM_NAME : 'CampusFlow';

        $mail = new PHPMailer(true);

        try {
            $mail->isSMTP();
            $mail->Host = $host;
            $mail->Port = $port;
            $mail->Timeout = 10;

            $mail->SMTPAuth = $username !== '';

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
