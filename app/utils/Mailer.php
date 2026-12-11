<?php
namespace app\utils;

use PHPMailer\PHPMailer\PHPMailer;

class Mailer
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
    }

    public function send(string $to, string $subject, string $html, string $text = ''): void
    {
        $mail = new PHPMailer(true);

        $mail->isSMTP();
        $mail->Host = (string) ($this->config['host'] ?? '127.0.0.1');
        $mail->Port = (int) ($this->config['port'] ?? 1025);

        $username = (string) ($this->config['username'] ?? '');
        $password = (string) ($this->config['password'] ?? '');

        $mail->SMTPAuth = $username !== '';
        $mail->SMTPAutoTLS = false;
        $mail->Timeout = 5;

        if ($mail->SMTPAuth) {
            $mail->Username = $username;
            $mail->Password = $password;
        }

        $encryption = (string) ($this->config['encryption'] ?? '');

        if ($encryption !== '') {
            $mail->SMTPSecure = $encryption;
        }

        $mail->CharSet = 'UTF-8';
        $mail->setFrom(
            (string) ($this->config['from'] ?? 'no-reply@campusflow.test'),
            (string) ($this->config['from_name'] ?? 'CampusFlow')
        );
        $mail->addAddress($to);
        $mail->isHTML(true);
        $mail->Subject = $subject;
        $mail->Body = $html;
        $mail->AltBody = $text !== '' ? $text : trim(strip_tags($html));

        $mail->send();
    }
}
